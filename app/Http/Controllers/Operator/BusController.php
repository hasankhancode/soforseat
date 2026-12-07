<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\StoreBusRequest;
use App\Http\Requests\Operator\UpdateBusRequest;
use App\Models\Bus;
use App\Services\SeatMapGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BusController extends Controller
{
    public function __construct(private readonly SeatMapGenerator $seatMapGenerator) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Bus::class);

        $buses = Bus::query()
            ->where('operator_id', $request->user()->operator_id)
            ->latest()
            ->get(['id', 'operator_id', 'name', 'registration_number', 'bus_type', 'seat_layout_type', 'total_seats', 'seat_map', 'is_active']);

        return Inertia::render('operator/Buses/Index', [
            'buses' => $buses,
        ]);
    }

    public function store(StoreBusRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $generated = $this->seatMapGenerator->generate(
            $data['seat_layout_type'],
            (int) $data['rows'],
            (bool) ($data['last_row_five'] ?? false),
        );

        Bus::create([
            'operator_id' => $request->user()->operator_id,
            'name' => $data['name'],
            'registration_number' => $data['registration_number'],
            'bus_type' => $data['bus_type'],
            'seat_layout_type' => $data['seat_layout_type'],
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => $data['is_active'] ?? true,
        ]);

        return back()->with('status', 'Bus added to fleet.');
    }

    public function update(UpdateBusRequest $request, Bus $bus): RedirectResponse
    {
        $data = $request->validated();
        $generated = $this->seatMapGenerator->generate(
            $data['seat_layout_type'],
            (int) $data['rows'],
            (bool) ($data['last_row_five'] ?? false),
        );

        $bus->update([
            'name' => $data['name'],
            'registration_number' => $data['registration_number'],
            'bus_type' => $data['bus_type'],
            'seat_layout_type' => $data['seat_layout_type'],
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => $data['is_active'] ?? true,
        ]);

        return back()->with('status', 'Bus updated.');
    }

    public function destroy(Bus $bus): RedirectResponse
    {
        Gate::authorize('delete', $bus);

        if ($bus->trips()->exists()) {
            return back()->withErrors([
                'bus' => 'Cannot delete a bus that has scheduled trips.',
            ]);
        }

        $bus->delete();

        return back()->with('status', 'Bus removed.');
    }
}
