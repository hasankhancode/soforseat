<?php

namespace App\Services;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class TripSearchService
{
    public function search(array $filters): Collection
    {
        $date = Carbon::parse($filters['date']);
        $busType = $filters['bus_type'] ?? null;
        $operatorId = $filters['operator_id'] ?? null;

        return Trip::query()
            ->with([
                'operator:id,name,slug',
                'bus:id,name,bus_type,seat_layout_type,total_seats',
                'route:id,origin_location_id,destination_location_id,distance_km,estimated_duration_minutes',
                'route.origin:id,name',
                'route.destination:id,name',
                'stops.counter:id,name,address',
            ])
            ->withCount([
                'seats as available_seats_count' => fn ($q) => $q->where('status', 'available'),
            ])
            ->whereIn('status', ['scheduled', 'boarding'])
            ->whereDate('departure_at', $date->toDateString())
            ->where('departure_at', '>', now())
            ->whereHas('operator', fn ($q) => $q->where('status', 'approved'))
            ->whereHas('route', function ($q) use ($filters) {
                $q->where('origin_location_id', $filters['from'])
                    ->where('destination_location_id', $filters['to'])
                    ->where('is_active', true);
            })
            ->when($busType, fn ($q) => $q->whereHas('bus', fn ($b) => $b->where('bus_type', $busType)))
            ->when($operatorId, fn ($q) => $q->where('operator_id', $operatorId))
            ->orderBy('departure_at')
            ->get(['id', 'operator_id', 'route_id', 'bus_id', 'departure_at', 'arrival_at', 'base_fare', 'status']);
    }
}
