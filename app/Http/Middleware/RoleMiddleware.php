<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $role, $permission = null): Response
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        // Check role
        if (!$user->hasRole($role)) {
            return response()->json(['error' => 'Access denied. Insufficient role.'], 403);
        }

        // Check permission if provided
        if ($permission && !$user->hasPermission($permission)) {
            return response()->json(['error' => 'Access denied. Insufficient permissions.'], 403);
        }

        return $next($request);
    }
}