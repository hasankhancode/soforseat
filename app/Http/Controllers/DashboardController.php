<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Bus;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect($request->user()->dashboardPath());
    }

    public function passenger(Request $request): Response
    {
        $user = $request->user();

        $recentBookings = Booking::query()
            ->with([
                'trip:id,operator_id,route_id,bus_id,departure_at',
                'trip.operator:id,name',
                'trip.bus:id,name,bus_type',
                'trip.route:id,origin_location_id,destination_location_id',
                'trip.route.origin:id,name',
                'trip.route.destination:id,name',
                'seats:id,booking_id,seat_number',
            ])
            ->where('user_id', $user->id)
            ->latest()
            ->limit(6)
            ->get(['id', 'pnr', 'trip_id', 'total_amount', 'status', 'created_at'])
            ->map(fn (Booking $b) => [
                'id' => $b->id,
                'pnr' => $b->pnr,
                'operator' => $b->trip?->operator?->name ?? '—',
                'bus' => $b->trip?->bus?->name ?? '—',
                'route' => ($b->trip?->route?->origin?->name ?? '—').' → '.($b->trip?->route?->destination?->name ?? '—'),
                'seats' => $b->seats->pluck('seat_number')->implode(', '),
                'departure' => $b->trip?->departure_at?->format('d M Y, h:i A') ?? '—',
                'amount' => $b->total_amount,
                'status' => $b->status,
            ]);

        $nextBooking = Booking::query()
            ->with([
                'trip:id,operator_id,route_id,bus_id,departure_at',
                'trip.operator:id,name',
                'trip.bus:id,name,bus_type',
                'trip.route:id,origin_location_id,destination_location_id',
                'trip.route.origin:id,name',
                'trip.route.destination:id,name',
                'boardingStop.counter:id,name',
                'seats:id,booking_id,seat_number',
            ])
            ->where('user_id', $user->id)
            ->where('status', 'confirmed')
            ->whereHas('trip', fn ($q) => $q->where('departure_at', '>=', now()))
            ->orderBy('id')
            ->first(['id', 'pnr', 'trip_id', 'boarding_stop_id', 'total_amount', 'status']);

        $nextTrip = $nextBooking ? [
            'id' => $nextBooking->id,
            'pnr' => $nextBooking->pnr,
            'operator' => $nextBooking->trip?->operator?->name ?? '—',
            'bus' => $nextBooking->trip?->bus?->name ?? '—',
            'bus_type' => $nextBooking->trip?->bus?->bus_type ?? '',
            'route' => ($nextBooking->trip?->route?->origin?->name ?? '—').' → '.($nextBooking->trip?->route?->destination?->name ?? '—'),
            'departure' => $nextBooking->trip?->departure_at?->format('d M Y, h:i A') ?? '—',
            'boarding_counter' => $nextBooking->boardingStop?->counter?->name ?? 'Main Counter',
            'seats' => $nextBooking->seats->pluck('seat_number')->implode(', '),
            'amount' => $nextBooking->total_amount,
        ] : null;

        $locations = Location::query()
            ->whereIn('slug', ['dhaka', 'chattogram', 'coxs-bazar', 'sylhet', 'rajshahi'])
            ->get(['id', 'name', 'slug'])
            ->keyBy('slug');

        $corridors = collect([
            ['from' => 'dhaka', 'to' => 'chattogram', 'label' => 'Dhaka → Chattogram'],
            ['from' => 'dhaka', 'to' => 'coxs-bazar', 'label' => "Dhaka → Cox's Bazar"],
            ['from' => 'dhaka', 'to' => 'sylhet', 'label' => 'Dhaka → Sylhet'],
            ['from' => 'dhaka', 'to' => 'rajshahi', 'label' => 'Dhaka → Rajshahi'],
        ])->map(function ($c) use ($locations) {
            $from = $locations->get($c['from']);
            $to = $locations->get($c['to']);
            if (! $from || ! $to) {
                return null;
            }

            return [
                'label' => $c['label'],
                'from' => $from->id,
                'to' => $to->id,
                'date' => today()->toDateString(),
            ];
        })->filter()->values();

        return Inertia::render('passenger/Dashboard', [
            'stats' => [
                'total_bookings' => Booking::where('user_id', $user->id)->count(),
                'upcoming_trips' => Booking::where('user_id', $user->id)
                    ->where('status', 'confirmed')
                    ->count(),
                'pending_payments' => Booking::where('user_id', $user->id)
                    ->where('status', 'pending')
                    ->count(),
                'total_spent' => (int) Booking::where('user_id', $user->id)
                    ->where('status', 'confirmed')
                    ->sum('total_amount'),
            ],
            'nextTrip' => $nextTrip,
            'popularRoutes' => $corridors,
            'recentBookings' => $recentBookings,
        ]);
    }

    public function counter(Request $request): Response
    {
        $user = $request->user();
        $counter = $user->counter_id ? Counter::with('location:id,name')->find($user->counter_id) : null;
        $operator = $user->operator_id ? Operator::find($user->operator_id) : null;

        $todayQuery = Booking::where('booked_by_user_id', $user->id)
            ->where('status', 'confirmed')
            ->whereDate('created_at', today());

        $weekQuery = Booking::where('booked_by_user_id', $user->id)
            ->where('status', 'confirmed')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay());

        $todaySeatsSold = (clone $todayQuery)->withCount('seats')->get()->sum('seats_count');

        $departures = $user->operator_id
            ? Trip::query()
                ->with(['route.origin:id,name', 'route.destination:id,name', 'bus:id,name,bus_type,total_seats'])
                ->withCount(['seats as available_seats_count' => fn ($q) => $q->where('status', 'available')])
                ->where('operator_id', $user->operator_id)
                ->whereIn('status', ['scheduled', 'boarding'])
                ->where('departure_at', '>=', now()->startOfDay())
                ->orderBy('departure_at')
                ->limit(8)
                ->get(['id', 'route_id', 'bus_id', 'departure_at', 'base_fare'])
            : [];

        $recentSales = Booking::query()
            ->with(['trip.route.origin:id,name', 'trip.route.destination:id,name', 'seats:id,booking_id,seat_number'])
            ->where('booked_by_user_id', $user->id)
            ->where('status', 'confirmed')
            ->latest()
            ->limit(6)
            ->get(['id', 'pnr', 'trip_id', 'passenger_name', 'passenger_phone', 'total_amount', 'created_at'])
            ->map(fn (Booking $b) => [
                'id' => $b->id,
                'pnr' => $b->pnr,
                'passenger_name' => $b->passenger_name,
                'passenger_phone' => $b->passenger_phone,
                'route' => ($b->trip?->route?->origin?->name ?? '—').' → '.($b->trip?->route?->destination?->name ?? '—'),
                'seats' => $b->seats->pluck('seat_number')->implode(', '),
                'total_amount' => $b->total_amount,
                'issued_at' => $b->created_at?->format('d M, h:i A') ?? '—',
            ]);

        return Inertia::render('counter/Dashboard', [
            'stats' => [
                'today_tickets' => (clone $todayQuery)->count(),
                'today_cash' => (int) (clone $todayQuery)->sum('total_amount'),
                'today_seats' => (int) $todaySeatsSold,
                'week_tickets' => (clone $weekQuery)->count(),
                'week_cash' => (int) (clone $weekQuery)->sum('total_amount'),
                'counter_id' => $user->counter_id,
                'counter_name' => $counter?->name ?? 'Counter Desk',
                'counter_location' => $counter?->location?->name ?? '',
                'operator_name' => $operator?->name ?? '',
            ],
            'departures' => $departures,
            'recentSales' => $recentSales,
        ]);
    }

    public function operator(Request $request): Response
    {
        $operatorId = $request->user()->operator_id;
        $operator = $operatorId ? Operator::find($operatorId) : null;

        $confirmedQuery = Booking::query()
            ->where('operator_id', $operatorId)
            ->where('status', 'confirmed');

        $grossSales = $operatorId ? (int) (clone $confirmedQuery)->sum('total_amount') : 0;
        $onlineSales = $operatorId ? (int) (clone $confirmedQuery)->where('source', 'online')->sum('total_amount') : 0;
        $counterSales = $operatorId ? (int) (clone $confirmedQuery)->where('source', 'counter')->sum('total_amount') : 0;
        $commissionRate = (float) ($operator?->commission_rate ?? 0);
        $commissionAmount = (int) round($onlineSales * ($commissionRate / 100));
        $netPayout = $grossSales - $commissionAmount;

        $totalSeats = $operatorId
            ? TripSeat::whereHas('trip', fn ($q) => $q->where('operator_id', $operatorId))->count()
            : 0;
        $bookedSeats = $operatorId
            ? TripSeat::whereHas('trip', fn ($q) => $q->where('operator_id', $operatorId))->where('status', 'booked')->count()
            : 0;
        $occupancy = $totalSeats > 0 ? round(($bookedSeats / $totalSeats) * 100, 1) : 0;

        $recentBookings = $operatorId
            ? Booking::query()
                ->with(['trip.route.origin:id,name', 'trip.route.destination:id,name', 'seats:id,booking_id,seat_number'])
                ->where('operator_id', $operatorId)
                ->where('status', 'confirmed')
                ->latest()
                ->limit(8)
                ->get(['id', 'pnr', 'trip_id', 'passenger_name', 'total_amount', 'source', 'created_at'])
                ->map(fn (Booking $b) => [
                    'id' => $b->id,
                    'pnr' => $b->pnr,
                    'passenger_name' => $b->passenger_name,
                    'route' => ($b->trip?->route?->origin?->name ?? '—').' → '.($b->trip?->route?->destination?->name ?? '—'),
                    'seats' => $b->seats->pluck('seat_number')->implode(', '),
                    'source' => $b->source,
                    'total_amount' => $b->total_amount,
                ])
            : [];

        $upcomingTrips = $operatorId
            ? Trip::query()
                ->with(['route.origin:id,name', 'route.destination:id,name', 'bus:id,name,bus_type,total_seats'])
                ->withCount(['seats as available_seats_count' => fn ($q) => $q->where('status', 'available')])
                ->where('operator_id', $operatorId)
                ->whereIn('status', ['scheduled', 'boarding'])
                ->where('departure_at', '>=', now())
                ->orderBy('departure_at')
                ->limit(5)
                ->get(['id', 'route_id', 'bus_id', 'departure_at', 'base_fare'])
                ->map(fn (Trip $t) => [
                    'id' => $t->id,
                    'route' => ($t->route?->origin?->name ?? '—').' → '.($t->route?->destination?->name ?? '—'),
                    'bus' => $t->bus?->name ?? '—',
                    'bus_type' => $t->bus?->bus_type ?? '',
                    'departure' => $t->departure_at?->format('d M, h:i A') ?? '—',
                    'available_seats' => (int) $t->available_seats_count,
                    'total_seats' => (int) ($t->bus?->total_seats ?? 0),
                    'base_fare' => $t->base_fare,
                ])
            : [];

        $dailyTrend = $this->buildSevenDayTrend($operatorId);

        return Inertia::render('operator/Dashboard', [
            'stats' => [
                'operator_name' => $operator?->name ?? 'Operator Portal',
                'buses' => $operatorId ? Bus::where('operator_id', $operatorId)->count() : 0,
                'routes' => $operatorId ? Route::where('operator_id', $operatorId)->count() : 0,
                'counters' => $operatorId ? Counter::where('operator_id', $operatorId)->count() : 0,
                'staff' => $operatorId ? User::where('operator_id', $operatorId)->where('role', 'counter_master')->count() : 0,
                'today_trips' => $operatorId ? Trip::where('operator_id', $operatorId)->whereDate('departure_at', today())->count() : 0,
                'upcoming_trips' => $operatorId ? Trip::where('operator_id', $operatorId)->whereIn('status', ['scheduled', 'boarding'])->where('departure_at', '>=', now())->count() : 0,
                'gross_sales' => $grossSales,
                'online_sales' => $onlineSales,
                'counter_sales' => $counterSales,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'net_payout' => $netPayout,
                'occupancy' => $occupancy,
                'confirmed_tickets' => $operatorId ? (clone $confirmedQuery)->count() : 0,
            ],
            'recentBookings' => $recentBookings,
            'upcomingTrips' => $upcomingTrips,
            'dailyTrend' => $dailyTrend,
        ]);
    }

    public function admin(): Response
    {
        $operators = Operator::query()
            ->withSum(['bookings as confirmed_gross' => fn ($q) => $q->where('status', 'confirmed')], 'total_amount')
            ->withSum(['bookings as online_gross' => fn ($q) => $q->where('status', 'confirmed')->where('source', 'online')], 'total_amount')
            ->withCount(['bookings as confirmed_count' => fn ($q) => $q->where('status', 'confirmed')])
            ->orderByDesc('confirmed_gross')
            ->get(['id', 'name', 'commission_rate', 'status'])
            ->map(function (Operator $op) {
                $gross = (int) ($op->confirmed_gross ?? 0);
                $onlineGross = (int) ($op->online_gross ?? 0);
                $commission = (int) round($onlineGross * ((float) $op->commission_rate / 100));

                return [
                    'id' => $op->id,
                    'name' => $op->name,
                    'status' => $op->status,
                    'confirmed_count' => (int) $op->confirmed_count,
                    'gross_sales' => $gross,
                    'commission_rate' => $op->commission_rate,
                    'platform_commission' => $commission,
                    'net_payable' => $gross - $commission,
                ];
            });

        $recentBookings = Booking::query()
            ->with([
                'operator:id,name',
                'trip.route.origin:id,name',
                'trip.route.destination:id,name',
                'seats:id,booking_id,seat_number',
            ])
            ->where('status', 'confirmed')
            ->latest()
            ->limit(6)
            ->get(['id', 'pnr', 'operator_id', 'trip_id', 'passenger_name', 'total_amount', 'source', 'created_at'])
            ->map(fn (Booking $b) => [
                'id' => $b->id,
                'pnr' => $b->pnr,
                'operator' => $b->operator?->name ?? '—',
                'passenger_name' => $b->passenger_name,
                'route' => ($b->trip?->route?->origin?->name ?? '—').' → '.($b->trip?->route?->destination?->name ?? '—'),
                'seats' => $b->seats->pluck('seat_number')->implode(', '),
                'source' => $b->source,
                'total_amount' => $b->total_amount,
            ]);

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'locations' => Location::count(),
                'operators' => Operator::count(),
                'pending_operators' => Operator::where('status', 'pending')->count(),
                'users' => User::count(),
                'buses' => Bus::count(),
                'routes' => Route::count(),
                'upcoming_trips' => Trip::whereIn('status', ['scheduled', 'boarding'])->where('departure_at', '>=', now())->count(),
                'total_tickets' => Booking::where('status', 'confirmed')->count(),
                'today_tickets' => Booking::where('status', 'confirmed')->whereDate('created_at', today())->count(),
                'gross_volume' => (int) Booking::where('status', 'confirmed')->sum('total_amount'),
                'online_volume' => (int) Booking::where('status', 'confirmed')->where('source', 'online')->sum('total_amount'),
                'counter_volume' => (int) Booking::where('status', 'confirmed')->where('source', 'counter')->sum('total_amount'),
                'total_commission' => (int) $operators->sum('platform_commission'),
            ],
            'settlements' => $operators,
            'recentBookings' => $recentBookings,
            'dailyTrend' => $this->buildSevenDayTrend(null),
        ]);
    }

    private function buildSevenDayTrend(?int $operatorId): array
    {
        $start = Carbon::today()->subDays(6);
        $bookings = Booking::query()
            ->where('status', 'confirmed')
            ->where('created_at', '>=', $start->copy()->startOfDay())
            ->when($operatorId, fn ($q) => $q->where('operator_id', $operatorId))
            ->get(['created_at', 'total_amount']);

        $grouped = $bookings->groupBy(fn (Booking $b) => $b->created_at->toDateString());

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $start->copy()->addDays($i);
            $key = $d->toDateString();
            $items = $grouped->get($key, collect());

            $days[] = [
                'date' => $key,
                'label' => $d->format('D'),
                'day_num' => $d->format('d M'),
                'tickets' => $items->count(),
                'revenue' => (int) $items->sum('total_amount'),
            ];
        }

        return $days;
    }
}
