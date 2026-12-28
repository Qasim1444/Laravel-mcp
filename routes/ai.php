<?php

use App\Http\Middleware\EnsureMcpAdmin;
use App\Mcp\Servers\UserManagementServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Mcp::local('users', UserManagementServer::class);

Route::middleware('throttle:10,1')->group(function () {
    Mcp::oauthRoutes();
});

Mcp::web('/mcp', UserManagementServer::class)
    ->middleware(['auth:api', EnsureMcpAdmin::class]);
