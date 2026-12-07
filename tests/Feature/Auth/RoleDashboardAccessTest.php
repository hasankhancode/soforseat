<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_redirects_each_role_to_its_portal(): void
    {
        $cases = [
            [UserRole::PASSENGER, '/passenger/dashboard'],
            [UserRole::COUNTER_MASTER, '/counter/dashboard'],
            [UserRole::OPERATOR_ADMIN, '/operator/dashboard'],
            [UserRole::SUPER_ADMIN, '/admin/dashboard'],
        ];

        foreach ($cases as [$role, $expectedPath]) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($user)
                ->get('/dashboard')
                ->assertRedirect($expectedPath);
        }
    }

    public function test_passenger_cannot_access_admin_operator_or_counter_dashboards(): void
    {
        $passenger = User::factory()->create([
            'role' => UserRole::PASSENGER,
            'is_active' => true,
        ]);

        $this->actingAs($passenger)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($passenger)->get('/operator/dashboard')->assertForbidden();
        $this->actingAs($passenger)->get('/counter/dashboard')->assertForbidden();
        $this->actingAs($passenger)->get('/passenger/dashboard')->assertOk();
    }

    public function test_super_admin_can_access_admin_dashboard_only(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/operator/dashboard')->assertForbidden();
    }
}
