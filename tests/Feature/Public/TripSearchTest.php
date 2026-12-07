<?php

namespace Tests\Feature\Public;

use App\Models\Bus;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Services\SeatMapGenerator;
use App\Services\TripCreationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_and_trip_search_returns_only_approved_upcoming_trips(): void
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $ctg = Location::create(['name' => 'Chattogram', 'slug' => 'chattogram', 'division' => 'Chattogram', 'is_active' => true]);

        $approvedOp = Operator::create(['name' => 'Hanif Enterprise', 'slug' => 'hanif', 'phone' => '01711111111', 'status' => 'approved']);
        $suspendedOp = Operator::create(['name' => 'Suspended Line', 'slug' => 'suspended', 'phone' => '01722222222', 'status' => 'suspended']);

        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, false);

        $acBus = Bus::create([
            'operator_id' => $approvedOp->id,
            'name' => 'Scania AC',
            'registration_number' => 'DHAKA-BA-11-1111',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $suspendedBus = Bus::create([
            'operator_id' => $suspendedOp->id,
            'name' => 'Suspended Coach',
            'registration_number' => 'DHAKA-BA-11-2222',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $approvedRoute = Route::create([
            'operator_id' => $approvedOp->id,
            'origin_location_id' => $dhaka->id,
            'destination_location_id' => $ctg->id,
            'is_active' => true,
        ]);

        $suspendedRoute = Route::create([
            'operator_id' => $suspendedOp->id,
            'origin_location_id' => $dhaka->id,
            'destination_location_id' => $ctg->id,
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay();
        $tripService = app(TripCreationService::class);

        $tripService->create($approvedOp->id, [
            'route_id' => $approvedRoute->id,
            'bus_id' => $acBus->id,
            'departure_at' => $tomorrow->copy()->setTime(9, 0)->toDateTimeString(),
            'arrival_at' => $tomorrow->copy()->setTime(15, 0)->toDateTimeString(),
            'base_fare' => 1200,
        ]);

        $tripService->create($suspendedOp->id, [
            'route_id' => $suspendedRoute->id,
            'bus_id' => $suspendedBus->id,
            'departure_at' => $tomorrow->copy()->setTime(10, 0)->toDateTimeString(),
            'arrival_at' => $tomorrow->copy()->setTime(16, 0)->toDateTimeString(),
            'base_fare' => 900,
        ]);

        $this->get('/')->assertOk();

        $this->get("/trips/search?from={$dhaka->id}&to={$ctg->id}&date={$tomorrow->toDateString()}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/Trips/Index')
                ->has('trips', 1)
                ->where('trips.0.base_fare', 1200)
                ->where('trips.0.available_seats_count', 40)
            );

        $this->get("/trips/search?from={$dhaka->id}&to={$ctg->id}&date={$tomorrow->toDateString()}&bus_type=non_ac")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('trips', 0));
    }
}
