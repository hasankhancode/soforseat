<?php

namespace Tests\Feature\Operator;

use App\Enums\UserRole;
use App\Models\Bus;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use App\Services\SeatMapGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteAndTripTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_create_route_and_trip_with_auto_generated_seats_and_stops(): void
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $sylhet = Location::create(['name' => 'Sylhet', 'slug' => 'sylhet', 'division' => 'Sylhet', 'is_active' => true]);
        $operator = Operator::create(['name' => 'Ena Transport', 'slug' => 'ena-transport', 'phone' => '01711111111', 'status' => 'approved']);
        $otherOperator = Operator::create(['name' => 'Other Bus', 'slug' => 'other-bus', 'phone' => '01722222222', 'status' => 'approved']);

        $admin = User::factory()->create([
            'role' => UserRole::OPERATOR_ADMIN,
            'operator_id' => $operator->id,
            'is_active' => true,
        ]);

        $boardingCounter = Counter::create(['operator_id' => $operator->id, 'location_id' => $dhaka->id, 'name' => 'Mohakhali', 'is_active' => true]);
        $droppingCounter = Counter::create(['operator_id' => $operator->id, 'location_id' => $sylhet->id, 'name' => 'Kadamtali', 'is_active' => true]);

        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, true);
        $bus = Bus::create([
            'operator_id' => $operator->id,
            'name' => 'Hyundai Universe',
            'registration_number' => 'DHAKA-METRO-BA-14-1001',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $otherBus = Bus::create([
            'operator_id' => $otherOperator->id,
            'name' => 'Other Coach',
            'registration_number' => 'DHAKA-METRO-BA-14-9999',
            'bus_type' => 'non_ac',
            'seat_layout_type' => '2x2',
            'total_seats' => 40,
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/operator/routes', [
            'origin_location_id' => $dhaka->id,
            'destination_location_id' => $sylhet->id,
            'distance_km' => 240,
            'estimated_duration_minutes' => 330,
            'is_active' => true,
        ])->assertRedirect();

        $route = Route::where('operator_id', $operator->id)->first();
        $this->assertNotNull($route);

        $departure = now()->addDay()->setTime(8, 30);
        $arrival = $departure->copy()->addHours(6);

        $this->actingAs($admin)->post('/operator/trips', [
            'route_id' => $route->id,
            'bus_id' => $otherBus->id,
            'departure_at' => $departure->toDateTimeString(),
            'arrival_at' => $arrival->toDateTimeString(),
            'base_fare' => 950,
        ])->assertSessionHasErrors('bus_id');

        $this->actingAs($admin)->post('/operator/trips', [
            'route_id' => $route->id,
            'bus_id' => $bus->id,
            'departure_at' => $departure->toDateTimeString(),
            'arrival_at' => $arrival->toDateTimeString(),
            'base_fare' => 950,
            'boarding_stops' => [['counter_id' => $boardingCounter->id, 'stop_time' => $departure->toDateTimeString()]],
            'dropping_stops' => [['counter_id' => $droppingCounter->id, 'stop_time' => $arrival->toDateTimeString()]],
        ])->assertRedirect();

        $trip = Trip::where('operator_id', $operator->id)->first();
        $this->assertNotNull($trip);
        $this->assertSame(41, TripSeat::where('trip_id', $trip->id)->count());
        $this->assertSame(2, $trip->stops()->count());
    }
}
