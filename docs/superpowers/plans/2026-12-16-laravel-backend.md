# Laravel (PHP) + PostgreSQL Backend Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a standalone Laravel 11 + PostgreSQL backend inside `d:\ProjectPortofolio\kindergarten-website\laravel-backend` that is 100% REST API- and database-compatible with the existing Node.js Express backend (`backend/`), serving the existing static frontend on the same origin without modifying `backend/` or any frontend files.

**Architecture:** Hybrid Laravel 11 architecture using idiomatic Controllers, FormRequests, Services, Middleware, and Eloquent Models for standard relational tables paired with targeted PDO/Query Builder helpers for PostgreSQL-specific primitives (`BYTEA` via `PDO::PARAM_LOB`, `TEXT[]` arrays, `nextval()` sequences, advisory locks, and atomic `rate_limit_counters` upserts). `routes/web.php` mirrors `server.js` by serving the parent directory's allowlisted HTML pages and `/assets/*` so `php artisan serve` runs the entire website end-to-end with zero frontend edits.

**Tech Stack:** PHP 8.2.35 (`pdo_pgsql`, `pgsql`, `openssl`, `mbstring`, `fileinfo`), Composer 2.10.3, Laravel 11 (`^11.0`), `firebase/php-jwt` (`^6.10`), Symfony Mailer (Gmail SMTP), PostgreSQL 17 (`localhost:5434`), PHPUnit 11.

