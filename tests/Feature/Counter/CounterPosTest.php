<?php

namespace Tests\Feature\Counter;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Bus;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Models\User;
use App\Services\SeatMapGenerator;
use App\Services\TripCreationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_counter_master_can_issue_cash_ticket_for_own_operator_only(): void
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $sylhet = Location::create(['name' => 'Sylhet', 'slug' => 'sylhet', 'division' => 'Sylhet', 'is_active' => true]);

        $opA = Operator::create(['name' => 'Operator A', 'slug' => 'op-a', 'phone' => '01711111111', 'status' => 'approved']);
        $opB = Operator::create(['name' => 'Operator B', 'slug' => 'op-b', 'phone' => '01722222222', 'status' => 'approved']);

        $counterA = Counter::create(['operator_id' => $opA->id, 'location_id' => $dhaka->id, 'name' => 'Gabtoli', 'is_active' => true]);

        $counterMaster = User::factory()->create([
            'role' => UserRole::COUNTER_MASTER,
            'operator_id' => $opA->id,
            'counter_id' => $counterA->id,
            'is_active' => true,
        ]);

        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, false);

        $busA = Bus::create([
            'operator_id' => $opA->id,
            'name' => 'Coach A',
            'registration_number' => 'DHAKA-BA-11-7777',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $busB = Bus::create([
            'operator_id' => $opB->id,
            'name' => 'Coach B',
            'registration_number' => 'DHAKA-BA-11-8888',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $routeA = Route::create(['operator_id' => $opA->id, 'origin_location_id' => $dhaka->id, 'destination_location_id' => $sylhet->id, 'is_active' => true]);
        $routeB = Route::create(['operator_id' => $opB->id, 'origin_location_id' => $dhaka->id, 'destination_location_id' => $sylhet->id, 'is_active' => true]);

        $tripService = app(TripCreationService::class);
        $tripA = $tripService->create($opA->id, [
            'route_id' => $routeA->id,
            'bus_id' => $busA->id,
            'departure_at' => now()->addDay()->setTime(9, 0)->toDateTimeString(),
            'arrival_at' => now()->addDay()->setTime(14, 0)->toDateTimeString(),
            'base_fare' => 850,
        ]);

        $tripB = $tripService->create($opB->id, [
            'route_id' => $routeB->id,
            'bus_id' => $busB->id,
            'departure_at' => now()->addDay()->setTime(10, 0)->toDateTimeString(),
            'arrival_at' => now()->addDay()->setTime(15, 0)->toDateTimeString(),
            'base_fare' => 850,
        ]);

        $this->actingAs($counterMaster)->get("/counter/trips/{$tripB->id}/sell")->assertForbidden();
        $this->actingAs($counterMaster)->get("/counter/trips/{$tripA->id}/sell")->assertOk();

        $this->actingAs($counterMaster)->post("/counter/trips/{$tripA->id}/sell", [
            'seat_numbers' => ['B1', 'B2'],
            'passenger_name' => 'Rahim Uddin',
            'passenger_phone' => '+8801799887766',
        ])->assertRedirect();

        $booking = Booking::where('trip_id', $tripA->id)->first();
        $this->assertNotNull($booking);
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('counter', $booking->source);
        $this->assertSame(1700, $booking->total_amount);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'gateway' => 'cash',
            'status' => 'paid',
            'amount' => 1700,
        ]);
    }
}
