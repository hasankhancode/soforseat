<?php

namespace App\Http\Controllers\Public;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\HoldSeatsRequest;
use App\Http\Requests\Public\ToggleSeatRequest;
use App\Models\Booking;
use App\Models\Trip;
use App\Services\SeatLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TripSeatController extends Controller
{
    public function __construct(private readonly SeatLockService $seatLockService) {}

    public function show(Request $request, Trip $trip): Response
    {
        $trip->load([
            'operator:id,name,slug,status',
            'bus:id,name,bus_type,seat_layout_type,total_seats,seat_map',
            'route.origin:id,name',
            'route.destination:id,name',
            'stops.counter:id,name,address',
        ]);

        abort_unless(
            in_array($trip->status, ['scheduled', 'boarding'], true)
            && $trip->departure_at->isFuture()
            && $trip->operator?->status === 'approved',
            404,
        );

        if (! $request->user()) {
            $request->session()->put('url.intended', route('trips.seats', $trip));
        }

        return Inertia::render('public/Trips/Seats', [
            'trip' => $trip,
            'seats' => $this->formattedSeats($trip, $this->resolveOwnerKey($request)),
        ]);
    }

    public function status(Request $request, Trip $trip): JsonResponse
    {
        $trip->load([
            'operator:id,name,slug,status',
            'bus:id,name,bus_type,seat_layout_type,total_seats,seat_map',
            'route.origin:id,name',
            'route.destination:id,name',
            'stops.counter:id,name,address',
        ]);

        return response()->json([
            'trip' => $trip,
            'seats' => $this->formattedSeats($trip, $this->resolveOwnerKey($request)),
        ]);
    }

    public function toggle(ToggleSeatRequest $request, Trip $trip): JsonResponse
    {
        if ($request->user() && ! $request->user()->isRole(UserRole::PASSENGER)) {
            return response()->json([
                'message' => 'Only passengers can select seats for online booking.',
            ], 403);
        }

        $ownerKey = $this->resolveOwnerKey($request);
        $action = $this->seatLockService->toggleSeatLock(
            $trip,
            $ownerKey,
            $request->user()?->id,
            $request->validated('seat_number'),
        );

        return response()->json([
            'action' => $action,
            'seats' => $this->formattedSeats($trip, $ownerKey),
        ]);
    }

    public function hold(HoldSeatsRequest $request, Trip $trip): RedirectResponse
    {
        abort_unless(
            in_array($trip->status, ['scheduled', 'boarding'], true)
            && $trip->departure_at->isFuture()
            && $trip->operator?->status === 'approved',
            404,
        );

        if (! $request->user()) {
            $request->session()->put('url.intended', route('trips.seats', $trip));
        }

        $data = $request->validated();

        $booking = $this->seatLockService->holdSeats(
            $trip,
            $request->user(),
            $this->resolveOwnerKey($request),
            $data['seat_numbers'],
            $data['boarding_stop_id'] ?? null,
            $data['dropping_stop_id'] ?? null,
        );

        return redirect()->route('bookings.checkout', $booking);
    }

    public function checkoutPreview(Request $request, Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'trip.operator:id,name',
            'trip.bus:id,name,bus_type',
            'trip.route.origin:id,name',
            'trip.route.destination:id,name',
            'boardingStop.counter:id,name',
            'droppingStop.counter:id,name',
            'seats:id,booking_id,seat_number,fare,status',
        ]);

        return Inertia::render('public/Bookings/Checkout', [
            'booking' => $booking,
            'paymentError' => $request->query('payment_error'),
        ]);
    }

    private function resolveOwnerKey(Request $request): string
    {
        if ($request->user()) {
            return 'user:'.$request->user()->id;
        }

        return 'session:'.$request->session()->getId();
    }

    private function formattedSeats(Trip $trip, string $ownerKey): array
    {
        $this->seatLockService->releaseExpiredLocks($trip->id);

        return $trip->seats()
            ->get(['id', 'seat_number', 'fare', 'status', 'booking_id'])
            ->map(fn ($seat) => [
                'id' => $seat->id,
                'seat_number' => $seat->seat_number,
                'fare' => $seat->fare,
                'status' => $seat->status,
                'is_mine' => $seat->status === 'locked'
                    && $seat->booking_id === null
                    && Cache::get($this->seatLockService->ownerCacheKey($trip->id, $seat->seat_number)) === $ownerKey,
            ])
            ->values()
            ->all();
    }
}
