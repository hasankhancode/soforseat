<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Bus;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Models\User;
use App\Services\SeatMapGenerator;
use App\Services\TripCreationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsAndUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_and_admin_dashboards_compute_accurate_commission_and_settlement(): void
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $sylhet = Location::create(['name' => 'Sylhet', 'slug' => 'sylhet', 'division' => 'Sylhet', 'is_active' => true]);
        $operator = Operator::create([
            'name' => 'Hanif Enterprise',
            'slug' => 'hanif',
            'phone' => '01711111111',
            'commission_rate' => 10.00,
            'status' => 'approved',
        ]);

        $generated = app(SeatMapGenerator::class)->generate('2x2', 10, false);
        $bus = Bus::create([
            'operator_id' => $operator->id,
            'name' => 'Scania AC',
            'registration_number' => 'DHAKA-BA-11-4455',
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
            'base_fare' => 1000,
        ]);

        Booking::create([
            'pnr' => 'SS-ONLINE1',
            'trip_id' => $trip->id,
            'operator_id' => $operator->id,
            'passenger_name' => 'Online Rider',
            'passenger_phone' => '01755555555',
            'subtotal' => 1000,
            'total_amount' => 1000,
            'status' => 'confirmed',
            'source' => 'online',
        ]);

        Booking::create([
            'pnr' => 'SS-COUNTR1',
            'trip_id' => $trip->id,
            'operator_id' => $operator->id,
            'passenger_name' => 'Counter Rider',
            'passenger_phone' => '01766666666',
            'subtotal' => 1000,
            'total_amount' => 1000,
            'status' => 'confirmed',
            'source' => 'counter',
        ]);

        $operatorAdmin = User::factory()->create([
            'role' => UserRole::OPERATOR_ADMIN,
            'operator_id' => $operator->id,
            'is_active' => true,
        ]);

        $superAdmin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($operatorAdmin)
            ->get('/operator/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.gross_sales', 2000)
                ->where('stats.online_sales', 1000)
                ->where('stats.counter_sales', 1000)
                ->where('stats.commission_amount', 100)
                ->where('stats.net_payout', 1900)
            );

        $this->actingAs($superAdmin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.gross_volume', 2000)
                ->where('stats.total_commission', 100)
                ->where('settlements.0.net_payable', 1900)
            );

        $this->actingAs($superAdmin)->get('/admin/users')->assertOk();
        $this->actingAs($superAdmin)
            ->patch("/admin/users/{$operatorAdmin->id}/toggle-active")
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $operatorAdmin->id, 'is_active' => false]);
    }
}
