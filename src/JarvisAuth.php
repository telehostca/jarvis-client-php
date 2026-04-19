<?php

namespace TeleHost\Jarvis;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Middleware that validates the Jarvis bearer token against the configured value.
 */
class JarvisAuth
{
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $expected = config('jarvis.token');

        if (!$expected) {
            return response()->json([
                'error' => 'jarvis_not_configured',
                'message' => 'JARVIS_TOKEN not set. Define it in your .env or config/jarvis.php',
            ], 503);
        }

        $authHeader = $request->header('Authorization', '');
        $token = str_starts_with($authHeader, 'Bearer ')
            ? substr($authHeader, 7)
            : $request->header('X-Jarvis-Token', '');

        if (!$token || !hash_equals($expected, $token)) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        return $next($request);
    }
}
