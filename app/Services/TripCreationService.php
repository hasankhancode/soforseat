<?php

namespace App\Services;

use App\Models\Bus;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\TripStop;
use Illuminate\Support\Facades\DB;

class TripCreationService
{
    public function create(int $operatorId, array $data): Trip
    {
        return DB::transaction(function () use ($operatorId, $data) {
            $bus = Bus::where('operator_id', $operatorId)->findOrFail($data['bus_id']);

            $trip = Trip::create([
                'operator_id' => $operatorId,
                'route_id' => $data['route_id'],
                'bus_id' => $bus->id,
                'departure_at' => $data['departure_at'],
                'arrival_at' => $data['arrival_at'],
                'base_fare' => $data['base_fare'],
                'status' => 'scheduled',
            ]);

            $sortOrder = 0;
            foreach ($data['boarding_stops'] ?? [] as $stop) {
                TripStop::create([
                    'trip_id' => $trip->id,
                    'counter_id' => $stop['counter_id'],
                    'type' => 'boarding',
                    'stop_time' => $stop['stop_time'],
                    'sort_order' => $sortOrder++,
                ]);
            }

            foreach ($data['dropping_stops'] ?? [] as $stop) {
                TripStop::create([
                    'trip_id' => $trip->id,
                    'counter_id' => $stop['counter_id'],
                    'type' => 'dropping',
                    'stop_time' => $stop['stop_time'],
                    'sort_order' => $sortOrder++,
                ]);
            }

            $now = now();
            $seatRows = [];
            foreach ($bus->seat_map['rows'] ?? [] as $row) {
                foreach ($row['seats'] ?? [] as $seatNumber) {
                    if ($seatNumber === null) {
                        continue;
                    }

                    $seatRows[] = [
                        'trip_id' => $trip->id,
                        'seat_number' => $seatNumber,
                        'fare' => $trip->base_fare,
                        'status' => 'available',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($seatRows !== []) {
                TripSeat::insert($seatRows);
            }

            return $trip;
        });
    }
}
