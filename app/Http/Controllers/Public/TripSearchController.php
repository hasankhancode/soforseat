<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\SearchTripsRequest;
use App\Models\Location;
use App\Models\Operator;
use App\Services\TripSearchService;
use Inertia\Inertia;
use Inertia\Response;

class TripSearchController extends Controller
{
    public function __construct(private readonly TripSearchService $tripSearchService) {}

    public function home(): Response
    {
        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'division']);

        return Inertia::render('public/Home', [
            'locations' => $locations,
            'today' => now()->toDateString(),
        ]);
    }

    public function search(SearchTripsRequest $request): Response
    {
        $filters = $request->validated();
        $trips = $this->tripSearchService->search($filters);

        $locations = Location::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'division']);

        $operators = Operator::query()
            ->where('status', 'approved')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('public/Trips/Index', [
            'trips' => $trips,
            'locations' => $locations,
            'operators' => $operators,
            'filters' => [
                'from' => (int) $filters['from'],
                'to' => (int) $filters['to'],
                'date' => $filters['date'],
                'bus_type' => $filters['bus_type'] ?? '',
                'operator_id' => isset($filters['operator_id']) ? (int) $filters['operator_id'] : '',
            ],
        ]);
    }
}
