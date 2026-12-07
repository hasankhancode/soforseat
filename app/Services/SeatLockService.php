<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SeatLockService
{
    public function releaseExpiredLocks(int $tripId): void
    {
        $expiredSeats = TripSeat::query()
            ->where('trip_id', $tripId)
            ->where('status', 'locked')
            ->where('locked_until', '<', now())
            ->get(['id', 'seat_number', 'booking_id']);

        if ($expiredSeats->isEmpty()) {
            return;
        }

        foreach ($expiredSeats as $seat) {
            Cache::forget($this->ownerCacheKey($tripId, $seat->seat_number));
        }

        $expiredBookingIds = $expiredSeats->pluck('booking_id')->filter()->unique();

        TripSeat::query()
            ->whereIn('id', $expiredSeats->pluck('id'))
            ->update([
                'status' => 'available',
                'booking_id' => null,
                'locked_by_user_id' => null,
                'locked_until' => null,
            ]);

        if ($expiredBookingIds->isNotEmpty()) {
            Booking::query()
                ->whereIn('id', $expiredBookingIds)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            BookingSeat::query()
                ->whereIn('booking_id', $expiredBookingIds)
                ->where('status', 'locked')
                ->update(['status' => 'cancelled']);
        }
    }

    public function toggleSeatLock(Trip $trip, string $ownerKey, ?int $userId, string $seatNumber, int $maxSeats = 4): string
    {
        return DB::transaction(function () use ($trip, $ownerKey, $userId, $seatNumber, $maxSeats) {
            $this->releaseExpiredLocks($trip->id);

            $seat = TripSeat::query()
                ->where('trip_id', $trip->id)
                ->where('seat_number', $seatNumber)
                ->lockForUpdate()
                ->first();

            if (! $seat) {
                throw ValidationException::withMessages([
                    'seat_number' => 'Seat does not exist for this trip.',
                ]);
            }

            $currentOwner = Cache::get($this->ownerCacheKey($trip->id, $seatNumber));

            if ($seat->status === 'locked' && $seat->booking_id === null && $currentOwner === $ownerKey) {
                Cache::forget($this->ownerCacheKey($trip->id, $seatNumber));
                $seat->update([
                    'status' => 'available',
                    'locked_by_user_id' => null,
                    'locked_until' => null,
                ]);

                return 'unlocked';
            }

            if ($seat->status !== 'available') {
                throw ValidationException::withMessages([
                    'seat_number' => "Seat {$seatNumber} is already held or booked.",
                ]);
            }

            $lockedSeats = TripSeat::query()
                ->where('trip_id', $trip->id)
                ->where('status', 'locked')
                ->whereNull('booking_id')
                ->pluck('seat_number');

            $heldByOwner = $lockedSeats->filter(
                fn (string $code) => Cache::get($this->ownerCacheKey($trip->id, $code)) === $ownerKey,
            )->count();

            if ($heldByOwner >= $maxSeats) {
                throw ValidationException::withMessages([
                    'seat_number' => "You can select up to {$maxSeats} seats per booking.",
                ]);
            }

            $expiresAt = now()->addMinutes(10);
            Cache::put($this->ownerCacheKey($trip->id, $seatNumber), $ownerKey, $expiresAt);

            $seat->update([
                'status' => 'locked',
                'locked_by_user_id' => $userId,
                'locked_until' => $expiresAt,
            ]);

            return 'locked';
        });
    }

    public function holdSeats(
        Trip $trip,
        User $user,
        string $ownerKey,
        array $seatNumbers,
        ?int $boardingStopId = null,
        ?int $droppingStopId = null,
    ): Booking {
        return DB::transaction(function () use ($trip, $user, $ownerKey, $seatNumbers, $boardingStopId, $droppingStopId) {
            $this->releaseExpiredLocks($trip->id);

            $seats = TripSeat::query()
                ->where('trip_id', $trip->id)
                ->whereIn('seat_number', $seatNumbers)
                ->lockForUpdate()
                ->get();

            if ($seats->count() !== count($seatNumbers)) {
                throw ValidationException::withMessages([
                    'seat_numbers' => 'One or more selected seats do not exist for this trip.',
                ]);
            }

            $unavailable = $seats->filter(function (TripSeat $seat) use ($trip, $ownerKey) {
                if ($seat->status === 'available') {
                    return false;
                }

                $heldByMe = $seat->status === 'locked'
                    && $seat->booking_id === null
                    && Cache::get($this->ownerCacheKey($trip->id, $seat->seat_number)) === $ownerKey;

                return ! $heldByMe;
            });

            if ($unavailable->isNotEmpty()) {
                $codes = $unavailable->pluck('seat_number')->implode(', ');
                throw ValidationException::withMessages([
                    'seat_numbers' => "Seat(s) {$codes} are no longer available.",
                ]);
            }

            $subtotal = (int) $seats->sum('fare');
            $expiresAt = now()->addMinutes(10);

            $booking = Booking::create([
                'pnr' => $this->generatePnr(),
                'trip_id' => $trip->id,
                'operator_id' => $trip->operator_id,
                'user_id' => $user->id,
                'boarding_stop_id' => $boardingStopId,
                'dropping_stop_id' => $droppingStopId,
                'passenger_name' => $user->name,
                'passenger_phone' => $user->phone ?? '',
                'passenger_email' => $user->email,
                'subtotal' => $subtotal,
                'service_fee' => 0,
                'discount_amount' => 0,
                'total_amount' => $subtotal,
                'status' => 'pending',
                'source' => 'online',
                'expires_at' => $expiresAt,
            ]);

            TripSeat::query()
                ->whereIn('id', $seats->pluck('id'))
                ->update([
                    'status' => 'locked',
                    'booking_id' => $booking->id,
                    'locked_by_user_id' => $user->id,
                    'locked_until' => $expiresAt,
                ]);

            foreach ($seats as $seat) {
                Cache::forget($this->ownerCacheKey($trip->id, $seat->seat_number));
                BookingSeat::create([
                    'booking_id' => $booking->id,
                    'trip_id' => $trip->id,
                    'seat_number' => $seat->seat_number,
                    'fare' => $seat->fare,
                    'status' => 'locked',
                ]);
            }

            return $booking;
        });
    }

    public function ownerCacheKey(int $tripId, string $seatNumber): string
    {
        return "seat_owner:{$tripId}:{$seatNumber}";
    }

    private function generatePnr(): string
    {
        do {
            $pnr = 'SS-'.strtoupper(Str::random(7));
        } while (Booking::where('pnr', $pnr)->exists());

        return $pnr;
    }
}
