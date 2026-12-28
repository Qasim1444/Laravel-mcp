<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateUserTool;
use App\Mcp\Tools\DeleteUserTool;
use App\Mcp\Tools\ListUsersTool;
use App\Mcp\Tools\UpdateUserTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('User Management Server')]
#[Version('1.0.0')]
#[Instructions('Manage application users. User passwords are accepted when creating or updating accounts and are never returned by any tool.')]
class UserManagementServer extends Server
{
    protected array $tools = [
        ListUsersTool::class,
        CreateUserTool::class,
        UpdateUserTool::class,
        DeleteUserTool::class,
    ];

    protected array $resources = [
    ];

    protected array $prompts = [
    ];
}
