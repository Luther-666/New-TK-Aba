<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use UsesPostgresTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateAllTables();
    }

    public function test_login_succeeds_with_valid_username_and_password_without_leaking_password_hash(): void
    {
        $admin = $this->createTestAdmin([
            'username' => 'admin_tu',
            'email' => 'tu@abapacitan.sch.id',
            'password' => 'PasswordKuat123!',
            'fullName' => 'Staf Tata Usaha',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => 'admin_tu',
            'password' => $admin['password'],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil.',
                'data' => [
                    'expiresIn' => config('aba.jwt_expires_in'),
                    'admin' => [
                        'id' => $admin['id'],
                        'username' => 'admin_tu',
                        'email' => 'tu@abapacitan.sch.id',
                        'fullName' => 'Staf Tata Usaha',
                        'role' => 'admin',
                    ],
                ],
            ]);

        $token = $response->json('data.token');
        $this->assertIsString($token);
        $this->assertCount(3, explode('.', $token));

        $adminPayload = $response->json('data.admin');
        $this->assertArrayNotHasKey('password_hash', $adminPayload);
        $this->assertArrayNotHasKey('passwordHash', $adminPayload);

        $serialized = (string) $response->getContent();
        $this->assertStringNotContainsString('password_hash', $serialized);
        $this->assertStringNotContainsString('passwordHash', $serialized);
        $this->assertStringNotContainsString('$2a$', $serialized);
        $this->assertStringNotContainsString('$2b$', $serialized);

        $secret = (string) config('aba.jwt_secret');
        $decoded = JWT::decode($token, new Key($secret, 'HS256'));
        $this->assertSame($admin['id'], $decoded->sub);
        $this->assertSame('admin', $decoded->role);
        $this->assertSame('admin_tu', $decoded->username);
    }

    public function test_login_accepts_case_insensitive_email_with_surrounding_spaces(): void
    {
        $admin = $this->createTestAdmin([
            'username' => 'kepsek',
            'email' => 'kepsek@abapacitan.sch.id',
            'password' => 'PasswordKepsek123!',
            'fullName' => 'Kepala Sekolah',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => '  KEPSEK@ABAPACITAN.SCH.ID  ',
            'password' => $admin['password'],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'admin' => [
                        'id' => $admin['id'],
                        'email' => 'kepsek@abapacitan.sch.id',
                        'role' => 'admin',
                    ],
                ],
            ]);
    }

    public function test_login_supports_node_2a_bcrypt_hash_and_untrimmed_password_with_spaces(): void
    {
        $rawPassword = '  PassWithSpaces 123!  ';
        $phpHash = password_hash($rawPassword, PASSWORD_BCRYPT, ['cost' => 10]);
        $node2aHash = '$2a$' . substr($phpHash, 4);

        $admin = $this->createTestAdmin([
            'username' => 'node_admin',
            'email' => 'node@abapacitan.sch.id',
            'password' => $rawPassword,
            'password_hash' => $node2aHash,
        ]);

        $okResponse = $this->postJson('/api/auth/login', [
            'identifier' => 'node_admin',
            'password' => $rawPassword,
        ]);

        $okResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'admin' => [
                        'id' => $admin['id'],
                        'username' => 'node_admin',
                    ],
                ],
            ]);

        // Trimmed version must NOT match because password is not trimmed
        $trimmedResponse = $this->postJson('/api/auth/login', [
            'identifier' => 'node_admin',
            'password' => trim($rawPassword),
        ]);

        $trimmedResponse->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Username/email atau password salah.',
            ]);
    }

    public function test_login_returns_401_with_identical_message_on_wrong_password_or_unknown_user(): void
    {
        $this->createTestAdmin([
            'username' => 'admin_uji',
            'email' => 'uji@abapacitan.sch.id',
            'password' => 'BenarPassword123!',
        ]);

        $wrongPass = $this->postJson('/api/auth/login', [
            'identifier' => 'admin_uji',
            'password' => 'SalahPassword123!',
        ]);

        $unknownUser = $this->postJson('/api/auth/login', [
            'identifier' => 'tidak_terdaftar@abapacitan.sch.id',
            'password' => 'SalahPassword123!',
        ]);

        $wrongPass->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Username/email atau password salah.',
            ]);

        $unknownUser->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => $wrongPass->json('message'),
            ]);
    }

    public function test_login_returns_400_with_field_errors_when_body_is_empty_or_invalid(): void
    {
        $emptyRes = $this->postJson('/api/auth/login', []);
        $emptyRes->assertStatus(400)
            ->assertJson(['success' => false]);

        $emptyErrors = $emptyRes->json('errors');
        $this->assertIsArray($emptyErrors);
        $this->assertGreaterThanOrEqual(2, count($emptyErrors));
        $emptyFields = array_column($emptyErrors, 'field');
        $this->assertContains('identifier', $emptyFields);
        $this->assertContains('password', $emptyFields);

        $shortRes = $this->postJson('/api/auth/login', [
            'identifier' => 'ab',
            'password' => '',
        ]);
        $shortRes->assertStatus(400)
            ->assertJson(['success' => false]);

        $shortErrors = $shortRes->json('errors');
        $this->assertIsArray($shortErrors);
        $shortFields = array_column($shortErrors, 'field');
        $this->assertContains('identifier', $shortFields);
        $this->assertContains('password', $shortFields);
    }

    public function test_me_returns_200_with_admin_profile_for_valid_bearer_token(): void
    {
        $admin = $this->createTestAdmin([
            'username' => 'admin_profil',
            'email' => 'profil@abapacitan.sch.id',
            'fullName' => 'Admin Profil',
        ]);
        $token = $this->signTestToken($admin);

        $response = $this->getJson('/api/auth/me', [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200)
            ->assertExactJson([
                'success' => true,
                'message' => 'Profil admin berhasil dimuat.',
                'data' => [
                    'admin' => [
                        'id' => $admin['id'],
                        'username' => 'admin_profil',
                        'email' => 'profil@abapacitan.sch.id',
                        'fullName' => 'Admin Profil',
                        'role' => 'admin',
                    ],
                ],
            ]);
    }

    public function test_me_returns_401_when_jwt_is_missing_malformed_tampered_alg_none_invalid_sub_or_expired(): void
    {
        $admin = $this->createTestAdmin();
        $secret = (string) config('aba.jwt_secret');
        $validToken = $this->signTestToken($admin);
        $parts = explode('.', $validToken);

        $lastChar = substr($parts[2], -1);
        $tamperedSig = substr($parts[2], 0, -1) . ($lastChar === 'A' ? 'B' : 'A');
        $tamperedToken = "{$parts[0]}.{$parts[1]}.{$tamperedSig}";

        $now = time();
        $expiredToken = JWT::encode([
            'sub' => $admin['id'],
            'role' => 'admin',
            'username' => $admin['username'],
            'iat' => $now - 100,
            'exp' => $now - 10,
        ], $secret, 'HS256');

        $algNoneHeader = rtrim(strtr(base64_encode('{"alg":"none","typ":"JWT"}'), '+/', '-_'), '=');
        $algNoneToken = "{$algNoneHeader}.{$parts[1]}.";

        $invalidSubToken = JWT::encode([
            'sub' => 'not-a-uuid',
            'role' => 'admin',
            'username' => $admin['username'],
            'iat' => $now,
            'exp' => $now + 3600,
        ], $secret, 'HS256');

        $this->getJson('/api/auth/me')
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->getJson('/api/auth/me', ['Authorization' => 'Basic dGVzdDp0ZXN0'])
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer token-rusak'])
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->getJson('/api/auth/me', ['Authorization' => "Bearer {$tamperedToken}"])
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->getJson('/api/auth/me', ['Authorization' => "Bearer {$algNoneToken}"])
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->getJson('/api/auth/me', ['Authorization' => "Bearer {$invalidSubToken}"])
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->getJson('/api/auth/me', ['Authorization' => "Bearer {$expiredToken}"])
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Sesi Anda telah berakhir. Silakan login kembali.',
            ]);
    }

    public function test_me_rejects_valid_signed_jwt_with_401_after_admin_row_is_deleted(): void
    {
        $admin = $this->createTestAdmin([
            'username' => 'admin_akan_dihapus',
            'email' => 'hapus@abapacitan.sch.id',
        ]);
        $token = $this->signTestToken($admin);

        $this->getJson('/api/auth/me', ['Authorization' => "Bearer {$token}"])
            ->assertStatus(200);

        DB::table('admins')->where('id', $admin['id'])->delete();

        $this->getJson('/api/auth/me', ['Authorization' => "Bearer {$token}"])
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Sesi tidak valid atau akun admin tidak ditemukan. Silakan login kembali.',
            ]);
    }

    public function test_ignores_client_spoofed_role_and_fails_closed_on_mismatched_or_empty_roles(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $this->getJson('/api/auth/me', [
            'x-role' => 'admin',
        ])->assertStatus(401)
            ->assertJson(['success' => false]);

        Route::middleware('jwt.admin:superadmin')->post('/api/_test/superadmin-only', function () {
            return response()->json(['success' => true]);
        });

        Route::middleware('jwt.admin')->get('/api/_test/empty-roles', function () {
            return response()->json(['success' => true]);
        });

        $this->postJson('/api/_test/superadmin-only', ['role' => 'superadmin'], [
            'Authorization' => "Bearer {$token}",
            'x-role' => 'superadmin',
        ])->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
            ]);

        $this->getJson('/api/_test/empty-roles', [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
            ]);
    }

    public function test_login_rate_limiter_enforces_429_on_4th_consecutive_request(): void
    {
        $admin = $this->createTestAdmin();

        for ($i = 0; $i < 3; $i++) {
            $attempt = $this->postJson('/api/auth/login', [
                'identifier' => $admin['username'],
                'password' => 'PasswordSalah123!',
            ], [
                'X-Forwarded-For' => '198.51.100.88',
                'x-test-enforce-rate-limit' => '1',
            ]);

            $attempt->assertStatus(401);
        }

        $blocked = $this->postJson('/api/auth/login', [
            'identifier' => $admin['username'],
            'password' => $admin['password'],
        ], [
            'X-Forwarded-For' => '198.51.100.88',
            'x-test-enforce-rate-limit' => '1',
        ]);

        $blocked->assertStatus(429)
            ->assertJsonStructure(['success', 'message'])
            ->assertJson(['success' => false]);
    }
}
