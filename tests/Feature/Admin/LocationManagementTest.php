<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_update_and_delete_location(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);

        $this->actingAs($admin)->get('/admin/locations')->assertOk();

        $this->actingAs($admin)->post('/admin/locations', [
            'name' => "Cox's Bazar",
            'division' => 'Chattogram',
            'is_active' => true,
        ])->assertRedirect();

        $location = Location::where('slug', 'coxs-bazar')->first();
        $this->assertNotNull($location);

        $this->actingAs($admin)->put("/admin/locations/{$location->id}", [
            'name' => 'Coxs Bazar Hub',
            'division' => 'Chattogram',
            'is_active' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'Coxs Bazar Hub',
            'is_active' => false,
        ]);

        $this->actingAs($admin)->delete("/admin/locations/{$location->id}")->assertRedirect();
        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
    }

    public function test_non_admin_cannot_manage_locations(): void
    {
        $passenger = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);

        $this->actingAs($passenger)->get('/admin/locations')->assertForbidden();
        $this->actingAs($passenger)->post('/admin/locations', [
            'name' => 'Dhaka',
            'division' => 'Dhaka',
        ])->assertForbidden();
    }

    public function test_location_linked_to_counter_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);
        $location = Location::create(['name' => 'Dhaka', 'slug' => 'dhaka', 'division' => 'Dhaka', 'is_active' => true]);
        $operator = Operator::create(['name' => 'Hanif Enterprise', 'slug' => 'hanif-enterprise', 'phone' => '01700000000', 'status' => 'approved']);
        Counter::create(['operator_id' => $operator->id, 'location_id' => $location->id, 'name' => 'Gabtoli Counter', 'is_active' => true]);

        $this->actingAs($admin)
            ->delete("/admin/locations/{$location->id}")
            ->assertSessionHasErrors('location');

        $this->assertDatabaseHas('locations', ['id' => $location->id]);
    }
}
