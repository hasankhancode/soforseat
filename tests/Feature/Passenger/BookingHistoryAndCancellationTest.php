<?php

namespace Tests\Feature\Passenger;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Bus;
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

class BookingHistoryAndCancellationTest extends TestCase
{
    use RefreshDatabase;

    private function createBookingForUser(User $user, int $hoursAhead = 12): Booking
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka-'.uniqid(), 'division' => 'Dhaka', 'is_active' => true]);
        $sylhet = Location::create(['name' => 'Sylhet', 'slug' => 'sylhet-'.uniqid(), 'division' => 'Sylhet', 'is_active' => true]);
        $operator = Operator::create(['name' => 'Hanif', 'slug' => 'hanif-'.uniqid(), 'phone' => '01711111111', 'status' => 'approved']);
        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, false);

        $bus = Bus::create([
            'operator_id' => $operator->id,
            'name' => 'Scania AC',
            'registration_number' => 'DHAKA-BA-'.rand(1000, 9999),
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

        $departure = now()->addHours($hoursAhead);
        $trip = app(TripCreationService::class)->create($operator->id, [
            'route_id' => $route->id,
            'bus_id' => $bus->id,
            'departure_at' => $departure->toDateTimeString(),
            'arrival_at' => $departure->copy()->addHours(5)->toDateTimeString(),
            'base_fare' => 950,
        ]);

        return app(SeatLockService::class)->holdSeats($trip, $user, 'user:'.$user->id, ['A1']);
    }

    public function test_passenger_can_view_bookings_and_cancel_eligible_booking(): void
    {
        $passenger = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);
        $otherUser = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);
        $booking = $this->createBookingForUser($passenger, 12);
        $booking->update(['status' => 'confirmed', 'expires_at' => null]);
        TripSeat::where('booking_id', $booking->id)->update(['status' => 'booked']);

        $this->actingAs($passenger)
            ->get('/passenger/bookings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bookings.data', 1));

        $this->actingAs($otherUser)
            ->post("/passenger/bookings/{$booking->id}/cancel")
            ->assertForbidden();

        $this->actingAs($passenger)
            ->post("/passenger/bookings/{$booking->id}/cancel")
            ->assertRedirect();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('trip_seats', [
            'trip_id' => $booking->trip_id,
            'seat_number' => 'A1',
            'status' => 'available',
            'booking_id' => null,
        ]);
    }

    public function test_confirmed_ticket_cannot_be_cancelled_within_2_hours_of_departure(): void
    {
        $passenger = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);
        $booking = $this->createBookingForUser($passenger, 1);
        $booking->update(['status' => 'confirmed', 'expires_at' => null]);

        $this->actingAs($passenger)
            ->post("/passenger/bookings/{$booking->id}/cancel")
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }
}
