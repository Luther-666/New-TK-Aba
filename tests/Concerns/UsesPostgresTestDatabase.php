<?php

namespace Tests\Concerns;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait UsesPostgresTestDatabase
{
    protected static bool $postgresMigrated = false;

    protected function ensureMigrated(): void
    {
        if (!static::$postgresMigrated) {
            Artisan::call('migrate');
            static::$postgresMigrated = true;
        }
    }

    protected function truncateAllTables(): void
    {
        $this->ensureMigrated();

        $tables = [
            'ppdb_disease_histories',
            'ppdb_family_health',
            'ppdb_parents',
            'ppdb_payment_submissions',
            'ppdb_documents',
            'ppdb_registrations',
            'news_articles',
            'contact_messages',
            'rate_limit_counters',
            'hero_slides',
            'school_facilities',
            'gallery_items',
            'school_achievements',
            'site_settings',
            'media_assets',
            'admins',
        ];

        DB::statement('TRUNCATE TABLE ' . implode(', ', $tables) . ' RESTART IDENTITY CASCADE');
        DB::statement("SELECT setval('ppdb_reg_seq', 1, false)");
        DB::statement("SELECT setval('ppdb_pay_seq', 1, false)");
    }

    protected function createTestAdmin(array $overrides = []): array
    {
        $this->ensureMigrated();

        $id = $overrides['id'] ?? (string) Str::uuid();
        $username = $overrides['username'] ?? ('admin_' . substr(str_replace('-', '', $id), 0, 8));
        $email = $overrides['email'] ?? ($username . '@example.com');
        $fullName = $overrides['full_name'] ?? ($overrides['fullName'] ?? 'Admin Test');
        $role = $overrides['role'] ?? 'admin';
        $password = $overrides['password'] ?? 'Rahasia123!';
        $passwordHash = $overrides['password_hash'] ?? password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        DB::table('admins')->insert([
            'id' => $id,
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
            'full_name' => $fullName,
            'role' => $role,
        ]);

        return [
            'id' => $id,
            'username' => $username,
            'email' => $email,
            'fullName' => $fullName,
            'role' => $role,
            'password' => $password,
        ];
    }

    protected function signTestToken(array $admin, ?string $expiresIn = null): string
    {
        $secret = (string) config('aba.jwt_secret');
        if ($secret === '') {
            $secret = 'test_jwt_secret_minimum_32_characters_long';
        }

        $ttlSpec = $expiresIn ?? (string) config('aba.jwt_expires_in', '8h');
        $ttlSeconds = $this->parseTestDurationSeconds($ttlSpec);
        $now = time();

        $payload = [
            'sub' => $admin['id'],
            'role' => $admin['role'] ?? 'admin',
            'username' => $admin['username'],
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }

    private function parseTestDurationSeconds(string $spec): int
    {
        $trimmed = trim($spec);
        if (is_numeric($trimmed)) {
            return max(1, (int) $trimmed);
        }
        if (preg_match('/^(\d+)\s*([smhd])$/i', $trimmed, $m)) {
            $value = (int) $m[1];
            return match (strtolower($m[2])) {
                's' => $value,
                'm' => $value * 60,
                'h' => $value * 3600,
                'd' => $value * 86400,
            };
        }

        return 28800;
    }
}
