<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureApiToken
{
    /**
     * Validate the API token provided in the request and authenticate its user.
     *
     * Accepted sources: Authorization: Bearer <token>, X-API-Token header,
     * api_token body field or api_token query parameter.
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $plainTextToken = $this->extractToken($request);

            if ($plainTextToken === null) {
                return $this->unauthorized('Token de acceso requerido.');
            }

            $apiToken = ApiToken::findValid($plainTextToken);

            if ($apiToken === null) {
                return $this->unauthorized('Token inválido o expirado.');
            }

            $apiToken->forceFill(['last_used_at' => now()])->save();

            $request->attributes->set('api_token', $apiToken);
            $request->setUserResolver(fn () => $apiToken->user);

            return $next($request);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible validar el token de acceso.',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Extract the plain-text token from any of the supported locations.
     */
    private function extractToken(Request $request): ?string
    {
        $token = $request->bearerToken()
            ?? $request->header('X-API-Token')
            ?? $request->input('api_token');

        if (! is_string($token) || trim($token) === '') {
            return null;
        }

        return trim($token);
    }

    /**
     * Build a unified 401 response.
     */
    private function unauthorized(string $message): Response
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], 401);
    }
}
