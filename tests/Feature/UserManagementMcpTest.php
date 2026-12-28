<?php

namespace Tests\Feature;

use App\Mcp\Servers\UserManagementServer;
use App\Mcp\Tools\CreateUserTool;
use App\Mcp\Tools\DeleteUserTool;
use App\Mcp\Tools\ListUsersTool;
use App\Mcp\Tools\UpdateUserTool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementMcpTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_server_registers_all_user_management_tools(): void
    {
        UserManagementServer::tools()->assertRegistered([
            ListUsersTool::class,
            CreateUserTool::class,
            UpdateUserTool::class,
            DeleteUserTool::class,
        ]);
    }

    public function test_user_can_be_created_listed_updated_and_deleted_through_mcp_tools(): void
    {
        $created = UserManagementServer::tool(CreateUserTool::class, [
            'name' => 'First User',
            'email' => 'first@example.test',
            'password' => 'initial-password',
        ]);

        $created
            ->assertOk()
            ->assertStructuredContentPaths([
                'user.name' => 'First User',
                'user.email' => 'first@example.test',
            ])
            ->assertStructuredContentMissingPath('user.password');

        $user = User::query()->where('email', 'first@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('initial-password', $user->password));
        $this->assertModelExists($user);

        $listed = UserManagementServer::tool(ListUsersTool::class, [
            'page' => 1,
            'per_page' => 1,
        ]);

        $listed
            ->assertOk()
            ->assertStructuredContentPaths([
                'users.0.id' => $user->id,
                'users.0.name' => 'First User',
                'users.0.email' => 'first@example.test',
                'pagination.total' => 1,
            ])
            ->assertStructuredContentMissingPath('users.0.password');

        $updated = UserManagementServer::tool(UpdateUserTool::class, [
            'id' => $user->id,
            'name' => 'Updated User',
            'email' => 'updated@example.test',
            'password' => 'replacement-password',
        ]);

        $updated
            ->assertOk()
            ->assertStructuredContentPaths([
                'user.name' => 'Updated User',
                'user.email' => 'updated@example.test',
            ])
            ->assertStructuredContentMissingPath('user.password');

        $user->refresh();
        $this->assertSame('Updated User', $user->name);
        $this->assertSame('updated@example.test', $user->email);
        $this->assertTrue(Hash::check('replacement-password', $user->password));

        $deleted = UserManagementServer::tool(DeleteUserTool::class, [
            'id' => $user->id,
        ]);

        $deleted
            ->assertOk()
            ->assertStructuredContentPaths([
                'id' => $user->id,
                'deleted' => true,
            ]);

        $this->assertModelMissing($user);
    }

    public function test_user_listing_returns_multiple_pages_without_exposing_passwords(): void
    {
        $firstUser = User::factory()->create(['email' => 'first@example.test']);
        $secondUser = User::factory()->create(['email' => 'second@example.test']);

        $response = UserManagementServer::tool(ListUsersTool::class, [
            'page' => 2,
            'per_page' => 1,
        ]);

        $response
            ->assertOk()
            ->assertStructuredContentPaths([
                'users.0.id' => $secondUser->id,
                'pagination.current_page' => 2,
                'pagination.total' => 2,
                'pagination.last_page' => 2,
            ])
            ->assertStructuredContentMissingPath('users.0.password');

        $this->assertModelExists($firstUser);
    }

    public function test_create_user_rejects_duplicate_email_without_creating_a_record(): void
    {
        User::factory()->create(['email' => 'duplicate@example.test']);

        $response = UserManagementServer::tool(CreateUserTool::class, [
            'name' => 'Duplicate User',
            'email' => 'duplicate@example.test',
            'password' => 'valid-password',
        ]);

        $response->assertHasErrors(['email']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_remote_mcp_endpoint_returns_401_without_basic_auth(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);

        $this->post('/mcp', [])
            ->assertUnauthorized();
    }

    public function test_remote_mcp_endpoint_returns_403_for_a_non_allowlisted_user(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);
        $user = User::factory()->create([
            'email' => 'ordinary@example.test',
            'password' => Hash::make('password'),
        ]);

        $this->withBasicAuth($user->email, 'password')
            ->post('/mcp', [])
            ->assertForbidden();
    }

    public function test_remote_mcp_endpoint_accepts_an_allowlisted_basic_auth_user(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('admin-password'),
        ]);

        $this->withBasicAuth($admin->email, 'admin-password')
            ->postJson('/mcp', [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'initialize',
                'params' => [
                    'protocolVersion' => '2025-11-25',
                    'capabilities' => [],
                    'clientInfo' => [
                        'name' => 'test-client',
                        'version' => '1.0.0',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'User Management Server');
    }
}
