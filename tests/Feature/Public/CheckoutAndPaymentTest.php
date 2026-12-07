<?php

namespace Tests\Feature\Public;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Bus;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Payment;
use App\Models\Route;
use App\Models\User;
use App\Services\SeatLockService;
use App\Services\SeatMapGenerator;
use App\Services\TripCreationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createTripAndBooking(): array
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $ctg = Location::create(['name' => 'Chattogram', 'slug' => 'chattogram', 'division' => 'Chattogram', 'is_active' => true]);
        $operator = Operator::create(['name' => 'Hanif', 'slug' => 'hanif', 'phone' => '01711111111', 'status' => 'approved']);
        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, false);

        $bus = Bus::create([
            'operator_id' => $operator->id,
            'name' => 'Scania AC',
            'registration_number' => 'DHAKA-BA-11-5566',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'total_seats' => $generated['total_seats'],
            'seat_map' => $generated['seat_map'],
            'is_active' => true,
        ]);

        $route = Route::create([
            'operator_id' => $operator->id,
            'origin_location_id' => $dhaka->id,
            'destination_location_id' => $ctg->id,
            'is_active' => true,
        ]);

        $trip = app(TripCreationService::class)->create($operator->id, [
            'route_id' => $route->id,
            'bus_id' => $bus->id,
            'departure_at' => now()->addDay()->setTime(8, 0)->toDateTimeString(),
            'arrival_at' => now()->addDay()->setTime(14, 0)->toDateTimeString(),
            'base_fare' => 1100,
        ]);

        $user = User::factory()->create([
            'phone' => '01755555555',
            'password' => 'StrongPass#123',
            'role' => UserRole::PASSENGER,
            'is_active' => true,
        ]);

        $booking = app(SeatLockService::class)->holdSeats($trip, $user, 'user:'.$user->id, ['A1']);

        return [$trip, $user, $booking];
    }

    public function test_guest_viewing_seats_is_redirected_back_to_seats_after_login(): void
    {
        [$trip, $user] = $this->createTripAndBooking();

        $this->get("/trips/{$trip->id}/seats")->assertOk();

        $this->post('/login', [
            'login' => $user->phone,
            'password' => 'StrongPass#123',
        ])->assertRedirect(route('trips.seats', $trip));
    }

    public function test_sslcommerz_initiate_and_server_side_validation_confirms_booking(): void
    {
        config([
            'sslcommerz.store_id' => 'testbox',
            'sslcommerz.store_password' => 'qwerty',
        ]);

        [, $user, $booking] = $this->createTripAndBooking();

        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/EasyCheckOut/test123',
            ], 200),
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'amount' => '1100.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK-TX-999',
                'card_type' => 'bKash-bKash',
            ], 200),
        ]);

        $this->actingAs($user)
            ->post("/bookings/{$booking->id}/pay", [
                'passenger_name' => 'Hasan Khan',
                'passenger_phone' => '+8801755555555',
                'passenger_email' => 'hasan@example.com',
                'passenger_gender' => 'male',
            ])
            ->assertRedirect('https://sandbox.sslcommerz.com/EasyCheckOut/test123');

        $payment = Payment::where('booking_id', $booking->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('initiated', $payment->status);

        $this->post('/payment/sslcommerz/success', [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VAL-12345',
        ])->assertRedirect(route('bookings.ticket', $booking));

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
            'val_id' => 'VAL-12345',
            'card_type' => 'bKash-bKash',
        ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('trip_seats', [
            'booking_id' => $booking->id,
            'seat_number' => 'A1',
            'status' => 'booked',
        ]);

        $this->actingAs($user)->get("/bookings/{$booking->id}/ticket")->assertOk();

        $this->actingAs($user)
            ->get("/bookings/{$booking->id}/ticket/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
