<?php

namespace App\Http\Middleware;

use App\Services\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PostgresRateLimitMiddleware
{
    private const CLEANUP_INTERVAL_SECONDS = 60.0;

    private static float $lastCleanupAt = 0.0;

    private const PROFILES = [
        'login' => [
            'windowSeconds' => 15 * 60,
            'maxProd' => 15,
            'maxTestEnforced' => 3,
            'message' => 'Terlalu banyak percobaan login. Silakan tunggu beberapa menit sebelum mencoba lagi.',
        ],
        'public-write' => [
            'windowSeconds' => 60 * 60,
            'maxProd' => 20,
            'maxTestEnforced' => 3,
            'message' => 'Terlalu banyak permintaan pengiriman data. Silakan tunggu beberapa saat sebelum mencoba lagi.',
        ],
        'upload' => [
            'windowSeconds' => 60 * 60,
            'maxProd' => 30,
            'maxTestEnforced' => 3,
            'message' => 'Terlalu banyak permintaan unggah berkas. Silakan tunggu beberapa saat sebelum mencoba lagi.',
        ],
        'admin-cms' => [
            'windowSeconds' => 15 * 60,
            'maxProd' => 120,
            'maxTestEnforced' => 3,
            'message' => 'Terlalu banyak permintaan perubahan konten admin. Silakan tunggu beberapa menit.',
        ],
        'payment-status' => [
            'windowSeconds' => 15 * 60,
            'maxProd' => 120,
            'maxTestEnforced' => 3,
            'message' => 'Terlalu banyak permintaan cek status pembayaran. Silakan tunggu beberapa menit.',
        ],
    ];

    public function handle(Request $request, Closure $next, string $profile = 'public-write'): Response
    {
        $config = self::PROFILES[$profile] ?? self::PROFILES['public-write'];

        $disabled = (bool) config('aba.rate_limit_disabled', false);
        $testEnforced = $disabled && $request->headers->get('x-test-enforce-rate-limit') === '1';

        if ($disabled && !$testEnforced) {
            return $next($request);
        }

        $limit = $testEnforced ? $config['maxTestEnforced'] : $config['maxProd'];
        $windowSeconds = $config['windowSeconds'];
        $bucketKey = $this->buildBucketKey($profile, (string) ($request->ip() ?: 'unknown'));

        $this->maybeCleanupExpired();

        try {
            $row = DB::selectOne(
                <<<'SQL'
                INSERT INTO rate_limit_counters (bucket_key, hits, reset_at)
                VALUES (?, 1, NOW() + make_interval(secs => ?::double precision))
                ON CONFLICT (bucket_key) DO UPDATE
                SET hits = CASE
                             WHEN rate_limit_counters.reset_at <= NOW() THEN 1
                             ELSE rate_limit_counters.hits + 1
                           END,
                    reset_at = CASE
                                 WHEN rate_limit_counters.reset_at <= NOW()
                                   THEN NOW() + make_interval(secs => ?::double precision)
                                 ELSE rate_limit_counters.reset_at
                               END
                RETURNING hits, EXTRACT(EPOCH FROM (reset_at - NOW())) AS remaining_seconds
                SQL,
                [$bucketKey, $windowSeconds, $windowSeconds]
            );
        } catch (Throwable) {
            // passOnStoreError: do not block requests if rate_limit_counters store fails
            return $next($request);
        }

        $hits = (int) ($row->hits ?? 1);
        $remaining = max(0, $limit - $hits);
        $resetSeconds = max(1, (int) ceil((float) ($row->remaining_seconds ?? $windowSeconds)));

        $rateLimitHeader = sprintf('limit=%d, remaining=%d, reset=%d', $limit, $remaining, $resetSeconds);
        $rateLimitPolicyHeader = sprintf('%d;w=%d', $limit, $windowSeconds);

        if ($hits > $limit) {
            $response = ApiResponse::error(429, $config['message']);
            $response->headers->set('RateLimit', $rateLimitHeader);
            $response->headers->set('RateLimit-Policy', $rateLimitPolicyHeader);

            return $response;
        }

        $response = $next($request);
        $response->headers->set('RateLimit', $rateLimitHeader);
        $response->headers->set('RateLimit-Policy', $rateLimitPolicyHeader);

        return $response;
    }

    private function buildBucketKey(string $prefix, string $ip): string
    {
        $rawKey = "{$prefix}:{$ip}";
        if (strlen($rawKey) <= 200) {
            return $rawKey;
        }

        $hash = hash('sha256', $rawKey);

        return substr("{$prefix}:h:{$hash}", 0, 200);
    }

    private function maybeCleanupExpired(): void
    {
        $now = microtime(true);
        if (($now - self::$lastCleanupAt) < self::CLEANUP_INTERVAL_SECONDS) {
            return;
        }

        self::$lastCleanupAt = $now;
        try {
            DB::delete('DELETE FROM rate_limit_counters WHERE reset_at < NOW()');
        } catch (Throwable) {
            // Ignore opportunistic cleanup failure
        }
    }
}
