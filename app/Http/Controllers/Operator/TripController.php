<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\StoreTripRequest;
use App\Http\Requests\Operator\UpdateTripRequest;
use App\Models\Bus;
use App\Models\Counter;
use App\Models\Route;
use App\Models\Trip;
use App\Services\TripCreationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TripController extends Controller
{
    public function __construct(private readonly TripCreationService $tripCreationService) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Trip::class);

        $operatorId = $request->user()->operator_id;

        $trips = Trip::query()
            ->with([
                'route.origin:id,name',
                'route.destination:id,name',
                'bus:id,name,bus_type,total_seats',
            ])
            ->withCount([
                'seats as available_seats_count' => fn ($q) => $q->where('status', 'available'),
            ])
            ->where('operator_id', $operatorId)
            ->orderByDesc('departure_at')
            ->paginate(15, ['id', 'operator_id', 'route_id', 'bus_id', 'departure_at', 'arrival_at', 'base_fare', 'status'])
            ->withQueryString();

        $routes = Route::query()
            ->with(['origin:id,name', 'destination:id,name'])
            ->where('operator_id', $operatorId)
            ->where('is_active', true)
            ->get(['id', 'origin_location_id', 'destination_location_id']);

        $buses = Bus::query()
            ->where('operator_id', $operatorId)
            ->where('is_active', true)
            ->get(['id', 'name', 'bus_type', 'total_seats']);

        $counters = Counter::query()
            ->with('location:id,name')
            ->where('operator_id', $operatorId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'location_id', 'name']);

        return Inertia::render('operator/Trips/Index', [
            'trips' => $trips,
            'routes' => $routes,
            'buses' => $buses,
            'counters' => $counters,
        ]);
    }

    public function store(StoreTripRequest $request): RedirectResponse
    {
        $this->tripCreationService->create(
            $request->user()->operator_id,
            $request->validated(),
        );

        return back()->with('status', 'Trip scheduled and seats generated.');
    }

    public function update(UpdateTripRequest $request, Trip $trip): RedirectResponse
    {
        $trip->update($request->validated());

        return back()->with('status', 'Trip updated.');
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        Gate::authorize('delete', $trip);

        if ($trip->bookings()->exists()) {
            return back()->withErrors([
                'trip' => 'Cannot delete a trip that already has bookings.',
            ]);
        }

        $trip->delete();

        return back()->with('status', 'Trip deleted.');
    }
}
