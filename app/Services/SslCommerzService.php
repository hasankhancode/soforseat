<?php

namespace App\Services;

use App\Mail\TicketConfirmedMail;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use App\Models\TripSeat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SslCommerzService
{
    public function initiate(Booking $booking, array $passengerData): string
    {
        if ($booking->status !== 'pending' || ($booking->expires_at && $booking->expires_at->isPast())) {
            throw ValidationException::withMessages([
                'payment' => 'This seat hold has expired. Please select your seats again.',
            ]);
        }

        $storeId = config('sslcommerz.store_id');
        $storePassword = config('sslcommerz.store_password');

        if (! $storeId || ! $storePassword) {
            throw ValidationException::withMessages([
                'payment' => 'SSLCommerz sandbox credentials are not configured in .env.',
            ]);
        }

        $payment = DB::transaction(function () use ($booking, $passengerData) {
            $booking->update([
                'passenger_name' => $passengerData['passenger_name'],
                'passenger_phone' => $passengerData['passenger_phone'],
                'passenger_email' => $passengerData['passenger_email'] ?? null,
                'passenger_gender' => $passengerData['passenger_gender'] ?? null,
            ]);

            return Payment::create([
                'booking_id' => $booking->id,
                'operator_id' => $booking->operator_id,
                'transaction_id' => 'SSLCZ-'.strtoupper(Str::random(12)),
                'gateway' => 'sslcommerz',
                'amount' => $booking->total_amount,
                'currency' => 'BDT',
                'status' => 'initiated',
            ]);
        });

        $response = Http::asForm()->timeout(20)->post(config('sslcommerz.api_url'), [
            'store_id' => $storeId,
            'store_passwd' => $storePassword,
            'total_amount' => $payment->amount,
            'currency' => 'BDT',
            'tran_id' => $payment->transaction_id,
            'success_url' => route('sslcommerz.success'),
            'fail_url' => route('sslcommerz.fail'),
            'cancel_url' => route('sslcommerz.cancel'),
            'ipn_url' => route('sslcommerz.ipn'),
            'shipping_method' => 'NO',
            'product_name' => "Bus Ticket {$booking->pnr}",
            'product_category' => 'Bus Ticket',
            'product_profile' => 'non-physical-goods',
            'cus_name' => $booking->passenger_name,
            'cus_email' => $booking->passenger_email ?: 'passenger@soforseat.com',
            'cus_phone' => $booking->passenger_phone,
            'cus_add1' => 'Bangladesh',
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
        ]);

        $body = $response->json();

        if (! $response->successful() || empty($body['GatewayPageURL'])) {
            $payment->update([
                'status' => 'failed',
                'gateway_payload' => $body,
            ]);

            throw ValidationException::withMessages([
                'payment' => $body['failedreason'] ?? 'Unable to connect to SSLCommerz gateway.',
            ]);
        }

        return $body['GatewayPageURL'];
    }

    public function verifyAndConfirm(string $tranId, string $valId, array $callbackPayload = []): ?Booking
    {
        $payment = Payment::where('transaction_id', $tranId)->first();
        if (! $payment) {
            return null;
        }

        if ($payment->status === 'paid') {
            return $payment->booking;
        }

        $validationResponse = Http::timeout(20)->get(config('sslcommerz.validation_url'), [
            'val_id' => $valId,
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'format' => 'json',
        ]);

        $validated = $validationResponse->json();

        if (
            ! $validationResponse->successful()
            || ! in_array($validated['status'] ?? '', ['VALID', 'VALIDATED'], true)
            || (int) round((float) ($validated['amount'] ?? 0)) !== (int) $payment->amount
            || ($validated['currency'] ?? '') !== $payment->currency
        ) {
            $payment->update([
                'status' => 'failed',
                'gateway_payload' => $validated ?? $callbackPayload,
            ]);

            return null;
        }

        $confirmedBooking = DB::transaction(function () use ($payment, $validated, $valId) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->first();
            $booking = Booking::where('id', $lockedPayment->booking_id)->lockForUpdate()->first();

            if ($lockedPayment->status === 'paid') {
                return $booking;
            }

            $lockedPayment->update([
                'status' => 'paid',
                'val_id' => $valId,
                'bank_tran_id' => $validated['bank_tran_id'] ?? null,
                'card_type' => $validated['card_type'] ?? null,
                'gateway_payload' => $validated,
                'paid_at' => now(),
            ]);

            $booking->update([
                'status' => 'confirmed',
                'expires_at' => null,
            ]);

            TripSeat::where('booking_id', $booking->id)->update([
                'status' => 'booked',
                'locked_until' => null,
            ]);

            BookingSeat::where('booking_id', $booking->id)->update([
                'status' => 'booked',
            ]);

            return $booking;
        });

        if ($confirmedBooking && $confirmedBooking->passenger_email) {
            try {
                Mail::to($confirmedBooking->passenger_email)->send(new TicketConfirmedMail($confirmedBooking));
            } catch (\Throwable) {
                // Do not fail payment confirmation if mail transport is unavailable
            }
        }

        return $confirmedBooking;
    }

    public function markFailed(string $tranId, string $status, array $payload = []): ?Booking
    {
        $payment = Payment::where('transaction_id', $tranId)->first();
        if (! $payment || $payment->status === 'paid') {
            return $payment?->booking;
        }

        $payment->update([
            'status' => $status,
            'gateway_payload' => $payload,
        ]);

        return $payment->booking;
    }
}
