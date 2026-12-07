<?php

namespace Tests\Feature\Operator;

use App\Enums\UserRole;
use App\Models\Bus;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Models\TripSeat;
use App\Models\User;
use App\Services\SeatLockService;
use App\Services\SeatMapGenerator;
use App\Services\TripCreationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAndSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_admin_can_create_and_update_counter_staff_with_isolation(): void
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $opA = Operator::create(['name' => 'Op A', 'slug' => 'op-a', 'phone' => '01711111111', 'status' => 'approved']);
        $opB = Operator::create(['name' => 'Op B', 'slug' => 'op-b', 'phone' => '01722222222', 'status' => 'approved']);

        $counterA = Counter::create(['operator_id' => $opA->id, 'location_id' => $dhaka->id, 'name' => 'Gabtoli', 'is_active' => true]);
        $counterB = Counter::create(['operator_id' => $opB->id, 'location_id' => $dhaka->id, 'name' => 'Mohakhali', 'is_active' => true]);

        $adminA = User::factory()->create(['role' => UserRole::OPERATOR_ADMIN, 'operator_id' => $opA->id, 'is_active' => true]);

        $this->actingAs($adminA)->post('/operator/staff', [
            'name' => 'Kamal Staff',
            'phone' => '01788888888',
            'counter_id' => $counterB->id,
            'password' => 'SecretPass#123',
        ])->assertSessionHasErrors('counter_id');

        $this->actingAs($adminA)->post('/operator/staff', [
            'name' => 'Kamal Staff',
            'phone' => '+8801788888888',
            'counter_id' => $counterA->id,
            'password' => 'SecretPass#123',
        ])->assertRedirect();

        $staff = User::where('phone', '01788888888')->first();
        $this->assertNotNull($staff);
        $this->assertSame(UserRole::COUNTER_MASTER, $staff->role);
        $this->assertSame($opA->id, $staff->operator_id);
        $this->assertSame($counterA->id, $staff->counter_id);

        $this->actingAs($adminA)->put("/operator/staff/{$staff->id}", [
            'name' => 'Kamal Updated',
            'counter_id' => $counterA->id,
            'is_active' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'Kamal Updated', 'is_active' => false]);
    }

    public function test_release_expired_command_frees_expired_seat_locks(): void
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $sylhet = Location::create(['name' => 'Sylhet', 'slug' => 'sylhet', 'division' => 'Sylhet', 'is_active' => true]);
        $operator = Operator::create(['name' => 'Hanif', 'slug' => 'hanif', 'phone' => '01711111111', 'status' => 'approved']);
        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, false);

        $bus = Bus::create([
            'operator_id' => $operator->id,
            'name' => 'Scania AC',
            'registration_number' => 'DHAKA-BA-11-6677',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $route = Route::create(['operator_id' => $operator->id, 'origin_location_id' => $dhaka->id, 'destination_location_id' => $sylhet->id, 'is_active' => true]);
        $trip = app(TripCreationService::class)->create($operator->id, [
            'route_id' => $route->id,
            'bus_id' => $bus->id,
            'departure_at' => now()->addDay()->setTime(8, 0)->toDateTimeString(),
            'arrival_at' => now()->addDay()->setTime(14, 0)->toDateTimeString(),
            'base_fare' => 900,
        ]);

        $user = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);
        $booking = app(SeatLockService::class)->holdSeats($trip, $user, 'user:'.$user->id, ['A1']);

        TripSeat::where('booking_id', $booking->id)->update(['locked_until' => now()->subMinutes(5)]);

        $this->artisan('bookings:release-expired')->assertExitCode(0);

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'expired']);
        $this->assertDatabaseHas('trip_seats', [
            'trip_id' => $trip->id,
            'seat_number' => 'A1',
            'status' => 'available',
            'booking_id' => null,
        ]);
    }
}
