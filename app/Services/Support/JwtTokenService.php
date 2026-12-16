<?php

namespace App\Services\Support;

use App\Exceptions\ApiException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

class JwtTokenService
{
    public function parseDurationSeconds(string|int $spec): int
    {
        if (is_int($spec)) {
            return $spec;
        }

        $trimmed = trim($spec);
        if (is_numeric($trimmed)) {
            return (int) $trimmed;
        }

        if (preg_match('/^(-?\d+)\s*([smhd])$/i', $trimmed, $matches)) {
            $value = (int) $matches[1];

            return match (strtolower($matches[2])) {
                's' => $value,
                'm' => $value * 60,
                'h' => $value * 3600,
                'd' => $value * 86400,
            };
        }

        return 28800;
    }

    /**
     * @param array<string, mixed> $claims
     */
    public function sign(array $claims, ?string $expiresIn = null): string
    {
        $secret = (string) config('aba.jwt_secret');
        $ttlSpec = $expiresIn ?? (string) config('aba.jwt_expires_in', '8h');
        $ttlSeconds = $this->parseDurationSeconds($ttlSpec);
        $now = time();

        $payload = array_merge($claims, [
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ]);

        return JWT::encode($payload, $secret, 'HS256');
    }

    public function verify(string $token): object
    {
        $secret = (string) config('aba.jwt_secret');

        try {
            return JWT::decode($token, new Key($secret, 'HS256'));
        } catch (ExpiredException) {
            throw new ApiException(401, 'Sesi Anda telah berakhir. Silakan login kembali.');
        } catch (Throwable) {
            throw new ApiException(401, 'Token autentikasi tidak valid.');
        }
    }
}
