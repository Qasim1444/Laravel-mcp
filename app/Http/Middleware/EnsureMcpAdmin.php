<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMcpAdmin
{
    /**
     * Handle an incoming MCP request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $adminEmails = config('mcp.admin_emails', []);

        abort_unless(
            $user instanceof User && in_array(strtolower($user->email), $adminEmails, true),
            Response::HTTP_FORBIDDEN,
        );

        return $next($request);
    }
}
