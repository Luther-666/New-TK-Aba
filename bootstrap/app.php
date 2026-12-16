<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\CorsPolicyMiddleware;
use App\Http\Middleware\JsonPayloadGuardMiddleware;
use App\Http\Middleware\JwtAuthenticateMiddleware;
use App\Http\Middleware\PostgresRateLimitMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Services\Support\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->trimStrings(except: [
            'password',
            'current_password',
            'password_confirmation',
        ]);

        $middleware->remove(ConvertEmptyStringsToNull::class);

        $middleware->prepend(JsonPayloadGuardMiddleware::class);
        $middleware->prepend(CorsPolicyMiddleware::class);
        $middleware->prepend(SecurityHeadersMiddleware::class);
        $middleware->prepend(\Illuminate\Http\Middleware\TrustProxies::class);

        $middleware->alias([
            'pg.ratelimit' => PostgresRateLimitMiddleware::class,
            'jwt.admin' => JwtAuthenticateMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api') || $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (ApiException $e, Request $request) {
            return ApiResponse::error($e->statusCode, $e->getMessage(), $e->errors);
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

            return match ($sqlState) {
                '22P02' => ApiResponse::error(400, 'Format parameter atau identifier tidak valid.'),
                '23505' => ApiResponse::error(409, 'Data yang dikirim sudah terdaftar atau bentrok dengan data yang ada.'),
                '23503' => ApiResponse::error(400, 'Referensi data terkait tidak ditemukan atau tidak valid.'),
                default => null,
            };
        });

        $exceptions->render(function (NotFoundHttpException|MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api') || $request->is('api/*')) {
                return ApiResponse::error(404, 'Endpoint API tidak ditemukan.');
            }

            return null;
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api') || $request->is('api/*')) {
                return ApiResponse::error(
                    500,
                    'Terjadi kesalahan internal pada server. Silakan coba beberapa saat lagi.'
                );
            }

            return null;
        });
    })->create();

if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
