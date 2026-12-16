<?php

namespace App\Http\Middleware;

use App\Services\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CorsPolicyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = trim((string) $request->headers->get('Origin', ''));

        if ($origin === '') {
            return $next($request);
        }

        $host = trim((string) $request->headers->get('Host', ''));
        if ($host === '') {
            $host = $request->getHttpHost();
        }
        $selfOrigin = $host !== '' ? ($request->getScheme() . '://' . $host) : '';
        $allowedOrigins = config('aba.cors_origins', []);

        $isAllowed = ($selfOrigin !== '' && $origin === $selfOrigin)
            || in_array($origin, is_array($allowedOrigins) ? $allowedOrigins : [], true);

        if (!$isAllowed) {
            return ApiResponse::error(403, 'Origin tidak diizinkan oleh kebijakan CORS.');
        }

        if ($request->isMethod('OPTIONS')) {
            $response = response('', 204);
        } else {
            $response = $next($request);
        }

        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Credentials', 'true');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->headers->set(
            'Access-Control-Allow-Headers',
            'Content-Type, Authorization, X-Requested-With, x-test-enforce-rate-limit'
        );
        $response->headers->set('Vary', 'Origin');

        return $response;
    }
}
