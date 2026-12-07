<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\FilterTripsRequest;
use App\Http\Requests\Counter\StoreCounterBookingRequest;
use App\Http\Requests\Public\ToggleSeatRequest;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use App\Models\Route;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Services\SeatLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function __construct(private readonly SeatLockService $seatLockService) {}

    public function index(FilterTripsRequest $request): Response
    {
        $operatorId = $request->user()->operator_id;
        $filters = $request->validated();

        $date = $filters['date'] ?? null;
        $routeId = $filters['route_id'] ?? null;
        $busType = $filters['bus_type'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $trips = Trip::query()
            ->with([
                'route.origin:id,name',
                'route.destination:id,name',
                'bus:id,name,bus_type,total_seats',
            ])
            ->withCount([
                'seats as available_seats_count' => fn ($q) => $q->where('status', 'available'),
                'seats as booked_seats_count' => fn ($q) => $q->where('status', 'booked'),
            ])
            ->where('operator_id', $operatorId)
            ->whereIn('status', ['scheduled', 'boarding'])
            ->where('departure_at', '>', now()->subHours(2))
            ->when($date, fn ($q) => $q->whereDate('departure_at', $date))
            ->when($routeId, fn ($q) => $q->where('route_id', $routeId))
            ->when($busType, fn ($q) => $q->whereHas('bus', fn ($b) => $b->where('bus_type', $busType)))
            ->when($search !== '', fn ($q) => $q->whereHas('bus', fn ($b) => $b->where('name', 'like', "%{$search}%")))
            ->orderBy('departure_at')
            ->paginate(15, ['id', 'operator_id', 'route_id', 'bus_id', 'departure_at', 'arrival_at', 'base_fare', 'status'])
            ->withQueryString();

        $routes = Route::query()
            ->with(['origin:id,name', 'destination:id,name'])
            ->where('operator_id', $operatorId)
            ->where('is_active', true)
            ->get(['id', 'origin_location_id', 'destination_location_id']);

        return Inertia::render('counter/Trips/Index', [
            'trips' => $trips,
            'routes' => $routes,
            'filters' => [
                'date' => $date ?? '',
                'route_id' => $routeId ? (int) $routeId : '',
                'bus_type' => $busType ?? '',
                'search' => $search,
            ],
        ]);
    }

    public function sell(Request $request, Trip $trip): Response
    {
        abort_unless((int) $trip->operator_id === (int) $request->user()->operator_id, 403);

        $this->seatLockService->releaseExpiredLocks($trip->id);

        $trip->load([
            'operator:id,name',
            'bus:id,name,bus_type,seat_layout_type,total_seats,seat_map',
            'route.origin:id,name',
            'route.destination:id,name',
            'stops.counter:id,name',
        ]);

        $seats = $this->formattedSeats($trip, 'user:'.$request->user()->id);

        $manifest = Booking::query()
            ->with('seats:id,booking_id,seat_number')
            ->where('trip_id', $trip->id)
            ->where('status', 'confirmed')
            ->latest()
            ->get(['id', 'pnr', 'passenger_name', 'passenger_phone', 'total_amount', 'source', 'status'])
            ->map(fn (Booking $b) => [
                'id' => $b->id,
                'pnr' => $b->pnr,
                'passenger_name' => $b->passenger_name,
                'passenger_phone' => $b->passenger_phone,
                'seats' => $b->seats->pluck('seat_number')->implode(', '),
                'total_amount' => $b->total_amount,
                'source' => $b->source,
            ]);

        return Inertia::render('counter/Trips/Sell', [
            'trip' => $trip,
            'seats' => $seats,
            'manifest' => $manifest,
        ]);
    }

    public function seatStatus(Request $request, Trip $trip): JsonResponse
    {
        abort_unless((int) $trip->operator_id === (int) $request->user()->operator_id, 403);

        return response()->json([
            'seats' => $this->formattedSeats($trip, 'user:'.$request->user()->id),
        ]);
    }

    public function toggleSeat(ToggleSeatRequest $request, Trip $trip): JsonResponse
    {
        abort_unless((int) $trip->operator_id === (int) $request->user()->operator_id, 403);

        $ownerKey = 'user:'.$request->user()->id;
        $action = $this->seatLockService->toggleSeatLock(
            $trip,
            $ownerKey,
            $request->user()->id,
            $request->validated('seat_number'),
            8,
        );

        return response()->json([
            'action' => $action,
            'seats' => $this->formattedSeats($trip, $ownerKey),
        ]);
    }

    public function store(StoreCounterBookingRequest $request, Trip $trip): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $booking = DB::transaction(function () use ($trip, $data, $user) {
            $this->seatLockService->releaseExpiredLocks($trip->id);

            $seats = TripSeat::query()
                ->where('trip_id', $trip->id)
                ->whereIn('seat_number', $data['seat_numbers'])
                ->lockForUpdate()
                ->get();

            if ($seats->count() !== count($data['seat_numbers'])) {
                throw ValidationException::withMessages([
                    'seat_numbers' => 'One or more selected seats are invalid.',
                ]);
            }

            $ownerKey = 'user:'.$user->id;
            $unavailable = $seats->filter(function (TripSeat $s) use ($trip, $ownerKey) {
                if ($s->status === 'available') {
                    return false;
                }

                return ! (
                    $s->status === 'locked'
                    && $s->booking_id === null
                    && Cache::get($this->seatLockService->ownerCacheKey($trip->id, $s->seat_number)) === $ownerKey
                );
            });
            if ($unavailable->isNotEmpty()) {
                $codes = $unavailable->pluck('seat_number')->implode(', ');
                throw ValidationException::withMessages([
                    'seat_numbers' => "Seat(s) {$codes} are already held or booked.",
                ]);
            }

            $subtotal = (int) $seats->sum('fare');

            do {
                $pnr = 'SS-'.strtoupper(Str::random(7));
            } while (Booking::where('pnr', $pnr)->exists());

            $booking = Booking::create([
                'pnr' => $pnr,
                'trip_id' => $trip->id,
                'operator_id' => $trip->operator_id,
                'booked_by_user_id' => $user->id,
                'boarding_stop_id' => $data['boarding_stop_id'] ?? null,
                'dropping_stop_id' => $data['dropping_stop_id'] ?? null,
                'passenger_name' => $data['passenger_name'],
                'passenger_phone' => $data['passenger_phone'],
                'subtotal' => $subtotal,
                'service_fee' => 0,
                'discount_amount' => 0,
                'total_amount' => $subtotal,
                'status' => 'confirmed',
                'source' => 'counter',
            ]);

            TripSeat::whereIn('id', $seats->pluck('id'))->update([
                'status' => 'booked',
                'booking_id' => $booking->id,
                'locked_by_user_id' => null,
                'locked_until' => null,
            ]);

            foreach ($seats as $seat) {
                Cache::forget($this->seatLockService->ownerCacheKey($trip->id, $seat->seat_number));
                BookingSeat::create([
                    'booking_id' => $booking->id,
                    'trip_id' => $trip->id,
                    'seat_number' => $seat->seat_number,
                    'fare' => $seat->fare,
                    'status' => 'booked',
                ]);
            }

            Payment::create([
                'booking_id' => $booking->id,
                'operator_id' => $trip->operator_id,
                'transaction_id' => 'CASH-'.strtoupper(Str::random(10)),
                'gateway' => 'cash',
                'amount' => $subtotal,
                'currency' => 'BDT',
                'status' => 'paid',
                'card_type' => 'Counter Cash',
                'paid_at' => now(),
            ]);

            return $booking;
        });

        return redirect()->route('bookings.ticket', $booking);
    }

    private function formattedSeats(Trip $trip, string $ownerKey): array
    {
        $this->seatLockService->releaseExpiredLocks($trip->id);

        return $trip->seats()
            ->get(['id', 'seat_number', 'fare', 'status', 'booking_id'])
            ->map(fn (TripSeat $seat) => [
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
