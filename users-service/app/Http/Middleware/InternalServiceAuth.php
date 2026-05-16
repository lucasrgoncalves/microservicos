<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware for inter-service authentication using a shared token.
 * Validates the Authorization header: "Bearer <INTERNAL_SERVICE_TOKEN>"
 */
class InternalServiceAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $expected = config('app.internal_service_token');

        if (!$token || $token !== $expected) {
            return response()->json([
                'message' => 'Acesso não autorizado. Token inválido.',
            ], 401);
        }

        return $next($request);
    }
}
