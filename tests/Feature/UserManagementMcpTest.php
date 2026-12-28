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
use Laravel\Passport\Passport;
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

        $this->postJson('/mcp', [])
            ->assertUnauthorized();
    }

    public function test_remote_mcp_endpoint_returns_403_for_an_authenticated_non_allowlisted_user(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);
        $user = User::factory()->create([
            'email' => 'ordinary@example.test',
        ]);

        Passport::actingAs($user, ['mcp:use']);

        $this->postJson('/mcp', [])
            ->assertForbidden();
    }

    public function test_remote_mcp_endpoint_accepts_an_allowlisted_oauth_user(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);
        $admin = User::factory()->create(['email' => 'admin@example.test']);

        Passport::actingAs($admin, ['mcp:use']);

        $this->postJson('/mcp', [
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

    public function test_oauth_discovery_advertises_the_authorization_and_registration_endpoints(): void
    {
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJsonPath('authorization_endpoint', 'http://localhost:8000/oauth/authorize')
            ->assertJsonPath('token_endpoint', 'http://localhost:8000/oauth/token')
            ->assertJsonPath('registration_endpoint', 'http://localhost:8000/oauth/register')
            ->assertJsonPath('code_challenge_methods_supported.0', 'S256')
            ->assertJsonPath('scopes_supported.0', 'mcp:use');
    }

    public function test_oauth_registration_allows_chatgpt_callback_and_creates_a_public_client(): void
    {
        $response = $this->postJson('/oauth/register', [
            'client_name' => 'ChatGPT',
            'redirect_uris' => [
                'https://chatgpt.com/connector_platform_oauth_redirect',
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('scope', 'mcp:use')
            ->assertJsonPath('token_endpoint_auth_method', 'none');

        $this->assertDatabaseHas('oauth_clients', [
            'id' => $response->json('client_id'),
        ]);
    }

    public function test_oauth_registration_rejects_unapproved_callback_domains(): void
    {
        $this->postJson('/oauth/register', [
            'client_name' => 'Unexpected Client',
            'redirect_uris' => ['https://attacker.example/callback'],
        ])
            ->assertBadRequest()
            ->assertJsonPath('error', 'invalid_redirect_uri');

        $this->assertDatabaseCount('oauth_clients', 0);
    }

    public function test_allowlisted_administrator_sees_the_oauth_consent_screen(): void
    {
        config(['mcp.admin_emails' => ['admin@example.test']]);
        $admin = User::factory()->create(['email' => 'admin@example.test']);
        $redirectUri = 'https://chatgpt.com/connector_platform_oauth_redirect';
        $clientId = $this->postJson('/oauth/register', [
            'client_name' => 'ChatGPT',
            'redirect_uris' => [$redirectUri],
        ])->json('client_id');

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => 'oauth-state',
            'code_challenge' => 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
            'code_challenge_method' => 'S256',
        ]);

        $this->withoutVite()
            ->actingAs($admin)
            ->get('/oauth/authorize?'.$query)
            ->assertOk()
            ->assertSee('Authorize ChatGPT')
            ->assertSee($admin->email);
    }
}
