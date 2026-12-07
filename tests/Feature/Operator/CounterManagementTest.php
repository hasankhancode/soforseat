<?php

namespace Tests\Feature\Operator;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_admin_can_manage_own_counters_only(): void
    {
        $dhaka = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $operatorA = Operator::create(['name' => 'Operator A', 'slug' => 'operator-a', 'phone' => '01711111111', 'status' => 'approved']);
        $operatorB = Operator::create(['name' => 'Operator B', 'slug' => 'operator-b', 'phone' => '01722222222', 'status' => 'approved']);

        $adminA = User::factory()->create([
            'role' => UserRole::OPERATOR_ADMIN,
            'operator_id' => $operatorA->id,
            'is_active' => true,
        ]);

        $otherCounter = Counter::create([
            'operator_id' => $operatorB->id,
            'location_id' => $dhaka->id,
            'name' => 'Other Counter',
            'is_active' => true,
        ]);

        $this->actingAs($adminA)->post('/operator/counters', [
            'location_id' => $dhaka->id,
            'name' => 'Kallyanpur Counter',
            'phone' => '01911111111',
            'is_active' => true,
        ])->assertRedirect();

        $ownCounter = Counter::where('operator_id', $operatorA->id)->first();
        $this->assertNotNull($ownCounter);

        $this->actingAs($adminA)->put("/operator/counters/{$otherCounter->id}", [
            'location_id' => $dhaka->id,
            'name' => 'Hijacked',
        ])->assertForbidden();

        $this->actingAs($adminA)->delete("/operator/counters/{$otherCounter->id}")->assertForbidden();
        $this->actingAs($adminA)->delete("/operator/counters/{$ownCounter->id}")->assertRedirect();
        $this->assertDatabaseMissing('counters', ['id' => $ownCounter->id]);
    }
}
