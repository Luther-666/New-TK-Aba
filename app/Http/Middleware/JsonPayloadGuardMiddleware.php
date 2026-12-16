<?php

namespace App\Http\Middleware;

use App\Services\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JsonPayloadGuardMiddleware
{
    private const MAX_BODY_BYTES = 524288; // 512 KB

    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->is('api') && !$request->is('api/*')) {
            return $next($request);
        }

        $contentType = strtolower((string) $request->headers->get('Content-Type', ''));
        $isMultipart = str_contains($contentType, 'multipart/form-data');

        if (!$isMultipart) {
            $rawContent = $request->getContent();
            $contentLength = (int) $request->headers->get('Content-Length', 0);

            if (strlen($rawContent) > self::MAX_BODY_BYTES || $contentLength > self::MAX_BODY_BYTES) {
                return ApiResponse::error(413, 'Ukuran payload melebihi batas maksimal yang diizinkan.');
            }

            if (str_contains($contentType, 'application/json') && $rawContent !== '') {
                json_decode($rawContent, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return ApiResponse::error(400, 'Format JSON pada request tidak valid.');
                }
            }
        }

        return $next($request);
    }
}