**Spec:** [2026-12-16-laravel-backend-design.md](file:///d:/ProjectPortofolio/kindergarten-website/docs/superpowers/specs/2026-12-16-laravel-backend-design.md)

## Global Constraints

- **Zero mutation outside target:** Never modify or delete any file in `backend/`, `api/`, `assets/`, `*.html`, `server.js`, `vercel.json`, `scripts/build-static.js`, or `package.json`. The ONLY edit outside `laravel-backend/` (besides `docs/superpowers/`) is appending `laravel-backend/` to `.vercelignore`.
- **Exact JSON envelopes:** Success `{ "success": true, "message": "...", "data"?: ..., "meta"?: ... }` (omit `data`/`meta` when absent); Error `{ "success": false, "message": "...", "errors"?: [{ "field": "...", "message": "..." }] }` (omit `errors` when empty).
- **Exact HTTP status codes:** Validation errors MUST return `400` (not Laravel's default `422`), duplicate/reference conflicts `409`, oversized uploads/payloads `413`, invalid file types `415`, rate limits `429`, unconfigured SMTP `503`, SMTP failure `502`.
- **Exact camelCase JSON payloads (and explicit snake_case exceptions):** All API entities use exact camelCase keys from `backend/src/repositories/*.js`; `GET /api/admin/contacts` `meta.summary` MUST keep snake_case keys (`belum_dibaca`, `sudah_dibaca`, `ditindaklanjuti`).
- **Exact PostgreSQL schema compatibility:** Migrations `001`–`006` MUST be idempotent (`CREATE TABLE IF NOT EXISTS`, `CREATE SEQUENCE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`, `ON CONFLICT DO NOTHING`) and never drop or recreate existing tables; remove Laravel's default starter migrations (`users`, `cache`, `jobs`).
- **Cross-backend crypto parity:** Passwords use PHP `password_verify` / `PASSWORD_BCRYPT` (cost 12 on seed); JWT uses `HS256` with `{ sub, role, username, iat, exp }`; PPDB `approvalToken` uses `hash_hmac('sha256', "ppdb-pay-acc:{$id}:" . strtoupper($paymentCode) . ":{$proofDocumentId}", $jwtSecret)`.
- **No external runtime services:** Cache, session, and queue drivers default to `file`/`array`/`sync` in `.env.example`.

## Review Focus

1. **`pdo_pgsql` `BYTEA` binary safety:** Reading `BYTEA` columns via PDO returns a stream resource (or `\x` hex string depending on driver settings) and writing raw binary containing `0x00` bytes requires `PDO::PARAM_LOB`; verify round-trip byte-for-byte equality on PNG/JPEG/WebP/PDF buffers containing null bytes (pinned in Tasks 4 & 8).
2. **PostgreSQL `TEXT[]` escaping for commas, quotes, backslashes, and newlines:** Paragraphs and immunization items containing `"`, `,`, `\`, or `\n` must serialize and deserialize losslessly via `PgArrayHelper` without corrupting array length or text (pinned in Tasks 6 & 8).
3. **Laravel `TrimStrings` / `ConvertEmptyStringsToNull` side effects:** Exclude `password` from `TrimStrings` (so passwords with leading/trailing spaces match Node's untrimmed behavior) and prevent `ConvertEmptyStringsToNull` from breaking explicit empty-string vs omitted-key semantics on partial `PUT`/`PATCH` payloads (pinned in Tasks 3 & 5).
4. **Malformed route parameters (`{id}`, `{docId}`, `{slug}`) returning `400` instead of `404`:** Do NOT attach Laravel route regex/UUID constraints (`->whereUuid()`, `->whereNumber()`) that short-circuit to `404`; validate route params in FormRequests/helpers so `/api/media/bukan-uuid` and `/api/admin/contacts/abc` return `400` with `{ field, message }` (pinned in Tasks 4, 7 & 8).
5. **Cross-backend bcrypt/HMAC parity and circular-FK deletion on PPDB:** Verify Node.js `$2a$10$` hashes authenticate in Laravel, HMAC `approvalToken` matches Node's exact formula, and `DELETE /api/admin/ppdb/{id}` sets `payment_submission_id = NULL` before deleting `ppdb_payment_submissions` so `ON DELETE RESTRICT` on `ppdb_documents` never throws a 500 error (pinned in Tasks 3 & 8).

---

## File Structure Overview

- **Root guard:** `kindergarten-website/.vercelignore` (append `laravel-backend/`)
- **Config & bootstrap (`laravel-backend/`):** `bootstrap/app.php`, `config/aba.php`, `config/database.php`, `.env.example`, `.env`, `phpunit.xml`, `routes/api.php`, `routes/web.php`
- **Database (`laravel-backend/database/`):** 6 idempotent migrations (`001`–`006`), `seeders/DatabaseSeeder.php`
- **Models (`laravel-backend/app/Models/`):** `Admin`, `ContactMessage`, `GalleryItem`, `HeroSlide`, `MediaAsset`, `NewsArticle`, `PpdbDiseaseHistory`, `PpdbDocument`, `PpdbFamilyHealth`, `PpdbParent`, `PpdbPaymentSubmission`, `PpdbRegistration`, `SchoolAchievement`, `SchoolFacility`, `SiteSetting`
- **Support (`laravel-backend/app/Services/Support/`):** `ApiResponse`, `CsvExporter`, `FileSignatureVerifier`, `InitialSiteContent`, `JwtTokenService`, `MediaReferenceService`, `PgArrayHelper`, `PgByteaHelper`, `PpdbCryptoHelper`, `LikeEscapeHelper`, `DateHelper`
- **Exceptions & Middleware:** `app/Exceptions/ApiException.php`, `app/Http/Requests/BaseApiRequest.php`, `SecurityHeadersMiddleware`, `CorsPolicyMiddleware`, `JwtAuthenticateMiddleware`, `PostgresRateLimitMiddleware`, `JsonPayloadGuardMiddleware`
- **Domain Services & Controllers:** `StaticFrontendController`, `HealthController`, `AuthService`/`AuthController`, `MediaService`/`MediaController`, `SiteContentService`/`SiteContentController`, `NewsService`/`NewsController`, `ContactMailService`/`ContactService`/`ContactController`, `PpdbService`/`PpdbController` + per-domain FormRequests
- **Tests (`laravel-backend/tests/`):** `Concerns/UsesPostgresTestDatabase.php`, `Feature/DatabaseSchemaTest.php`, `Feature/HealthAndSecurityTest.php`, `Feature/AuthTest.php`, `Feature/MediaTest.php`, `Feature/SiteContentCmsTest.php`, `Feature/NewsTest.php`, `Feature/ContactTest.php`, `Feature/PpdbTest.php`

---

### Task 1: Project Scaffold, PostgreSQL Config, Idempotent Migrations (001–006), Seeder & Models

**Files:**
- Modify: `d:\ProjectPortofolio\kindergarten-website\.vercelignore` (append `laravel-backend/`)
- Create: `laravel-backend/` (Composer Laravel 11 skeleton + `firebase/php-jwt`)
- Create: `laravel-backend/config/aba.php`
- Modify: `laravel-backend/config/database.php`
- Create: `laravel-backend/.env.example`, `laravel-backend/.env`, `laravel-backend/phpunit.xml`
- Create: `laravel-backend/database/migrations/2026_01_01_000001_create_initial_schema.php` through `2026_01_01_000006_create_ppdb_payment_gate.php` (delete default Laravel starter migrations)
- Create: `laravel-backend/app/Services/Support/InitialSiteContent.php`
- Create: `laravel-backend/database/seeders/DatabaseSeeder.php`
- Create: 15 Eloquent Models in `laravel-backend/app/Models/`
- Test: `laravel-backend/tests/Concerns/UsesPostgresTestDatabase.php`, `laravel-backend/tests/Feature/DatabaseSchemaTest.php`

**Interfaces:**
- Consumes: Local PostgreSQL 17 on port `5434` (databases `kindergarten_aba` and `kindergarten_aba_test`), root `.env` connection conventions (`DATABASE_URL`, `DATABASE_URL_TEST`, `DB_SSL`, `JWT_SECRET`, `ADMIN_INITIAL_*`).
- Produces:
  - `config('aba.*')` keys: `jwt_secret`, `jwt_expires_in`, `cors_origins`, `rate_limit_disabled`, `frontend_root`, `smtp.{host,port,secure,user,pass,from_name}`, `admin_initial.{username,email,password,name}`.
  - `InitialSiteContent::heroContent()|principalGreeting()|hallwayInfo()|aboutSchool()|featuredPrograms()|teachersTeam()|heroSlides()|facilities()|galleryItems()|articles(): array`.
  - `UsesPostgresTestDatabase` trait providing `truncateAllTables(): void`, `createTestAdmin(array $overrides = []): array`, `signTestToken(array $admin, ?string $expiresIn = null): string`.
  - All 15 Eloquent models mapped to exact PostgreSQL table names with `$timestamps = false` where tables omit `created_at`/`updated_at` (`site_settings`, `ppdb_parents`, `ppdb_family_health`, `ppdb_disease_histories`) and `$incrementing = false; $keyType = 'string'` on UUID-keyed models (`Admin`, `MediaAsset`, `PpdbRegistration`, `PpdbDocument`, `PpdbPaymentSubmission`).

- [ ] **Step 1: Add `laravel-backend/` to `.vercelignore` and scaffold Laravel 11**
  - Append `laravel-backend/` to `d:\ProjectPortofolio\kindergarten-website\.vercelignore`.
  - Run `composer create-project "laravel/laravel:^11.0" laravel-backend --no-interaction` inside `d:\ProjectPortofolio\kindergarten-website`.
  - Run `composer require "firebase/php-jwt:^6.10" --no-interaction` inside `laravel-backend`.
  - Delete Laravel's default starter migrations (`0001_01_01_000000_create_users_table.php`, `0001_01_01_000001_create_cache_table.php`, `0001_01_01_000002_create_jobs_table.php`) and default `app/Models/User.php`.

- [ ] **Step 2: Configure PostgreSQL (`DATABASE_URL` + `DB_SSL`), `config/aba.php`, `.env.example`, `.env`, and `phpunit.xml`**
  - In `config/database.php`, set default connection to `env('DB_CONNECTION', 'pgsql')`, support parsing `DATABASE_URL` (and `DATABASE_URL_TEST` when `APP_ENV === 'testing'`) and `DB_SSL=true` → `sslmode => 'require'` (else `'prefer'`).
  - Create `config/aba.php` reading `JWT_SECRET`, `JWT_EXPIRES_IN` (default `'8h'`), `CORS_ORIGINS`, `RATE_LIMIT_DISABLED` (default `true` in `testing`), `FRONTEND_ROOT` (default `realpath(base_path('..'))`), `SMTP_*`, and `ADMIN_INITIAL_*`.
  - Configure `phpunit.xml` with `APP_ENV=testing`, `DB_CONNECTION=pgsql`, `RATE_LIMIT_DISABLED=true`, and test DB settings targeting `kindergarten_aba_test`.
  - Populate `laravel-backend/.env` for local PostgreSQL 17 on port `5434` (copying non-secret local dev connection settings matching the root project's PostgreSQL port/credentials without echoing secrets to logs).

- [ ] **Step 3: Write `tests/Concerns/UsesPostgresTestDatabase.php` and failing `tests/Feature/DatabaseSchemaTest.php`**
  - `test_migrations_create_all_tables_sequences_and_constraints_idempotently`: runs `Artisan::call('migrate')` twice, asserts all 16 tables + `ppdb_reg_seq` + `ppdb_pay_seq` + `idx_gallery_single_home_featured` exist, and checks `ppdb_documents` accepts `'bukti_bayar'` & `'image/webp'`.
  - `test_database_seeder_is_idempotent_and_matches_node_seed_counts`: truncates, runs `DatabaseSeeder` twice, asserts 6 `site_settings`, 4 `hero_slides`, 4 `school_facilities`, 13 `gallery_items` (5 `show_on_home`, 1 `is_home_featured`), 9 `news_articles` (1 `is_featured`), 0 `school_achievements`, and 1 admin when valid `ADMIN_INITIAL_*` is set (and skips when password starts with `ganti_`).

- [ ] **Step 4: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/DatabaseSchemaTest.php`
  - Expected: FAIL (migrations/seeder not yet implemented).

- [ ] **Step 5: Implement the 6 idempotent migrations, `InitialSiteContent`, `DatabaseSeeder`, and 15 Eloquent Models**
  - Write migrations `001`–`006` using `DB::unprepared(...)` executing the exact idempotent PostgreSQL DDL from `backend/migrations/001_initial_schema.sql` through `006_ppdb_payment_gate.sql` (including guarded `DROP CONSTRAINT IF EXISTS` / `ADD COLUMN IF NOT EXISTS` / `CREATE SEQUENCE IF NOT EXISTS`). `down()` intentionally left as no-op for non-destructive safety.
  - Implement `InitialSiteContent` copying every constant verbatim from `backend/seeds/run-seed.js`.
  - Implement `DatabaseSeeder` mirroring `seedNewsArticles`, `seedSiteContent`, and `seedInitialAdmin` (bcrypt cost 12, skipping placeholder `ganti_*` or `<8` chars).
  - Create all 15 Eloquent Models in `app/Models/` with proper `$table`, `$primaryKey`, `$incrementing`, `$keyType`, `$casts`, and `$hidden = ['password_hash']` on `Admin` / `['file_data']` on `MediaAsset` and `PpdbDocument`.

- [ ] **Step 6: Run tests and verify pass**
  - Run: `php artisan test tests/Feature/DatabaseSchemaTest.php`
  - Expected: PASS (all assertions green).

---

### Task 2: Core HTTP Layer — Envelopes, Exceptions, Security Headers, CORS, PostgreSQL Rate Limiter, Static Frontend Bridge & Health

**Files:**
- Create: `laravel-backend/app/Exceptions/ApiException.php`
- Create: `laravel-backend/app/Services/Support/ApiResponse.php`
- Create: `laravel-backend/app/Services/Support/LikeEscapeHelper.php`
- Create: `laravel-backend/app/Services/Support/DateHelper.php`
- Create: `laravel-backend/app/Http/Requests/BaseApiRequest.php`
- Create: `laravel-backend/app/Http/Middleware/SecurityHeadersMiddleware.php`
- Create: `laravel-backend/app/Http/Middleware/CorsPolicyMiddleware.php`
- Create: `laravel-backend/app/Http/Middleware/JsonPayloadGuardMiddleware.php`
- Create: `laravel-backend/app/Http/Middleware/PostgresRateLimitMiddleware.php`
- Create: `laravel-backend/app/Http/Controllers/StaticFrontendController.php`
- Create: `laravel-backend/app/Http/Controllers/Api/HealthController.php`
- Modify: `laravel-backend/bootstrap/app.php`
- Modify: `laravel-backend/routes/api.php`, `laravel-backend/routes/web.php`
- Test: `laravel-backend/tests/Feature/HealthAndSecurityTest.php`

**Interfaces:**
- Consumes: `config('aba.*')`, `rate_limit_counters` table from Task 1.
- Produces:
  - `ApiResponse::success(string $message = 'Berhasil.', mixed $data = ApiResponse::OMIT, mixed $meta = ApiResponse::OMIT, int $status = 200): JsonResponse`
  - `ApiResponse::error(int $status = 500, string $message = 'Terjadi kesalahan pada server.', array $errors = []): JsonResponse`
  - `ApiException(int $statusCode, string $message, array $errors = [])`
  - `BaseApiRequest` (abstract `FormRequest` overriding `failedValidation` to throw `ApiException(400, 'Data yang dikirim tidak valid.', $formatted)` and exposing `validationData()` that merges route params + query + body so malformed route params return `400`!).
  - Middleware aliases in `bootstrap/app.php`: `'pg.ratelimit' => PostgresRateLimitMiddleware::class`, `'jwt.admin' => JwtAuthenticateMiddleware::class` (added in Task 3).
  - `LikeEscapeHelper::escape(string $term): string` (`!`, `%`, `_` escaped with `!`).
  - `DateHelper::todayJakarta(): string` (`YYYY-MM-DD` in `Asia/Jakarta`), `DateHelper::isValidIsoDate(string $val): bool`, `DateHelper::toIsoString(mixed $val): ?string`.

- [ ] **Step 1: Write failing `tests/Feature/HealthAndSecurityTest.php`**
  - Cover:
    1. `GET /api/health` returns `200`, `{ success: true, message, data: { status: 'ok', database: 'connected', timestamp } }` (ISO-8601).
    2. Security headers (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Cross-Origin-Resource-Policy: same-origin`, `Content-Security-Policy` containing `default-src 'self'`, `connect-src 'self'`, `object-src 'none'`, no `unpkg.com`, no `X-Powered-By`).
    3. CORS: requests without `Origin` allowed; `Origin` in `CORS_ORIGINS` allowed with `Access-Control-Allow-Origin` & `Credentials: true`; same-origin `POST` allowed even when `CORS_ORIGINS` is empty (including `X-Forwarded-Proto: https`); foreign `Origin` rejected with `403` JSON `{ success: false }` and no `Access-Control-Allow-Origin`; `OPTIONS` preflight returns `204`.
    4. Malformed JSON body returns `400` JSON; payload `> 512kb` on JSON route returns `413`; unknown `/api/does-not-exist` returns `404` `{ success: false, message: 'Endpoint API tidak ditemukan.' }`; unhandled exception returns sanitized `500` without leaking SQL/table names/stack traces; PostgreSQL SQLSTATE `22P02`→`400`, `23505`→`409`, `23503`→`400`.
    5. `PostgresRateLimitMiddleware`: skips by default in test mode, persists hits in `rate_limit_counters` and returns `429` JSON on 4th request when `x-test-enforce-rate-limit: 1` is set.
    6. Static bridge: `/`, `/ppdb.html`, `/prestasi.html`, `/assets/js/main.js` return `200`; `/admin`, `/admin/`, `/admin.html` return exact `admin.html` contents with `X-Robots-Tag: noindex, nofollow` and CSP; `/.env`, `/package.json`, `/backend/src/config/env.js`, `/assets/%2e%2e/.env` return `404`.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/HealthAndSecurityTest.php`
  - Expected: FAIL.

- [ ] **Step 3: Implement Core HTTP layer, middleware, exception handlers, static bridge, and health route**
  - Configure `bootstrap/app.php`:
    - Exclude `'password'` from `TrimStrings` and disable global `ConvertEmptyStringsToNull` (or keep request normalization explicit inside FormRequests) so Review Focus #3 is satisfied.
    - Register `SecurityHeadersMiddleware`, `CorsPolicyMiddleware`, `JsonPayloadGuardMiddleware` (validates malformed JSON → `400`, JSON/urlencoded `Content-Length`/raw body > 512KB → `413`).
    - Register exception renderers for `ApiException`, `QueryException` (`22P02`/`23505`/`23503`), `NotFoundHttpException` / `MethodNotAllowedHttpException` on `/api*`, and sanitized `Throwable` fallback.
  - Implement `PostgresRateLimitMiddleware` with all 5 profiles (`login`, `public-write`, `upload`, `admin-cms`, `payment-status`), exact Indonesian messages, atomic `INSERT ... ON CONFLICT (bucket_key) DO UPDATE ... RETURNING hits, reset_at`, opportunistic 60s cleanup, and `passOnStoreError` behavior.
  - Implement `StaticFrontendController` and `routes/web.php` matching `server.js`'s exact 11-page allowlist + `/admin` + `/assets/{path}` (`realpath` confinement, dotfiles rejected, MIME mapping).
  - Implement `HealthController` (`SELECT 1 AS ok`) and `/api/health` in `routes/api.php`.

- [ ] **Step 4: Run tests and verify pass**
  - Run: `php artisan test tests/Feature/HealthAndSecurityTest.php`
  - Expected: PASS.

---

### Task 3: Admin Authentication (JWT HS256 + Live DB Reload + Timing-Safe Login)

**Files:**
- Create: `laravel-backend/app/Services/Support/JwtTokenService.php`
- Create: `laravel-backend/app/Services/AuthService.php`
- Create: `laravel-backend/app/Http/Middleware/JwtAuthenticateMiddleware.php`
- Create: `laravel-backend/app/Http/Requests/Auth/LoginRequest.php`
- Create: `laravel-backend/app/Http/Controllers/Api/AuthController.php`
- Modify: `laravel-backend/bootstrap/app.php`, `laravel-backend/routes/api.php`
- Test: `laravel-backend/tests/Feature/AuthTest.php`

**Interfaces:**
- Consumes: `Admin` model, `ApiResponse`, `ApiException`, `BaseApiRequest`, `PostgresRateLimitMiddleware` (`pg.ratelimit:login`).
- Produces:
  - `JwtTokenService::sign(array $claims, ?string $expiresIn = null): string`, `JwtTokenService::verify(string $token): object` (throws `ApiException(401, ...)` with distinct expired vs invalid Indonesian messages), `JwtTokenService::parseDurationSeconds(string|int $spec): int`.
  - `JwtAuthenticateMiddleware` registered as `'jwt.auth'` (attaches `$request->attributes->set('admin', [...])`) and `'jwt.role:admin'` (or combined `'jwt.admin'` supporting optional role list, failing closed with `403` when roles empty or mismatched).
  - Routes: `POST /api/auth/login`, `GET /api/auth/me`.

- [ ] **Step 1: Write failing `tests/Feature/AuthTest.php`**
  - Cover:
    1. `POST /api/auth/login` with username and with case-insensitive trimmed email returns `200`, `{ token, expiresIn, admin: { id, username, email, fullName, role } }` without leaking `password_hash`/`$2a$`/`$2b$`; decoded JWT has `HS256`, `sub`, `role`, `username`.
    2. Node.js `$2a$10$` bcrypt hash compatibility AND untrimmed password with leading/trailing spaces (Review Focus #3 & #5).
    3. Wrong password & unknown user both return `401` with identical message `'Username/email atau password salah.'`.
    4. Empty/short login payload returns `400` with `errors` containing `identifier` and `password`.
    5. `GET /api/auth/me` returns `200` with valid Bearer token; returns `401` for missing, `Basic`, malformed, tampered signature, `alg=none`, non-UUID `sub`, expired token, and valid token after admin row is deleted from PostgreSQL.
    6. Client-spoofed `x-role` / `role` ignored; mismatched/empty role fails closed with `403`.
    7. `login` rate limiter returns `429` on 4th request with `x-test-enforce-rate-limit: 1`.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/AuthTest.php`
  - Expected: FAIL.

- [ ] **Step 3: Implement `JwtTokenService`, `AuthService`, `JwtAuthenticateMiddleware`, `LoginRequest`, `AuthController`, and routes**
  - `AuthService::login`: `WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1`, runs `password_verify($password, DUMMY_BCRYPT_HASH)` when user not found.
  - `JwtAuthenticateMiddleware`: validates `/^Bearer\s+(\S+)$/i`, verifies `HS256`, checks UUID regex on `payload->sub`, reloads `Admin::find($sub)` on every request, enforces allowed roles (`403` if empty or mismatched).

- [ ] **Step 4: Run tests and verify pass**
  - Run: `php artisan test tests/Feature/AuthTest.php`
  - Expected: PASS.

---

### Task 4: Media `BYTEA` Storage & 6-Table Reference Guard

**Files:**
- Create: `laravel-backend/app/Services/Support/PgByteaHelper.php`
- Create: `laravel-backend/app/Services/Support/FileSignatureVerifier.php`
- Create: `laravel-backend/app/Services/Support/MediaReferenceService.php`
- Create: `laravel-backend/app/Services/MediaService.php`
- Create: `laravel-backend/app/Http/Controllers/Api/MediaController.php`
- Modify: `laravel-backend/routes/api.php`
- Test: `laravel-backend/tests/Feature/MediaTest.php`

**Interfaces:**
- Consumes: `MediaAsset` model, `JwtAuthenticateMiddleware`, `PostgresRateLimitMiddleware` (`pg.ratelimit:admin-cms`), `ApiResponse`, `ApiException`.
- Produces:
  - `PgByteaHelper::read(mixed $value): string` (handles PHP stream resource, `\x...` hex string, and raw string), `PgByteaHelper::bindLob(\PDOStatement $stmt, int|string $param, string $binary): void` (writes via `php://temp` stream + `PDO::PARAM_LOB`).
  - `FileSignatureVerifier::verifyImage(UploadedFile|null $file): array{binary:string, mimeType:string, sizeBytes:int, originalName:string}` and `FileSignatureVerifier::verifyPpdbFile(UploadedFile|null $file, string $docType): array{...}` (triple-check ext + client MIME + magic bytes, max 2 MB → `413`, empty → `400`, mismatch → `415`, `sanitizeOriginalName`).
  - `MediaReferenceService::extractMediaIdFromUrl(?string $url): ?string`, `buildMediaUrl(string $id): string`, `mediaExists(string $id): bool`, `resolveVerifiedMediaId(?string $url): ?string` (throws `400` if `/api/media/<uuid>` missing in `media_assets`), `countReferences(string $id): int` (across all 6 tables), `deleteIfUnreferenced(string $id): array{referenced:bool, deleted:bool}`.
  - Routes: `GET /api/media/{id}`, `POST /api/admin/media`, `DELETE /api/admin/media/{id}`.

- [ ] **Step 1: Write failing `tests/Feature/MediaTest.php`**
  - Cover:
    1. `POST /api/admin/media` rejects unauthenticated (`401`), missing/empty file (`400`), fake SVG disguised as `.png` (`415`), extension/client-MIME mismatch (`415`), and `>2MB` (`413`).
    2. Valid JPEG, PNG (containing `0x00` null bytes — Review Focus #1), and WebP upload return `201` with `{ id, url, originalName, mimeType, sizeBytes, sha256Checksum, createdAt }`.
    3. `GET /api/media/{id}` streams exact byte-for-byte binary (`md5`/`===`), sets `Content-Type`, `Content-Length`, strong quoted `ETag`, `Cache-Control: public, max-age=31536000, immutable`, `X-Content-Type-Options: nosniff`, `Cross-Origin-Resource-Policy: same-origin`; matching `If-None-Match` returns `304` empty body.
    4. `GET /api/media/bukan-uuid` returns `400` (Review Focus #4); unknown UUID returns `404`.
    5. `DELETE /api/admin/media/{id}` returns `409` when referenced by any of the 6 tables (`hero_slides`, `school_facilities`, `gallery_items`, `school_achievements`, `site_settings`, `news_articles`) and `200` `{ id, deleted: true }` when unreferenced.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/MediaTest.php`
  - Expected: FAIL.

- [ ] **Step 3: Implement `PgByteaHelper`, `FileSignatureVerifier`, `MediaReferenceService`, `MediaService`, `MediaController`, and routes**
  - Enforce UUID validation on `{id}` inside `MediaController` / FormRequest (NOT route `whereUuid`) so malformed UUID returns `400`.
  - Check PHP `UPLOAD_ERR_INI_SIZE`/`UPLOAD_ERR_FORM_SIZE` and raw file size `> 2097152` → `413`.

- [ ] **Step 4: Run tests and verify pass**
  - Run: `php artisan test tests/Feature/MediaTest.php`
  - Expected: PASS.

---

### Task 5: Site Content & 9-Tab Admin CMS

**Files:**
- Create: `laravel-backend/app/Services/SiteContentService.php`
- Create: `laravel-backend/app/Http/Requests/SiteContent/` (`PublicGalleryQueryRequest`, `UpdateHeroContentRequest`, `HeroSlideRequest`, `UpdatePrincipalGreetingRequest`, `UpdateHallwayInfoRequest`, `UpdateAboutSchoolRequest`, `UpdateFeaturedProgramsRequest`, `UpdateTeachersTeamRequest`, `FacilityRequest`, `GalleryItemRequest`, `AchievementRequest`, `NumericIdParamRequest`)
- Create: `laravel-backend/app/Http/Controllers/Api/SiteContentController.php`
- Modify: `laravel-backend/routes/api.php`
- Test: `laravel-backend/tests/Feature/SiteContentCmsTest.php`

**Interfaces:**
- Consumes: `SiteSetting`, `HeroSlide`, `SchoolFacility`, `GalleryItem`, `SchoolAchievement`, `InitialSiteContent`, `MediaReferenceService`, `DateHelper`, `JwtAuthenticateMiddleware`, `PostgresRateLimitMiddleware` (`pg.ratelimit:admin-cms`).
- Produces: All 22 Site Content & CMS routes (3 public with `Cache-Control: no-cache`, 1 admin GET with nested `data.meta = { homeActivitiesCount, maxHomeActivities: 5 }`, 6 admin settings PUT, 12 admin CRUD endpoints for hero-slides, facilities, gallery, achievements).

- [ ] **Step 1: Write failing `tests/Feature/SiteContentCmsTest.php`**
  - Cover:
    1. `GET /api/site-content`, `GET /api/gallery`, `GET /api/achievements` return `200` with `Cache-Control: no-cache` and shallow-merged `INITIAL_*` defaults when `site_settings` is empty.
    2. `GET /api/admin/site-content` returns all items (including `isActive: false`) and nested `data.meta: { homeActivitiesCount, maxHomeActivities: 5 }`.
    3. All 6 settings PUTs (`hero`, `principal`, `hallway`, `about`, `featured-programs`, `teachers`): validate exact field bounds, reject unknown `/api/media/<uuid>` with `400`, inject `*MediaId` keys, and auto-delete unreferenced old media when replaced.
    4. Hero slides CRUD: cannot deactivate (`PUT isActive=false`) or delete (`DELETE`) the last active slide (`400`); partial update with empty body returns `400` (Review Focus #3).
    5. Facilities CRUD: `placeholderIcon` enum validation, `imageAlt` fallback to `title` on create, media cleanup on update/delete.
    6. Gallery CRUD: dynamic custom category slug normalization (e.g. `"Ekstra Kurikuler!"` → `"ekstra-kurikuler"`), rejects `'semua'` and `'home'` (`400`), `GET /api/gallery?category=semua` returns all active items, enforces max 5 active `showOnHome` (`400` on 6th), `!isActive` forces `showOnHome=false & isHomeFeatured=false`, `isHomeFeatured=true` forces `showOnHome=true` and clears previous featured item atomically under `cms_gallery_home` advisory lock.
    7. Achievements CRUD: `achievementYear` accepts `"2026"` and `"2025/2026"`, rejects `"26"`, orders `achievement_year DESC, sort_order ASC, id DESC`.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/SiteContentCmsTest.php`
  - Expected: FAIL.

- [ ] **Step 3: Implement FormRequests, `SiteContentService`, `SiteContentController`, and all 22 routes**
  - Implement exact `normalizeCategorySlug` (NFD transliteration → lowercase → non-alnum to `-` → collapse/trim) and `SAFE_IMAGE_URL_REGEX` (rejecting `..`).
  - Wrap all writes in `DB::transaction(...)` with `resolveVerifiedMediaId` and `deleteIfUnreferenced` for removed media IDs.

- [ ] **Step 4: Run tests and verify pass**
  - Run: `php artisan test tests/Feature/SiteContentCmsTest.php`
  - Expected: PASS.

---

### Task 6: News Articles (Public + Admin CRUD + PostgreSQL `TEXT[]` + Auto-Slug)

**Files:**
- Create: `laravel-backend/app/Services/Support/PgArrayHelper.php`
- Create: `laravel-backend/app/Services/NewsService.php`
- Create: `laravel-backend/app/Http/Requests/News/` (`PublicListNewsRequest`, `NewsSlugParamRequest`, `AdminListNewsRequest`, `CreateNewsRequest`, `UpdateNewsRequest`, `NewsIdParamRequest`)
- Create: `laravel-backend/app/Http/Controllers/Api/NewsController.php`
- Modify: `laravel-backend/routes/api.php`
- Test: `laravel-backend/tests/Feature/NewsTest.php`

**Interfaces:**
- Consumes: `NewsArticle` model, `MediaReferenceService`, `LikeEscapeHelper`, `DateHelper`, `JwtAuthenticateMiddleware`.
- Produces:
  - `PgArrayHelper::encode(array $items): string` (PostgreSQL `TEXT[]` literal with `\` and `"` escaped inside quoted elements), `PgArrayHelper::decode(mixed $pgArray): array` (state-machine parser handling quoted elements, escaped quotes/backslashes, commas, newlines, `{}`).
  - All 6 News routes (`GET /api/news`, `GET /api/news/{slug}`, `GET /api/admin/news`, `POST /api/admin/news`, `PUT /api/admin/news/{id}`, `DELETE /api/admin/news/{id}`).

- [ ] **Step 1: Write failing `tests/Feature/NewsTest.php`**
  - Cover:
    1. `GET /api/news`: only published articles, excludes `authorId`, default `limit=4`, `category='Semua'` unfiltered, safe `search` (`100%` literal + SQLi `"' OR '1'='1"` returns `[]`), `includeFeatured=true` returns featured or falls back to latest published when featured is draft or returns `null` when empty.
    2. `GET /api/news/{slug}`: returns `{ article, related (<=3) }`, draft returns `404`, invalid slug format returns `400`.
    3. `GET /api/admin/news`: includes `authorId`, filters `status=published|draft`, searches 5 columns, default `limit=10`.
    4. `POST /api/admin/news`: auto-slugifies title and appends `-2`, `-3` on collisions; explicit duplicate slug returns `409`; maps `chipClass` from `CATEGORY_CHIP_MAP` on create only; defaults `publishedDate` to today `Asia/Jakarta` and rejects invalid calendar dates like `2026-02-30`; clears prior `isFeatured`; round-trips paragraphs containing commas, double quotes, backslashes, and newlines via `PgArrayHelper` (Review Focus #2).
    5. `PUT /api/admin/news/{id}` & `DELETE /api/admin/news/{id}`: partial update (empty body → `400`), duplicate slug → `409`, cleans unreferenced old `/api/media/<uuid>` on replace/delete.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/NewsTest.php`
  - Expected: FAIL.

- [ ] **Step 3: Implement `PgArrayHelper`, FormRequests, `NewsService`, `NewsController`, and 6 routes**
  - Use `pg_advisory_xact_lock(hashtext('news_slug:' || ?))` for race-safe slug generation and uniqueness checks.

- [ ] **Step 4: Run tests and verify pass**
  - Run: `php artisan test tests/Feature/NewsTest.php`
  - Expected: PASS.

---

### Task 7: Contact Messages & Gmail SMTP Email Reply

**Files:**
- Create: `laravel-backend/app/Services/ContactMailService.php`
- Create: `laravel-backend/app/Services/ContactService.php`
- Create: `laravel-backend/app/Http/Requests/Contact/` (`CreateContactRequest`, `ListContactRequest`, `UpdateContactStatusRequest`, `ReplyContactRequest`, `ContactIdParamRequest`)
- Create: `laravel-backend/app/Http/Controllers/Api/ContactController.php`
- Modify: `laravel-backend/routes/api.php`
- Test: `laravel-backend/tests/Feature/ContactTest.php`

**Interfaces:**
- Consumes: `ContactMessage` model, `config('aba.smtp')`, `LikeEscapeHelper`, `JwtAuthenticateMiddleware`, `PostgresRateLimitMiddleware` (`pg.ratelimit:public-write`).
- Produces:
  - `ContactMailService::send(string $to, string $subject, string $text, string $html, ?string $replyTo = null): array{messageId:?string, accepted:array}` (throws `ApiException(503, ...)` when `SMTP_USER` or `SMTP_PASS` is empty, `ApiException(502, ...)` on SMTP transport failure).
  - All 5 Contact routes (`POST /api/contacts`, `GET /api/admin/contacts`, `PATCH /api/admin/contacts/{id}`, `POST /api/admin/contacts/{id}/reply`, `DELETE /api/admin/contacts/{id}`).

- [ ] **Step 1: Write failing `tests/Feature/ContactTest.php`**
  - Cover:
    1. `POST /api/contacts` returns `201`, defaults `topic` to `'Lainnya'` and `status` to `'belum_dibaca'`; validation failure returns `400` with field errors; `public-write` rate limiter returns `429` on 4th enforced hit.
    2. `GET /api/admin/contacts` returns pagination, filtered `meta.total`/`totalPages`, unfiltered snake_case `meta.summary: { total, belum_dibaca, sudah_dibaca, ditindaklanjuti }`, literal `%` search, and SQLi safety.
    3. `PATCH /api/admin/contacts/{id}` updates status; invalid status → `400`; non-numeric ID `abc` → `400` (Review Focus #4); unknown ID → `404`.
    4. `POST /api/admin/contacts/{id}/reply` rejects phone/non-email `senderContact` with `400`; returns `503` when SMTP credentials unset; sends text+HTML reply via mocked `ContactMailService`, auto-updates status to `'ditindaklanjuti'`, and returns `{ contact, emailSentTo, subject, messageId }`; maps transport failure to `502`.
    5. `DELETE /api/admin/contacts/{id}` returns `200` `{ id }`, subsequent PATCH/DELETE returns `404`.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/ContactTest.php`
  - Expected: FAIL.

- [ ] **Step 3: Implement `ContactMailService`, `ContactService`, FormRequests, `ContactController`, and 5 routes**
  - Build dynamic Symfony SMTP transport (`Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport`) using `config('aba.smtp')` (stripping spaces from Gmail App Password `SMTP_PASS`, SSL/TLS from `SMTP_SECURE` or `port === 465`, 10–15s timeout) and exact Indonesian HTML/text template with `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.

- [ ] **Step 4: Run tests and verify pass**
  - Run: `php artisan test tests/Feature/ContactTest.php`
  - Expected: PASS.

---

### Task 8: PPDB 2-Stage + Payment Gate + Documents `BYTEA` + 51-Column CSV Export & Live Verification

**Files:**
- Create: `laravel-backend/app/Services/Support/PpdbCryptoHelper.php`
- Create: `laravel-backend/app/Services/Support/CsvExporter.php`
- Create: `laravel-backend/app/Services/PpdbService.php`
- Create: `laravel-backend/app/Http/Requests/Ppdb/` (`UploadPpdbRequest`, `CreatePaymentSubmissionRequest`, `CheckPaymentStatusRequest`, `CreatePpdbRegistrationRequest`, `AttachPaymentProofRequest`, `ListAdminPaymentsRequest`, `ReviewPaymentSubmissionRequest`, `ListAdminPpdbRequest`, `ExportPpdbRequest`, `UpdatePpdbStatusRequest`, `UuidParamRequest`)
- Create: `laravel-backend/app/Http/Controllers/Api/PpdbController.php`
- Modify: `laravel-backend/routes/api.php`
- Test: `laravel-backend/tests/Feature/PpdbTest.php`

**Interfaces:**
- Consumes: All 6 PPDB Eloquent models, `PgByteaHelper`, `PgArrayHelper`, `FileSignatureVerifier`, `LikeEscapeHelper`, `DateHelper`, `JwtAuthenticateMiddleware`, `PostgresRateLimitMiddleware` (`upload`, `public-write`, `payment-status`).
- Produces:
  - `PpdbCryptoHelper::generateHexToken(): string`, `sha256Hex(string $raw): string`, `verifyTokenHash(?string $raw, ?string $expectedHash): bool`, `computeApprovalToken(string $id, string $paymentCode, string $proofDocumentId, string $secret): string`, `verifyApprovalToken(string $token, string $id, string $paymentCode, string $proofDocumentId, string $secret): bool`, `normalizePhoneForMatch(string $phone): string`, `phonesMatchTimingSafe(?string $a, ?string $b): bool`, `normalizeNameForMatch(string $name): string`.
  - `CsvExporter::build(array $headers, array $rows): string` (UTF-8 BOM `\xEF\xBB\xBF`, `\r\n`, formula sanitization `^[=+\-@\t\r]` on raw and `ltrim`, unconditional `"..."` escaping).
  - All 14 PPDB routes (5 public + 9 admin) including RFC 5987 `Content-Disposition` binary document download/preview and 51-column CSV export.

- [ ] **Step 1: Write failing `tests/Feature/PpdbTest.php`**
  - Cover:
    1. `POST /api/ppdb/uploads`: accepts PDF/JPG/PNG/WebP for `akta`/`kk`/`foto`, **rejects PDF for `bukti_bayar` with `415`** (images only), verifies magic bytes (`415`) and 2MB cap (`413`), purges expired unclaimed orphans while preserving `ppdb_payment_submissions.proof_document_id`, and returns `503` when 50-file/50MB unclaimed quota is full.
    2. Stage 1 `POST /api/ppdb/payment-submissions`: validates `bukti_bayar` docType + `uploadToken` (`403` wrong token, `409` reused), creates `PAY-2026-XXXX` with `status='menunggu'` and `accessToken`.
    3. `POST /api/ppdb/payment-submissions/status`: supports (`paymentCode` + `accessToken|noWhatsapp`) and (`noWhatsapp` + `namaAnak` exact & substring ≥3 chars); uniform `404` on mismatch; omits `approvalToken` while `menunggu`/`ditolak` or after registration completed; emits exact HMAC `approvalToken` when `disetujui` and unused (Review Focus #5).
    4. Admin payment endpoints: `GET /api/admin/ppdb/payments` (`menunggu`→`disetujui`→`ditolak` ordering + unfiltered `meta.summary`), `PATCH /api/admin/ppdb/payments/{id}` (`disetujui`/`ditolak` + `409` guard once linked to registration), `DELETE /api/admin/ppdb/payments/{id}` (deletes unlinked submission + orphan proof doc; `409` if linked).
    5. Stage 2 `POST /api/ppdb/registrations` (`lengkap` mode): strictly rejects missing/pending/rejected/invalid-HMAC `paymentSubmission` (`400`/`403`) and reused `paymentSubmission` (`409`); succeeds when approved, generates `ABA-2026-XXXX`, links `akta`/`kk`/`foto` + `proof_document_id`, stores `parents`, `familyHealth` (`imunisasi TEXT[]` with commas/quotes — Review Focus #2), filters blank `riwayatPenyakit`; rejects duplicate NIK already `'diterima'` (`409`).
    6. `ringkas` mode (`POST /api/ppdb/registrations`) + `POST /api/ppdb/payment-proof` (attaches `bukti_bayar` by `regCode` + normalized phone; `404` mismatch).
    7. Admin registration endpoints: `GET /api/admin/ppdb` (filters, sorting, `hasDuplicateNik`, `documentCount`, `hasPaymentProof`, `meta.summary`), `GET /api/admin/ppdb/{id}` (full nested shape), `PATCH /api/admin/ppdb/{id}` (NIK accepted conflict `409`), `DELETE /api/admin/ppdb/{id}` (clears `payment_submission_id` circular FK, deletes linked payment submission + cascades docs cleanly — Review Focus #5).
    8. `GET /api/admin/ppdb/documents/{docId}`: serves exact `BYTEA` PDF/PNG binary (Review Focus #1), `?download=0` → `inline`, default → `attachment` with RFC 5987 filename, invalid UUID → `400` (Review Focus #4).
    9. `GET /api/admin/ppdb/export`: returns `text/csv; charset=utf-8`, UTF-8 BOM, CRLF, exact 51 headers, formula-injection neutralization (`=CMD`, `  +1`, `-2`, `@SUM` prefixed with `'`), `Cache-Control: private, no-store`.

- [ ] **Step 2: Run test to verify it fails**
  - Run: `php artisan test tests/Feature/PpdbTest.php`
  - Expected: FAIL.

- [ ] **Step 3: Implement `PpdbCryptoHelper`, `CsvExporter`, FormRequests, `PpdbService`, `PpdbController`, and all 14 routes**
  - Register static paths (`/admin/ppdb/payments`, `/admin/ppdb/export`, `/admin/ppdb/documents/{docId}`) **before** wildcard `/admin/ppdb/{id}` in `routes/api.php`.
  - Sort document UUIDs before `SELECT ... FOR UPDATE` in `createRegistration` to prevent deadlocks, and mirror all advisory locks (`ppdb_orphan_upload_quota`, `ppdb_nik:...`).

- [ ] **Step 4: Run full automated suite + live smoke verification + non-regression guard**
  - Run: `php artisan test` (all 8 test files in `tests/Feature/` must pass with 0 failures).
  - Run: `php artisan migrate --force` and `php artisan db:seed --force` against local `kindergarten_aba` DB and verify exit code `0`.
  - Start temporary `php artisan serve --port=8011`, verify HTTP `200` on `/`, `/admin` (with `X-Robots-Tag`), `/api/health`, `/api/site-content`, `/api/news`, `/api/gallery`, `/api/achievements`, then stop the server cleanly.
  - Run `git status --short` inside `d:\ProjectPortofolio\kindergarten-website` and confirm ZERO modifications to `backend/`, `api/`, `assets/`, `*.html`, `server.js`, or `vercel.json`.

---

## Self-Review Notes

- **Spec coverage:** Every single requirement in `docs/superpowers/specs/2026-12-16-laravel-backend-design.md` (all 53 routes, 6 migrations, seeder, 5 rate limiters, CORS/CSP/static bridge, BYTEA/TEXT[]/sequences/advisory locks, SMTP reply, 51-col CSV, `.vercelignore`, tests) maps directly to Tasks 1–8.
- **Type & signature consistency:** `ApiResponse`, `ApiException`, `BaseApiRequest`, `PgByteaHelper`, `PgArrayHelper`, `MediaReferenceService`, `FileSignatureVerifier`, `JwtTokenService`, `PpdbCryptoHelper`, `CsvExporter`, `LikeEscapeHelper`, and `DateHelper` signatures match across all consuming tasks.
- **Review Focus:** All 5 high-risk PHP/Laravel-vs-Node/Postgres failure modes are pinned with explicit tests in their owning tasks.
