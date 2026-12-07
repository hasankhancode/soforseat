<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_onboard_approve_and_suspend_operator(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);

        $this->actingAs($admin)->post('/admin/operators', [
            'name' => 'Green Line Paribahan',
            'trade_license' => 'TL-9090',
            'phone' => '+8801711000111',
            'email' => 'contact@greenline.test',
            'commission_rate' => 5.00,
            'status' => 'pending',
            'admin_name' => 'Kamrul Hasan',
            'admin_phone' => '01811000111',
            'admin_email' => 'kamrul@greenline.test',
            'admin_password' => 'SecretPass#123',
        ])->assertRedirect();

        $operator = Operator::where('slug', 'green-line-paribahan')->first();
        $this->assertNotNull($operator);
        $this->assertSame('01711000111', $operator->phone);

        $operatorAdmin = User::where('phone', '01811000111')->first();
        $this->assertNotNull($operatorAdmin);
        $this->assertSame(UserRole::OPERATOR_ADMIN, $operatorAdmin->role);
        $this->assertSame($operator->id, $operatorAdmin->operator_id);

        $this->actingAs($admin)->patch("/admin/operators/{$operator->id}/approve")->assertRedirect();
        $this->assertDatabaseHas('operators', ['id' => $operator->id, 'status' => 'approved']);

        $this->actingAs($admin)->patch("/admin/operators/{$operator->id}/suspend")->assertRedirect();
        $this->assertDatabaseHas('operators', ['id' => $operator->id, 'status' => 'suspended']);
    }

    public function test_non_admin_cannot_manage_operators(): void
    {
        $passenger = User::factory()->create(['role' => UserRole::PASSENGER, 'is_active' => true]);

        $this->actingAs($passenger)->get('/admin/operators')->assertForbidden();
    }
}
