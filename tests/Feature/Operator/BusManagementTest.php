<?php

namespace Tests\Feature\Operator;

use App\Enums\UserRole;
use App\Models\Bus;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_admin_can_create_bus_with_generated_seat_map_and_tenant_isolation(): void
    {
        $operatorA = Operator::create(['name' => 'Operator A', 'slug' => 'operator-a', 'phone' => '01711111111', 'status' => 'approved']);
        $operatorB = Operator::create(['name' => 'Operator B', 'slug' => 'operator-b', 'phone' => '01722222222', 'status' => 'approved']);

        $adminA = User::factory()->create([
            'role' => UserRole::OPERATOR_ADMIN,
            'operator_id' => $operatorA->id,
            'is_active' => true,
        ]);

        $this->actingAs($adminA)->post('/operator/buses', [
            'name' => 'Scania K410',
            'registration_number' => 'dhaka-metro-ba-11-2233',
            'bus_type' => 'ac',
            'seat_layout_type' => '2x2',
            'rows' => 10,
            'last_row_five' => true,
            'is_active' => true,
        ])->assertRedirect();

        $bus = Bus::where('registration_number', 'DHAKA-METRO-BA-11-2233')->first();
        $this->assertNotNull($bus);
        $this->assertSame(41, $bus->total_seats);
        $this->assertCount(10, $bus->seat_map['rows']);

        $otherBus = Bus::create([
            'operator_id' => $operatorB->id,
            'name' => 'Other Bus',
            'registration_number' => 'DHAKA-METRO-BA-99-9999',
            'bus_type' => 'non_ac',
            'seat_layout_type' => '2x2',
            'total_seats' => 40,
            'seat_map' => ['rows' => []],
            'is_active' => true,
        ]);

        $this->actingAs($adminA)->delete("/operator/buses/{$otherBus->id}")->assertForbidden();
        $this->actingAs($adminA)->delete("/operator/buses/{$bus->id}")->assertRedirect();
        $this->assertDatabaseMissing('buses', ['id' => $bus->id]);
    }
}
