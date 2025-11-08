<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class ApiAuthenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when not authenticated.
     */
    protected function redirectTo($request): ?string
    {
        // For API requests, return null so it won’t try to redirect
        if ($request->expectsJson()) {
            return null;
        }

        return null; // no redirect at all
    }
}
