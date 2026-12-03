<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response
    {
        $user = $request->user();

        if (!$user) {
            if (!$request->is('api/*') && !$request->expectsJson()) {
                abort(401);
            }
            return response()->json([
                'message' => 'Unauthenticated'
            ], 401);
        }

        if (!in_array($user->role, $roles, true)) {
            if (!$request->is('api/*') && !$request->expectsJson()) {
                abort(403);
            }
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        return $next($request);
    }
}