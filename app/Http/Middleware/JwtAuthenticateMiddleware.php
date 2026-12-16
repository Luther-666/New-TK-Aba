<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\Admin;
use App\Services\AuthService;
use App\Services\Support\JwtTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticateMiddleware
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    public function __construct(
        private readonly JwtTokenService $jwtTokenService,
        private readonly AuthService $authService
    ) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $token = $this->extractBearerToken($request);
        if ($token === null) {
            throw new ApiException(401, 'Autentikasi diperlukan. Silakan login terlebih dahulu.');
        }

        $payload = $this->jwtTokenService->verify($token);

        if (!isset($payload->sub) || !is_string($payload->sub) || preg_match(self::UUID_PATTERN, $payload->sub) !== 1) {
            throw new ApiException(401, 'Token autentikasi tidak valid.');
        }

        // Muat ulang profil admin dari PostgreSQL pada setiap request untuk memblokir token akun yang sudah dihapus
        $admin = Admin::find($payload->sub);
        if (!$admin) {
            throw new ApiException(401, 'Sesi tidak valid atau akun admin tidak ditemukan. Silakan login kembali.');
        }

        if ($roles === [] || !in_array((string) $admin->role, $roles, true)) {
            throw new ApiException(403, 'Anda tidak memiliki hak akses untuk tindakan ini.');
        }

        $request->attributes->set('admin', $this->authService->toAdminProfile($admin));

        return $next($request);
    }

    private function extractBearerToken(Request $request): ?string
    {
        $header = $request->headers->get('Authorization');
        if (!is_string($header)) {
            return null;
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
