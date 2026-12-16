<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class HealthAndSecurityTest extends TestCase
{
    use UsesPostgresTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureMigrated();
    }

    public function test_health_endpoint_returns_200_with_ok_status_connected_database_and_iso_timestamp(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'ok',
                    'database' => 'connected',
                ],
            ]);

        $json = $response->json();
        $this->assertIsString($json['message'] ?? null);
        $this->assertArrayNotHasKey('meta', $json);
        $this->assertIsString($json['data']['timestamp'] ?? null);
        $this->assertNotFalse(strtotime($json['data']['timestamp']));
    }

    public function test_security_headers_including_csp_are_set_and_x_powered_by_is_absent(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $this->assertNull($response->headers->get('X-Powered-By'));

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("connect-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unpkg.com', $csp);
    }

    public function test_cors_allows_no_origin_configured_origin_same_origin_and_blocks_foreign_origin(): void
    {
        config()->set('aba.cors_origins', ['http://localhost:3000']);

        $noOrigin = $this->getJson('/api/health');
        $noOrigin->assertStatus(200);

        $allowed = $this->withHeaders(['Origin' => 'http://localhost:3000'])
            ->getJson('/api/health');
        $allowed->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');

        $preflight = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/health');
        $preflight->assertStatus(204)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        $blocked = $this->withHeaders(['Origin' => 'https://evil.example'])
            ->getJson('/api/health');
        $blocked->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Origin tidak diizinkan oleh kebijakan CORS.',
            ]);
        $this->assertNull($blocked->headers->get('Access-Control-Allow-Origin'));

        // Same-origin mutating request allowed even when cors_origins is empty (including X-Forwarded-Proto)
        config()->set('aba.cors_origins', []);
        $sameOrigin = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'Origin' => 'https://aba-pacitan-git-feat.vercel.app',
        ])->getJson('http://aba-pacitan-git-feat.vercel.app/api/health');
        $sameOrigin->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', 'https://aba-pacitan-git-feat.vercel.app');
    }

    public function test_malformed_json_oversized_payload_unknown_api_route_and_sanitized_500(): void
    {
        $malformed = $this->call(
            'POST',
            '/api/health',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{bad-json'
        );
        $malformed->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Format JSON pada request tidak valid.',
            ]);

        $oversizedBody = json_encode(['pad' => str_repeat('a', 530000)]);
        $oversized = $this->call(
            'POST',
            '/api/health',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $oversizedBody
        );
        $oversized->assertStatus(413)
            ->assertJson([
                'success' => false,
                'message' => 'Ukuran payload melebihi batas maksimal yang diizinkan.',
            ]);

        $notFound = $this->getJson('/api/does-not-exist');
        $notFound->assertStatus(404)
            ->assertExactJson([
                'success' => false,
                'message' => 'Endpoint API tidak ditemukan.',
            ]);

        Route::get('/api/test-internal-error', function () {
            throw new \RuntimeException('relation "secret_table" failed');
        });

        $error500 = $this->getJson('/api/test-internal-error');
        $error500->assertStatus(500)
            ->assertExactJson([
                'success' => false,
                'message' => 'Terjadi kesalahan internal pada server. Silakan coba beberapa saat lagi.',
            ]);
        $serialized = json_encode($error500->json());
        $this->assertStringNotContainsString('secret_table', $serialized);
        $this->assertStringNotContainsString('relation', $serialized);
    }

    public function test_postgresql_query_exception_sqlstates_are_mapped_to_exact_http_statuses(): void
    {
        $makeQueryException = static function (string $sqlState): QueryException {
            $pdoEx = new \PDOException("SQLSTATE[{$sqlState}]: simulated error");
            $pdoEx->errorInfo = [$sqlState, 0, 'simulated error'];
            return new QueryException('pgsql', 'SELECT 1', [], $pdoEx);
        };

        Route::get('/api/test-pg-22p02', fn () => throw $makeQueryException('22P02'));
        Route::get('/api/test-pg-23505', fn () => throw $makeQueryException('23505'));
        Route::get('/api/test-pg-23503', fn () => throw $makeQueryException('23503'));

        $this->getJson('/api/test-pg-22p02')
            ->assertStatus(400)
            ->assertJson(['success' => false, 'message' => 'Format parameter atau identifier tidak valid.']);

        $this->getJson('/api/test-pg-23505')
            ->assertStatus(409)
            ->assertJson(['success' => false, 'message' => 'Data yang dikirim sudah terdaftar atau bentrok dengan data yang ada.']);

        $this->getJson('/api/test-pg-23503')
            ->assertStatus(400)
            ->assertJson(['success' => false, 'message' => 'Referensi data terkait tidak ditemukan atau tidak valid.']);
    }

    public function test_postgres_rate_limiter_skips_by_default_and_enforces_when_header_is_set(): void
    {
        DB::delete('DELETE FROM rate_limit_counters');

        Route::post('/api/test-rate-limit', fn () => response()->json(['success' => true]))
            ->middleware('pg.ratelimit:login');

        try {
            for ($i = 0; $i < 5; $i++) {
                $this->postJson('/api/test-rate-limit')->assertStatus(200);
            }

            for ($i = 0; $i < 3; $i++) {
                $res = $this->withHeaders([
                    'X-Forwarded-For' => '198.51.100.77',
                    'x-test-enforce-rate-limit' => '1',
                ])->postJson('/api/test-rate-limit');
                $res->assertStatus(200);
                $this->assertNotNull($res->headers->get('RateLimit'));
                $this->assertNotNull($res->headers->get('RateLimit-Policy'));
            }

            $blocked = $this->withHeaders([
                'X-Forwarded-For' => '198.51.100.77',
                'x-test-enforce-rate-limit' => '1',
            ])->postJson('/api/test-rate-limit');

            $blocked->assertStatus(429)
                ->assertExactJson([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan login. Silakan tunggu beberapa menit sebelum mencoba lagi.',
                ]);

            $rows = DB::select("SELECT bucket_key, hits FROM rate_limit_counters WHERE bucket_key LIKE 'login:%198.51.100.77%'");
            $this->assertCount(1, $rows);
            $this->assertSame(4, (int) $rows[0]->hits);
        } finally {
            DB::delete('DELETE FROM rate_limit_counters');
        }
    }

    public function test_static_bridge_serves_allowlisted_html_admin_and_assets_while_blocking_sensitive_files(): void
    {
        $this->get('/')->assertStatus(200)->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $this->get('/ppdb.html')->assertStatus(200)->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $this->get('/prestasi.html')->assertStatus(200)->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $this->get('/assets/js/main.js')->assertStatus(200);

        $expectedAdminHtml = file_get_contents(config('aba.frontend_root') . DIRECTORY_SEPARATOR . 'admin.html');
        foreach (['/admin', '/admin/', '/admin.html'] as $adminPath) {
            $res = $this->get($adminPath);
            $res->assertStatus(200);
            $this->assertStringContainsString('text/html', (string) $res->headers->get('Content-Type'));
            $res->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $res->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString("default-src 'self'", (string) $res->headers->get('Content-Security-Policy'));
            $this->assertSame($expectedAdminHtml, $res->getContent());
        }

        $this->get('/.env')->assertStatus(404);
        $this->get('/package.json')->assertStatus(404);
        $this->get('/backend/src/config/env.js')->assertStatus(404);
        $this->get('/assets/%2e%2e/.env')->assertStatus(404);
        $this->get('/assets/..%2f.env')->assertStatus(404);
    }

    public function test_base_api_request_returns_400_and_preserves_untrimmed_password_and_empty_strings(): void
    {
        Route::post('/api/test-base-request/{id}', function (\Illuminate\Http\Request $request) {
            $concreteClass = new class extends \App\Http\Requests\BaseApiRequest {
                public function rules(): array
                {
                    return [
                        'id' => ['required', 'integer', 'min:1'],
                        'name' => ['required', 'string', 'min:3'],
                    ];
                }
            };

            $req = $concreteClass::createFrom($request);
            $req->setContainer(app())->setRedirector(app('redirect'));
            $req->setRouteResolver(fn () => $request->route());
            $req->validateResolved();

            return \App\Services\Support\ApiResponse::success('OK', [
                'password' => $request->input('password'),
                'emptyField' => $request->input('emptyField'),
            ]);
        });

        $invalid = $this->postJson('/api/test-base-request/abc', ['name' => 'ab']);
        $invalid->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Data yang dikirim tidak valid.',
            ]);
        $this->assertGreaterThanOrEqual(2, count($invalid->json('errors')));

        $valid = $this->postJson('/api/test-base-request/42', [
            'name' => 'Aisyiyah',
            'password' => '  secret123  ',
            'emptyField' => '',
        ]);
        $valid->assertStatus(200);
        $this->assertSame('  secret123  ', $valid->json('data.password'));
        $this->assertSame('', $valid->json('data.emptyField'));
    }
}
