<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_an_allowlisted_administrator_with_the_configured_password(): void
    {
        config([
            'mcp.admin_emails' => ['admin@example.test'],
            'mcp.admin_seed_password' => 'secure-seed-password',
        ]);

        $this->seed(AdminUserSeeder::class);

        $user = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame('MCP Administrator', $user->name);
        $this->assertTrue(Hash::check('secure-seed-password', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_seeder_requires_a_configured_allowlisted_email(): void
    {
        config([
            'mcp.admin_emails' => [],
            'mcp.admin_seed_password' => 'secure-seed-password',
        ]);

        $this->expectException(RuntimeException::class);

        $this->seed(AdminUserSeeder::class);
    }

    public function test_seeder_requires_a_configured_password(): void
    {
        config([
            'mcp.admin_emails' => ['admin@example.test'],
            'mcp.admin_seed_password' => null,
        ]);

        $this->expectException(RuntimeException::class);

        $this->seed(AdminUserSeeder::class);
    }
}
