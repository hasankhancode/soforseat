<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\InitiatePaymentRequest;
use App\Models\Booking;
use App\Services\SslCommerzService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PaymentController extends Controller
{
    public function __construct(private readonly SslCommerzService $sslCommerzService) {}

    public function initiate(InitiatePaymentRequest $request, Booking $booking): SymfonyResponse
    {
        $gatewayUrl = $this->sslCommerzService->initiate($booking, $request->validated());

        return Inertia::location($gatewayUrl);
    }

    public function success(Request $request): RedirectResponse
    {
        $tranId = (string) $request->input('tran_id', '');
        $valId = (string) $request->input('val_id', '');

        if ($tranId === '' || $valId === '') {
            return redirect('/')->with('payment_error', 'Invalid payment response.');
        }

        $booking = $this->sslCommerzService->verifyAndConfirm($tranId, $valId, $request->all());

        if (! $booking) {
            return redirect('/')->with('payment_error', 'Payment verification failed.');
        }

        return redirect()->route('bookings.ticket', $booking);
    }

    public function fail(Request $request): RedirectResponse
    {
        $tranId = (string) $request->input('tran_id', '');
        $booking = $tranId !== '' ? $this->sslCommerzService->markFailed($tranId, 'failed', $request->all()) : null;

        if ($booking) {
            return redirect()->route('bookings.checkout', [
                'booking' => $booking,
                'payment_error' => 'Payment failed. Please try again before your seat hold expires.',
            ]);
        }

        return redirect('/');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $tranId = (string) $request->input('tran_id', '');
        $booking = $tranId !== '' ? $this->sslCommerzService->markFailed($tranId, 'cancelled', $request->all()) : null;

        if ($booking) {
            return redirect()->route('bookings.checkout', [
                'booking' => $booking,
                'payment_error' => 'Payment was cancelled.',
            ]);
        }

        return redirect('/');
    }

    public function ipn(Request $request): HttpResponse
    {
        $tranId = (string) $request->input('tran_id', '');
        $valId = (string) $request->input('val_id', '');

        if ($tranId !== '' && $valId !== '') {
            $this->sslCommerzService->verifyAndConfirm($tranId, $valId, $request->all());
        }

        return response('OK', 200);
    }

    public function ticket(Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'trip.operator:id,name,phone',
            'trip.bus:id,name,bus_type',
            'trip.route.origin:id,name',
            'trip.route.destination:id,name',
            'boardingStop.counter:id,name,address',
            'droppingStop.counter:id,name,address',
            'seats:id,booking_id,seat_number,fare,status',
            'payments' => fn ($q) => $q->where('status', 'paid')->latest(),
        ]);

        return Inertia::render('public/Bookings/Ticket', [
            'booking' => $booking,
        ]);
    }

    public function downloadPdf(Booking $booking): SymfonyResponse
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'trip.operator:id,name,phone',
            'trip.bus:id,name,bus_type',
            'trip.route.origin:id,name',
            'trip.route.destination:id,name',
            'boardingStop.counter:id,name,address',
            'droppingStop.counter:id,name,address',
            'seats:id,booking_id,seat_number,fare,status',
            'payments' => fn ($q) => $q->where('status', 'paid')->latest(),
        ]);

        return Pdf::loadView('pdf.ticket', ['booking' => $booking])
            ->setPaper('a4')
            ->download("SoforSeat-Ticket-{$booking->pnr}.pdf");
    }
}
