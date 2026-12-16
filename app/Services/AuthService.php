<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Admin;
use App\Services\Support\JwtTokenService;

class AuthService
{
    private const INVALID_CREDENTIALS_MESSAGE = 'Username/email atau password salah.';

    // Hash bcrypt valid berbiaya 10 untuk menjaga waktu verifikasi tetap seragam saat akun tidak ditemukan
    private const DUMMY_BCRYPT_HASH = '$2a$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';

    public function __construct(
        private readonly JwtTokenService $jwtTokenService
    ) {}

    /**
     * @return array{id: string, username: string, email: string, fullName: string, role: string}
     */
    public function toAdminProfile(Admin $admin): array
    {
        return [
            'id' => (string) $admin->id,
            'username' => (string) $admin->username,
            'email' => (string) $admin->email,
            'fullName' => (string) $admin->full_name,
            'role' => (string) $admin->role,
        ];
    }

    /**
     * @return array{token: string, expiresIn: string, admin: array{id: string, username: string, email: string, fullName: string, role: string}}
     */
    public function login(string $identifier, string $password): array
    {
        $admin = Admin::query()
            ->whereRaw('LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?)', [$identifier, $identifier])
            ->limit(1)
            ->first();

        if (!$admin) {
            password_verify($password, self::DUMMY_BCRYPT_HASH);
            throw new ApiException(401, self::INVALID_CREDENTIALS_MESSAGE);
        }

        if (!password_verify($password, (string) $admin->password_hash)) {
            throw new ApiException(401, self::INVALID_CREDENTIALS_MESSAGE);
        }

        $expiresIn = (string) config('aba.jwt_expires_in', '8h');
        $token = $this->jwtTokenService->sign([
            'sub' => (string) $admin->id,
            'role' => (string) $admin->role,
            'username' => (string) $admin->username,
        ], $expiresIn);

        return [
            'token' => $token,
            'expiresIn' => $expiresIn,
            'admin' => $this->toAdminProfile($admin),
        ];
    }
}
