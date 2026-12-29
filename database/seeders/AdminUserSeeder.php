<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('mcp.admin_emails.0');
        $password = config('mcp.admin_seed_password');

        if (! is_string($email) || $email === '') {
            throw new RuntimeException('Configure an administrator email in MCP_ADMIN_EMAILS before seeding.');
        }

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Configure MCP_ADMIN_PASSWORD before seeding the administrator.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'MCP Administrator',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );

        $this->command?->info("Seeded MCP administrator: {$email}");
    }
}
