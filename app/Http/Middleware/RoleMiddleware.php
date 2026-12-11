<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        abort_unless($request->user() && $request->user()->is_active, 403);
        $allowedRoles = explode('|', $role);
        $isAllowed = in_array($request->user()->role, $allowedRoles, true)
            || (in_array('manager', $allowedRoles, true) && $request->user()->is_manager);

        abort_unless($isAllowed, 403);

        return $next($request);
    }
}
