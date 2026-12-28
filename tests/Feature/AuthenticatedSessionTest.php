<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticatedSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available(): void
    {
        $this->withoutVite();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in');
    }

    public function test_allowlisted_administrator_can_sign_in(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('admin-password'),
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'admin-password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_allowlisted_user_cannot_sign_in(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);
        $user = User::factory()->create([
            'email' => 'ordinary@example.test',
            'password' => Hash::make('user-password'),
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'user-password',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_log_out(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
