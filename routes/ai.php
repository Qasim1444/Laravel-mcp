<?php

use App\Http\Middleware\EnsureMcpAdmin;
use App\Mcp\Servers\UserManagementServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::local('users', UserManagementServer::class);

Mcp::web('/mcp', UserManagementServer::class)
    ->middleware(['auth.basic', EnsureMcpAdmin::class]);
