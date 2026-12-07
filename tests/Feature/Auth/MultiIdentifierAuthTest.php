<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiIdentifierAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_passenger_can_register_with_bd_phone_without_email_and_role_is_enforced(): void
    {
        $response = $this->post('/register', [
            'name' => 'Hasan Mahmud',
            'phone' => '+8801711223344',
            'email' => '',
            'role' => 'super_admin',
            'password' => 'StrongPass#123',
            'password_confirmation' => 'StrongPass#123',
        ]);

        $response->assertRedirect('/passenger/dashboard');
        $this->assertAuthenticated();

        $user = User::where('phone', '01711223344')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::PASSENGER, $user->role);
        $this->assertNull($user->email);
    }

    public function test_user_can_login_with_phone_or_email(): void
    {
        User::factory()->create([
            'phone' => '01811223344',
            'email' => 'rider@soforseat.test',
            'password' => 'StrongPass#123',
            'role' => UserRole::PASSENGER,
            'is_active' => true,
        ]);

        $this->post('/login', [
            'login' => '+8801811223344',
            'password' => 'StrongPass#123',
        ])->assertRedirect('/passenger/dashboard');

        $this->post('/logout');

        $this->post('/login', [
            'login' => 'rider@soforseat.test',
            'password' => 'StrongPass#123',
        ])->assertRedirect('/passenger/dashboard');
    }

    public function test_suspended_user_cannot_login(): void
    {
        User::factory()->create([
            'phone' => '01911223344',
            'password' => 'StrongPass#123',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'login' => '01911223344',
            'password' => 'StrongPass#123',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }
}
