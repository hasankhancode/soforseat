<?php

namespace App\Console\Commands;

use App\Models\TripSeat;
use App\Services\SeatLockService;
use Illuminate\Console\Command;

class ReleaseExpiredSeatLocks extends Command
{
    protected $signature = 'bookings:release-expired';

    protected $description = 'Release expired temporary seat holds and mark pending bookings as expired';

    public function handle(SeatLockService $seatLockService): int
    {
        $tripIds = TripSeat::query()
            ->where('status', 'locked')
            ->where('locked_until', '<', now())
            ->distinct()
            ->pluck('trip_id');

        foreach ($tripIds as $tripId) {
            $seatLockService->releaseExpiredLocks((int) $tripId);
        }

        $this->info("Released expired seat locks across {$tripIds->count()} trip(s).");

        return self::SUCCESS;
    }
}
