<?php

namespace Tests\Feature\Public;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Bus;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Models\TripSeat;
use App\Models\User;
use App\Services\SeatMapGenerator;
use App\Services\TripCreationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatSelectionAndLockTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleTrip(): array
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $sylhet = Location::create(['name' => 'Sylhet', 'slug' => 'sylhet', 'division' => 'Sylhet', 'is_active' => true]);
        $operator = Operator::create(['name' => 'Hanif', 'slug' => 'hanif', 'phone' => '01711111111', 'status' => 'approved']);
        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, false);

        $bus = Bus::create([
            'operator_id' => $operator->id,
            'name' => 'Scania AC',
            'registration_number' => 'DHAKA-BA-11-3344',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $route = Route::create([
            'operator_id' => $operator->id,
            'origin_location_id' => $dhaka->id,
            'destination_location_id' => $sylhet->id,
            'is_active' => true,
        ]);

        $trip = app(TripCreationService::class)->create($operator->id, [
            'route_id' => $route->id,
            'bus_id' => $bus->id,
            'departure_at' => now()->addDay()->setTime(9, 0)->toDateTimeString(),
            'arrival_at' => now()->addDay()->setTime(15, 0)->toDateTimeString(),
            'base_fare' => 900,
        ]);

        return [$trip];
    }

    public function test_passenger_can_hold_seats_and_prevents_double_booking(): void
    {
        [$trip] = $this->createSampleTrip();
        $userA = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);
        $userB = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);

        $this->get("/trips/{$trip->id}/seats")->assertOk();

        $this->actingAs($userA)->post("/trips/{$trip->id}/hold", [
            'seat_numbers' => ['A1', 'A2'],
        ])->assertRedirect();

        $booking = Booking::where('user_id', $userA->id)->first();
        $this->assertNotNull($booking);
        $this->assertSame(1800, $booking->total_amount);
        $this->assertSame('pending', $booking->status);

        $this->actingAs($userB)->get("/bookings/{$booking->id}/checkout")->assertForbidden();
        $this->actingAs($userA)->get("/bookings/{$booking->id}/checkout")->assertOk();

        $this->actingAs($userB)->post("/trips/{$trip->id}/hold", [
            'seat_numbers' => ['A2', 'B1'],
        ])->assertSessionHasErrors('seat_numbers');

        TripSeat::where('booking_id', $booking->id)->update(['locked_until' => now()->subMinute()]);

        $this->actingAs($userB)->post("/trips/{$trip->id}/hold", [
            'seat_numbers' => ['A2'],
        ])->assertRedirect();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'expired']);
    }

    public function test_instant_seat_toggle_prevents_two_users_selecting_same_seat(): void
    {
        [$trip] = $this->createSampleTrip();
        $userA = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);
        $userB = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);

        $this->actingAs($userA)
            ->postJson("/trips/{$trip->id}/seats/toggle", ['seat_number' => 'B1'])
            ->assertOk()
            ->assertJsonPath('action', 'locked');

        $this->actingAs($userB)
            ->postJson("/trips/{$trip->id}/seats/toggle", ['seat_number' => 'B1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('seat_number');

        $this->actingAs($userA)
            ->postJson("/trips/{$trip->id}/seats/toggle", ['seat_number' => 'B1'])
            ->assertOk()
            ->assertJsonPath('action', 'unlocked');

        $this->actingAs($userB)
            ->postJson("/trips/{$trip->id}/seats/toggle", ['seat_number' => 'B1'])
            ->assertOk()
            ->assertJsonPath('action', 'locked');
    }

    public function test_guest_can_select_and_lock_seats_without_logging_in(): void
    {
        [$trip] = $this->createSampleTrip();

        $this->postJson("/trips/{$trip->id}/seats/toggle", ['seat_number' => 'C1'])
            ->assertOk()
            ->assertJsonPath('action', 'locked');

        $this->assertDatabaseHas('trip_seats', [
            'trip_id' => $trip->id,
            'seat_number' => 'C1',
            'status' => 'locked',
        ]);
    }
}
