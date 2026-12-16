# Design Specification: Laravel (PHP) + PostgreSQL Backend Alternative

**Date:** 2026-12-16  
**Target Directory:** `d:\ProjectPortofolio\kindergarten-website\laravel-backend`  
**Reference Implementation:** `d:\ProjectPortofolio\kindergarten-website\backend` (Node.js / Express + PostgreSQL)  
**Status:** Draft (pending builder check & user approval)

---

## 1. Intent & Why

Build a standalone **Laravel (PHP) + PostgreSQL** backend alternative inside `kindergarten-website/laravel-backend` for the Bustanul Athfal 'Aisyiyah Pacitan website (`kindergarten-website`), which currently runs on Node.js/Express.

The Laravel backend must be **100% API-compatible and database-compatible** with the existing Node.js backend so that:
- The existing static frontend (`index.html`, `admin.html`, `ppdb.html`, `berita.html`, `galeri.html`, `prestasi.html`, `assets/js/*.js`) works immediately against Laravel **without modifying any frontend file**.
- Both backends can point to the exact same PostgreSQL schema (`001`–`006`), admin bcrypt hashes, JWT signing secret, and stored `BYTEA` media/documents.
- The existing Node.js backend (`backend/`) and live production site on Vercel (`aba-pacitan.vercel.app`) remain completely untouched and safe.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
1. **100% REST API parity** across all **50 endpoints** under `/api`: Health (1), Auth (2), Media `BYTEA` (3), Site Content & 9-Tab CMS (22), News (6), Contact + Gmail SMTP Reply (5), and PPDB 2-Stage + Payment Gate + Documents + CSV Export (14). *(Note: exact count = 1 + 2 + 3 + 22 + 6 + 5 + 14 = 53 route handlers — every single route in `backend/src/routes/*.js`.)*
2. **100% PostgreSQL schema parity** with migrations `001_initial_schema.sql` through `006_ppdb_payment_gate.sql`, supporting both fresh database setup (`php artisan migrate --seed`) and attaching directly to an already-migrated PostgreSQL database without errors or destructive changes.
3. **Zero-edit frontend plug-and-play:** Serving the parent folder's allowlisted HTML pages and `/assets/*` via Laravel (`routes/web.php`) so running `php artisan serve` (or a Laragon vhost) opens the complete website and `/admin` dashboard on the same origin.
4. **Idiomatic Laravel structure** (Controllers, FormRequests, Services, Middleware, Eloquent Models + targeted PDO/Query Builder for PostgreSQL-specific primitives) backed by automated PHPUnit Feature tests against PostgreSQL.

### Non-Goals
- Rewriting or converting the frontend HTML/CSS/JS into Blade templates or Inertia/Vue/React.
- Replacing or deprecating the Node.js `backend/` or migrating Vercel production away from Node.js.
- Adding new business features beyond what `backend/` already provides (e.g., WhatsApp gateway, new CMS tabs, role hierarchies beyond `'admin'`).

### Anti-Goals (Failure Conditions Even If Code Runs)
- **Modifying or deleting** anything inside `backend/`, `api/`, `server.js`, `vercel.json`, `scripts/build-static.js`, or any frontend HTML/CSS/JS file.
- **Breaking Vercel deploys** by letting `laravel-backend/` (especially `vendor/`) get uploaded during Vercel builds.
- **JSON contract drift:** returning snake_case keys where the frontend expects camelCase, returning Laravel's default `{ message, errors: { field: [...] } }` validation shape instead of `{ success: false, message, errors: [{ field, message }] }`, or returning `422` where Express returns `400`.
- **Weakening security invariants:** bypassing PPDB Stage 2 server-side payment gate verification (`approvalToken` + `status === 'disetujui'`), skipping magic-byte + extension + client MIME triple-checks, or allowing deletion of referenced `media_assets` or the last active hero slide.

---

## 3. Environment & Hard Constraints

- **Verified Local Runtime:** PHP **8.2.35** (NTS, Laragon), Composer **2.10.3**, enabled extensions: `pdo_pgsql`, `pgsql`, `PDO`, `openssl`, `mbstring`, `fileinfo`, `curl`, `json`, `tokenizer`, `xml`, `ctype`.
- **Verified Local Database:** PostgreSQL 17 (`postgresql-x64-17`) running on `localhost:5434` (configured via `DATABASE_URL` / `DATABASE_URL_TEST`, compatible with Supabase Postgres + `DB_SSL=true`).
- **Laravel Version (Builder Call):** **Laravel 11.x** (`^11.0`) — natively supports PHP 8.2, clean streamlined middleware/exception setup in `bootstrap/app.php`, long-term stability.
- **Vercel Safety:** Add `laravel-backend/` to `kindergarten-website/.vercelignore` (the only file outside `laravel-backend/` that may be touched, strictly to protect Vercel deploys). `laravel-backend/.gitignore` will ignore `vendor/`, `.env`, storage logs/caches, etc.
- **Same-Origin Frontend Constraint:** `assets/js/api.js` unconditionally prefixes all requests with relative `/api/...` and sends `credentials: 'same-origin'`, while CSP enforces `connect-src 'self'`. Serving the parent static files from Laravel eliminates any need to touch frontend code.

---

## 4. Approaches Considered & Chosen Decision

| Approach | Summary | Trade-Offs | Decision |
|---|---|---|---|
| **Option 1: Laravel Standalone + Hybrid Eloquent & PDO/Query Builder** | Laravel 11 with idiomatic Controllers, FormRequests, Services, Middleware, and Eloquent Models for standard tables, plus PDO/Query Builder specifically for PG `BYTEA`, `TEXT[]`, `nextval()` sequences, advisory locks, and atomic `rate_limit_counters`. Includes same-origin static frontend bridge in `routes/web.php`. | Slightly more files than raw SQL porting, but clean idiomatic Laravel architecture with zero ORM casting pitfalls and immediate plug-and-play with existing frontend. | **Chosen by User** |
| **Option 2: Laravel Standalone + Pure Repository/Query Builder** | Same static bridge, but all queries written as raw SQL repositories mirroring Node.js 1:1 with no Eloquent Models. | Faster 1:1 port, but feels like Express translated to PHP rather than idiomatic Laravel. | Rejected |
| **Option 3: Laravel API-Only (No Static Bridge)** | Only exposes `/api/*`; requires external Nginx/Apache reverse proxy or editing frontend `api.js`. | Strict separation, but breaks zero-config `php artisan serve` usability or risks touching frontend files. | Rejected |

---

## 5. High-Level Architecture & Folder Layout

Inside `d:\ProjectPortofolio\kindergarten-website\laravel-backend\`:

```text
laravel-backend/
├── app/
│   ├── Exceptions/
│   │   └── ApiException.php            # Mirrors AppError(statusCode, message, errors[])
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── StaticFrontendController.php   # Serves ../<allowed>.html & ../assets/*
│   │   │   └── Api/
│   │   │       ├── HealthController.php
│   │   │       ├── AuthController.php
│   │   │       ├── MediaController.php
│   │   │       ├── SiteContentController.php
│   │   │       ├── NewsController.php
│   │   │       ├── ContactController.php
│   │   │       └── PpdbController.php
│   │   ├── Middleware/
│   │   │   ├── SecurityHeadersMiddleware.php  # CSP, X-Content-Type-Options, X-Frame-Options, CORP, Referrer-Policy
│   │   │   ├── CorsPolicyMiddleware.php       # Same-origin + CORS_ORIGINS whitelist, 403 on blocked origin
│   │   │   ├── JwtAuthenticateMiddleware.php  # HS256 verify + live DB reload + role check
│   │   │   └── PostgresRateLimitMiddleware.php # Shared rate_limit_counters table (5 limiters)
│   │   └── Requests/                          # FormRequests with exact Express validation & Indonesian messages
│   │       ├── BaseApiRequest.php             # Overrides failedValidation() -> HTTP 400 + [{field, message}]
│   │       ├── Auth/
│   │       ├── Contact/
│   │       ├── News/
│   │       ├── Ppdb/
│   │       └── SiteContent/
│   ├── Models/                                # Eloquent Models for standard relational tables
│   │   ├── Admin.php
│   │   ├── ContactMessage.php
│   │   ├── GalleryItem.php
│   │   ├── HeroSlide.php
│   │   ├── MediaAsset.php                     # Metadata model; file_data BYTEA handled via PDO
│   │   ├── NewsArticle.php
│   │   ├── PpdbDiseaseHistory.php
│   │   ├── PpdbDocument.php                   # Metadata model; file_data BYTEA handled via PDO
│   │   ├── PpdbFamilyHealth.php
│   │   ├── PpdbParent.php
│   │   ├── PpdbPaymentSubmission.php
│   │   ├── PpdbRegistration.php
│   │   ├── SchoolAchievement.php
│   │   ├── SchoolFacility.php
│   │   └── SiteSetting.php
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── ContactService.php
│   │   ├── MediaService.php
│   │   ├── NewsService.php
│   │   ├── PpdbService.php
│   │   ├── SiteContentService.php
│   │   └── Support/
│   │       ├── ApiResponse.php                # sendSuccess / sendError exact envelopes
│   │       ├── CsvExporter.php                # UTF-8 BOM, CRLF, formula sanitization, 51 cols
│   │       ├── FileSignatureVerifier.php      # Magic bytes + ext + client MIME + filename sanitizer
│   │       ├── InitialSiteContent.php         # Exact INITIAL_* fallback constants from run-seed.js
│   │       ├── JwtTokenService.php            # firebase/php-jwt HS256 sign/verify + expiresIn parser
│   │       ├── MediaReferenceService.php      # 6-table reference count & orphan BYTEA cleanup
│   │       ├── PgArrayHelper.php              # PostgreSQL TEXT[] encode/decode
│   │       ├── PgByteaHelper.php              # PDO::PARAM_LOB write & stream/hex read for BYTEA
│   │       └── PpdbCryptoHelper.php           # uploadToken, accessToken, HMAC approvalToken, timingSafe phone match
├── config/
│   ├── aba.php                                # Reads DATABASE_URL, JWT_SECRET, JWT_EXPIRES_IN, CORS_ORIGINS, SMTP_*, RATE_LIMIT_DISABLED, FRONTEND_ROOT
│   └── database.php                           # Configured for pgsql supporting DATABASE_URL + DB_SSL
├── database/
│   ├── migrations/                            # 6 idempotent migrations matching 001..006 SQL verbatim
│   └── seeders/
│       └── DatabaseSeeder.php                 # Mirrors backend/seeds/run-seed.js
├── routes/
│   ├── api.php                                # All 53 API endpoints under /api
│   └── web.php                                # Static HTML allowlist + /admin + /assets/*
└── tests/
    └── Feature/                               # PHPUnit integration tests against PostgreSQL test DB
```

### Dependencies
- `laravel/framework: ^11.0`
- `firebase/php-jwt: ^6.10` (HS256 JWT signing & verification with exact `{ sub, role, username, iat, exp }` claims — 100% cross-compatible with Node's `jsonwebtoken`)
- Built-in Symfony Mailer (via Laravel `Mail` / `Symfony\Component\Mailer`) configured from `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_NAME`.
- Built-in PHP `password_verify` / `password_hash(PASSWORD_BCRYPT, ['cost' => 12])` — 100% cross-compatible with Node's `bcryptjs` (`$2a$` / `$2b$` / `$2y$`).

---

## 6. Global Cross-Cutting Contracts

### 6.1 JSON Response Envelopes
- **Success:**
  ```json
  { "success": true, "message": "...", "data": "...", "meta": "..." }
  ```
  `data` and `meta` keys are **omitted** (not `null`) when not provided.
- **Error:**
  ```json
  { "success": false, "message": "...", "errors": [{ "field": "path.to.field", "message": "..." }] }
  ```
  `errors` is omitted unless it is a non-empty array.

### 6.2 Exception & Validation Normalization (`bootstrap/app.php` + `BaseApiRequest`)
- Validation errors return **HTTP `400`** (NOT Laravel's default `422`), `message: "Data yang dikirim tidak valid."`, `errors: [{ field, message }]`.
- Malformed JSON body → `400` `"Format JSON pada request tidak valid."`.
- Payload `> 512kb` on JSON/urlencoded routes → `413` `"Ukuran payload melebihi batas maksimal yang diizinkan."` (multipart uploads enforce `2 MB` separately).
- Unknown `/api` or `/api/*` routes → `404` `{ "success": false, "message": "Endpoint API tidak ditemukan." }`.
- PostgreSQL `QueryException` SQLSTATE mapping:
  - `22P02` → `400` `"Format parameter atau identifier tidak valid."`
  - `23505` → `409` `"Data yang dikirim sudah terdaftar atau bentrok dengan data yang ada."`
  - `23503` → `400` `"Referensi data terkait tidak ditemukan atau tidak valid."`
- Fallback 500 → `500` `"Terjadi kesalahan internal pada server. Silakan coba beberapa saat lagi."` (never leaks stack traces in JSON).

### 6.3 Security Headers, CORS & Static Frontend Bridge
- **Security Headers (`SecurityHeadersMiddleware`):** Mirrors `helmet` in `app.js`:
  - `Content-Security-Policy`: `default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; frame-src 'self' blob: https://www.google.com https://maps.google.com; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'`
  - `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Cross-Origin-Resource-Policy: same-origin` (remove `X-Powered-By`).
- **CORS (`CorsPolicyMiddleware`):** Allows requests with no `Origin`, same-origin (`$request->getSchemeAndHttpHost()`), or listed in `CORS_ORIGINS`. Allowed methods: `GET, POST, PUT, PATCH, DELETE, OPTIONS`; allowed headers: `Content-Type, Authorization, X-Requested-With, x-test-enforce-rate-limit`; `Access-Control-Allow-Credentials: true`. Disallowed `Origin` → `403` `"Origin tidak diizinkan oleh kebijakan CORS."`.
- **Static Bridge (`routes/web.php` → `StaticFrontendController`):**
  - Resolves parent directory (`base_path('..')`, overridable via `FRONTEND_ROOT` env).
  - Serves exact allowlist matching `server.js`: `/` → `index.html`, `/index.html`, `/profil.html`, `/akademik.html`, `/prestasi.html`, `/ppdb.html`, `/galeri.html`, `/berita.html`, `/detail-berita.html`, `/faq.html`, `/design-system.html`, `/admin.html`, and `/admin` / `/admin/` → `admin.html` with `X-Robots-Tag: noindex, nofollow`.
  - Serves `/assets/{path}` safely (canonical `realpath` confinement inside `<FRONTEND_ROOT>/assets`, rejects dotfiles and directory traversal `..`, returns proper MIME types for `.js`, `.css`, `.svg`, `.png`, `.jpg`, `.webp`, `.woff2`, etc.).
  - Unmatched non-API paths return `404` `text/plain; charset=utf-8` `"Halaman tidak ditemukan."`.

### 6.4 PostgreSQL Rate Limiting (`PostgresRateLimitMiddleware`)
Uses the shared `rate_limit_counters` table with atomic `INSERT ... ON CONFLICT (bucket_key) DO UPDATE ... RETURNING hits, reset_at` and opportunistic expired cleanup (throttled ~60s):
- Bucket key: `"{prefix}:{ip}"` (hashed with SHA-256 to `"{prefix}:h:{hash}"` if length > 200).
- Respects `RATE_LIMIT_DISABLED` (defaults to `true` in `testing` env) and override header `x-test-enforce-rate-limit: 1` (uses `maxTestEnforced = 3`).
- Emits `RateLimit` / `RateLimit-Policy` headers; on exceed returns `429` with exact Indonesian error messages:
  1. `login`: 15 min, max 15 (test: 3)
  2. `public-write`: 60 min, max 20 (test: 3)
  3. `upload`: 60 min, max 30 (test: 3)
  4. `admin-cms`: 15 min, max 120 (test: 3)
  5. `payment-status`: 15 min, max 120 (test: 3)

---

## 7. Complete Endpoint & Module Parity Specification

### 7.1 Health (1 endpoint)
- `GET /api/health`: Runs `SELECT 1 AS ok`. Returns `200`, `message: "Layanan berjalan dengan baik."`, `data: { status: "ok", database: "connected", timestamp: <ISO-8601> }`.

### 7.2 Auth (2 endpoints)
- `POST /api/auth/login` (`login` limiter):
  - Body: `identifier` (trimmed 3..120), `password` (untrimmed 1..128).
  - Case-insensitive lookup on `username` or `email`. If missing, still executes `password_verify($password, DUMMY_BCRYPT_HASH)` to prevent timing attacks, returning `401` `"Username/email atau password salah."`.
  - Signs JWT (`HS256`, `{ sub: admin.id, role: admin.role, username: admin.username }`, TTL from `JWT_EXPIRES_IN`, default `'8h'`, supporting `s`/`m`/`h`/`d` or numeric seconds).
  - Returns `200`, `data: { token, expiresIn, admin: { id, username, email, fullName, role } }`.
- `GET /api/auth/me` (JWT `admin`):
  - Middleware verifies `Bearer <token>` (`HS256`), validates UUID `sub`, reloads admin from `admins` on **every** request (blocks deleted accounts), checks `role === 'admin'`.
  - Returns `200`, `data: { admin: { id, username, email, fullName, role } }`.

### 7.3 Media `BYTEA` (3 endpoints)
- `GET /api/media/{id}` (Public, UUID param):
  - Streams `media_assets.file_data` via PDO `BYTEA`.
  - Headers: `Content-Type`, `Content-Length`, strong quoted `ETag: "<sha256>"`, `Cache-Control: public, max-age=31536000, immutable`, `X-Content-Type-Options: nosniff`, `Cross-Origin-Resource-Policy: same-origin`.
  - Supports `If-None-Match` list matching → `304 Not Modified`. Missing → `404`.
- `POST /api/admin/media` (JWT `admin`, `admin-cms` limiter):
  - Multipart field `file`, max 2 MB (`413`), missing/empty (`400`), triple-check (extension + client MIME + magic bytes) for JPG (`FF D8 FF`), PNG (`89 50 4E 47 0D 0A 1A 0A`), WebP (`RIFF....WEBP`) → else `415`.
  - Sanitizes `originalName`, computes SHA-256, stores `BYTEA` via `PDO::PARAM_LOB`.
  - Returns `201`, `data: { id, url: "/api/media/<id>", originalName, mimeType, sizeBytes, sha256Checksum, createdAt }`.
- `DELETE /api/admin/media/{id}` (JWT `admin`, `admin-cms` limiter):
  - Checks existence (`404`). Counts references across all **6 tables** (`hero_slides`, `school_facilities`, `gallery_items`, `school_achievements`, `site_settings`, `news_articles`). If referenced → `409`; else deletes and returns `200`, `data: { id, deleted: true }`.

### 7.4 Site Content & 9-Tab CMS (22 endpoints)
- **Public (all set `Cache-Control: no-cache`):**
  1. `GET /api/site-content` → `data: { hero, heroSlides, principalGreeting, hallwayInfo, aboutSchool, featuredPrograms, teachersTeam, facilities, homeActivities (max 5 active & showOnHome), achievements }`. Missing `site_settings` keys shallow-merge with `INITIAL_*` defaults from `run-seed.js`.
  2. `GET /api/gallery?category=` → Normalizes category slug (`'semua'` = unfiltered); returns active `GalleryItem[]` ordered `sort_order ASC, id ASC`.
  3. `GET /api/achievements` → Returns active `Achievement[]` ordered `achievement_year DESC, sort_order ASC, id DESC`.
- **Admin Read:**
  4. `GET /api/admin/site-content` → Same 6 settings + ALL rows (`heroSlides`, `facilities`, `galleryItems`, `achievements`) + nested `data.meta = { homeActivitiesCount, maxHomeActivities: 5 }`.
- **Admin Settings (6 `PUT` endpoints, `admin-cms` limiter):**
  5. `PUT /api/admin/site-content/hero` (`hero_content`)
  6. `PUT /api/admin/site-content/principal` (`principal_greeting` + `photoMediaId` tracking & old media cleanup)
  7. `PUT /api/admin/site-content/hallway` (`hallway_info` + `photoMediaId` tracking & `rooms[1..12]`)
  8. `PUT /api/admin/site-content/about` (`about_school` + `primaryPhotoMediaId`/`secondaryPhotoMediaId` tracking & `highlights[1..5]`)
  9. `PUT /api/admin/site-content/featured-programs` (`featured_programs` + `programs[1..4]` with per-item `imageMediaId` & `theme ∈ {sage, peach, sun}`)
  10. `PUT /api/admin/site-content/teachers` (`teachers_team` + `teachers[1..16]` with per-item `photoMediaId`)
- **Admin Collections (12 CRUD endpoints, `admin-cms` limiter):**
  11–13. `POST / PUT /{id} / DELETE /{id}` `/api/admin/site-content/hero-slides` — Transactional guard (`FOR UPDATE`): cannot deactivate or delete the last active slide (`400`).
  14–16. `POST / PUT /{id} / DELETE /{id}` `/api/admin/site-content/facilities` — `placeholderIcon ∈ {trees, school, book-open, sparkles, building-2, sun, heart}`.
  17–19. `POST / PUT /{id} / DELETE /{id}` `/api/admin/site-content/gallery` — Dynamic custom category slug (`^[a-z0-9]+(?:-[a-z0-9]+)*$`, disallows `'semua'`/`'home'`), advisory lock `pg_advisory_xact_lock(hashtext('cms_gallery_home'))`, max 5 active `showOnHome` (`400`), `!isActive` forces `showOnHome=false & isHomeFeatured=false`, `isHomeFeatured=true` forces `showOnHome=true` and unsets previous featured row before write.
  20–22. `POST / PUT /{id} / DELETE /{id}` `/api/admin/site-content/achievements` — `achievementYear` regex `^\d{4}(?:\/\d{4})?$`.
- **Shared Media Verification:** Every `/api/media/<uuid>` URL written in CMS must exist in `media_assets` (`400` `"Foto yang dipilih tidak ditemukan di penyimpanan media."`). URLs must match `SAFE_IMAGE_URL_REGEX` and never contain `..`. Replaced or deleted media IDs are garbage-collected via `MediaReferenceService::deleteMediaIfUnreferenced` inside the same transaction.

### 7.5 News (6 endpoints)
- `GET /api/news`: Public published articles (`category`, `search`, `page=1`, `limit=4 (1..50)`, `includeFeatured=false`). When `includeFeatured=true`, adds `meta.featured`.
- `GET /api/news/{slug}`: Published article + `related` (up to 3 other published articles). Missing/draft → `404`.
- `GET /api/admin/news`: Admin list (`category`, `status ∈ {published, draft}`, `search` across 5 fields, `page=1`, `limit=10 (1..100)`), includes `authorId`.
- `POST /api/admin/news`: Auto-slugifies title (max 165 chars + `-2`, `-3` collision suffix under `news_slug:<base>` advisory lock; explicit duplicate slug → `409`), default `chipClass` from `CATEGORY_CHIP_MAP` (`Kegiatan→chip-sage`, `Pengumuman→chip-sun`, `Parenting→chip-peach`, `Prestasi→chip-sun`), default `publishedDate` = today in `Asia/Jakarta`, clears other `is_featured` if `isFeatured=true`, stores `paragraphs` as PostgreSQL `TEXT[]`.
- `PUT /api/admin/news/{id}`: Partial update (at least 1 field required), duplicate slug → `409`, cleans unreferenced old media if `imageUrl` changed.
- `DELETE /api/admin/news/{id}`: Deletes article and cleans unreferenced media.

### 7.6 Contact & Gmail SMTP Reply (5 endpoints)
- `POST /api/contacts` (`public-write` limiter): Saves contact with default `topic = 'Lainnya'`, `status = 'belum_dibaca'`. Returns `201`.
- `GET /api/admin/contacts`: Filtered pagination (`status`, `search`, `page=1`, `limit=10 (1..100)`) + unfiltered `meta.summary: { total, belum_dibaca, sudah_dibaca, ditindaklanjuti }` (exact snake_case keys).
- `PATCH /api/admin/contacts/{id}`: Updates `status ∈ {belum_dibaca, sudah_dibaca, ditindaklanjuti}`.
- `POST /api/admin/contacts/{id}/reply`: Validates `senderContact` is a valid email (`400` if phone/WA), checks `SMTP_USER` & `SMTP_PASS` configured (`503` if missing), sends both text and HTML reply email (matching exact template & HTML escaping) via Gmail SMTP (`502` on SMTP failure), updates status to `'ditindaklanjuti'`, returns `200` with `{ contact, emailSentTo, subject, messageId }`.
- `DELETE /api/admin/contacts/{id}`: Deletes message (`404` if missing), returns `{ id }`.

### 7.7 PPDB 2-Stage + Payment Gate + Documents + CSV Export (14 endpoints)
- **Public (5 endpoints):**
  1. `POST /api/ppdb/uploads` (`upload` limiter): Uploads `akta`, `kk`, `foto` (PDF/JPG/PNG/WebP ≤ 2MB) or `bukti_bayar` (JPG/PNG/WebP **images only** ≤ 2MB) with magic-byte + ext + MIME triple-check. Acquires `ppdb_orphan_upload_quota` advisory lock, purges unclaimed non-submission orphans > 2h (or > 15m if quota 50 files / 50MB hit, else `503`), stores `BYTEA` + SHA-256 `upload_token_hash`, returns `201` with 64-hex `uploadToken`.
  2. `POST /api/ppdb/payment-submissions` (`public-write` limiter): Stage 1 payment submission. Locks `bukti_bayar` doc `FOR UPDATE`, verifies docType + `uploadToken` (timing-safe) + unclaimed, generates `PAY-2026-XXXX` (`ppdb_pay_seq`), stores SHA-256 `access_token_hash`, returns `201` with `accessToken`.
  3. `POST /api/ppdb/payment-submissions/status` (`payment-status` limiter): Checks status by (`paymentCode` + `accessToken|noWhatsapp`) OR (`noWhatsapp` + `namaAnak`, exact then substring ≥ 3 chars across latest 20). Returns uniform `404` on mismatch. Returns deterministic HMAC-SHA256 `approvalToken` (`HMAC(JWT_SECRET, "ppdb-pay-acc:{id}:{UPPER(paymentCode)}:{proofDocumentId}")`) **only** when `status === 'disetujui' && registration_id === null`.
  4. `POST /api/ppdb/registrations` (`public-write` limiter): Dual-mode dispatch:
     - **`ringkas` mode** (4 core fields + optional `buktiBayar`): Generates `ABA-2026-XXXX` (`ppdb_reg_seq`), saves registration, links optional `buktiBayar`.
     - **`lengkap` mode** (Stage 2): Strictly server-locked behind `paymentSubmission { id, paymentCode, approvalToken }` (`FOR UPDATE`, verifies `status === 'disetujui'`, unused, valid HMAC `approvalToken`), verifies NIK uniqueness against already-`'diterima'` students under `ppdb_nik:<nik>:<year>` advisory lock (`409`), locks claimed docs + proof doc sorted by UUID (`FOR UPDATE`), inserts `ppdb_registrations`, `ppdb_parents`, `ppdb_family_health` (`imunisasi TEXT[]`), `ppdb_disease_histories`, links all docs & sets `ppdb_payment_submissions.registration_id`.
  5. `POST /api/ppdb/payment-proof` (`public-write` limiter): Attaches `bukti_bayar` to an existing registration matched by `regCode` + timing-safe normalized phone (`404` on mismatch).
- **Admin (9 endpoints, JWT `admin`):**
  6. `GET /api/admin/ppdb/payments`: Paginated list ordered `menunggu → disetujui → ditolak, created_at DESC`, with unfiltered `meta.summary: { total, menunggu, disetujui, ditolak }`.
  7. `PATCH /api/admin/ppdb/payments/{id}`: Reviews payment (`menunggu|disetujui|ditolak` + optional `adminNotes`). Blocks reverting from `disetujui` if `registration_id !== null` (`409`).
  8. `DELETE /api/admin/ppdb/payments/{id}`: Blocks if `registration_id !== null` (`409`); deletes submission + orphan proof document.
  9. `GET /api/admin/ppdb`: Paginated list (`search`, `status`, `kelompok`, `program`, `sortBy`, `sortOrder`) + `hasDuplicateNik`, `documentCount`, `hasPaymentProof`, unfiltered `meta.summary: { total, baru, verifikasi, diterima, ditolak }`.
  10. `GET /api/admin/ppdb/export`: Exact 51-column CSV with UTF-8 BOM (`\uFEFF`), CRLF (`\r\n`), unconditional double-quoting, formula injection prefix neutralization (`^[=+\-@\t\r]` on raw and trimmed value), `Content-Disposition: attachment; filename="rekap-ppdb-2026-2027.csv"`, `Cache-Control: private, no-store`.
  11. `GET /api/admin/ppdb/documents/{docId}`: Binary `BYTEA` stream, `inline` when `?download=0` else `attachment`, RFC 5987 `Content-Disposition`, `Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`.
  12. `GET /api/admin/ppdb/{id}`: Full detail `{ registration, parents: { ayah, ibu, wali }, familyHealth, diseaseHistories, documents }`.
  13. `PATCH /api/admin/ppdb/{id}`: Updates status/notes; enforces NIK duplicate-accepted advisory lock check (`409`) when setting `status = 'diterima'`.
  14. `DELETE /api/admin/ppdb/{id}`: Breaks circular FK (`payment_submission_id = NULL`), deletes linked `ppdb_payment_submissions` row, then cascades `ppdb_registrations` delete.

---

## 8. Database Migrations, Seeds & Configuration

- **Environment Mapping (`.env.example` in `laravel-backend/`):**
  Supports standard Laravel `DB_*` variables **AND** transparently parses `DATABASE_URL` + `DB_SSL` (matching the root `.env` convention) so connecting to local PostgreSQL (`localhost:5434/kindergarten_aba`) or Supabase requires minimal config. Includes `JWT_SECRET`, `JWT_EXPIRES_IN`, `CORS_ORIGINS`, `RATE_LIMIT_DISABLED`, `SMTP_*`, and `ADMIN_INITIAL_*`.
- **Idempotent Migrations (`database/migrations/`):**
  6 ordered migration classes corresponding 1:1 with `backend/migrations/001`–`006`, executing idempotent PostgreSQL DDL (`CREATE TABLE IF NOT EXISTS`, `CREATE SEQUENCE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`, `DROP CONSTRAINT IF EXISTS`, `ON CONFLICT DO NOTHING`) so running `php artisan migrate` succeeds both on an empty database and on a database previously migrated by Node.js.
- **Database Seeder (`DatabaseSeeder`):**
  Mirrors `backend/seeds/run-seed.js` idempotently: seeds 6 `site_settings` (`ON CONFLICT DO NOTHING`), 4 `hero_slides` / 4 `school_facilities` / 13 `gallery_items` (only when table empty), 9 `news_articles` (`ON CONFLICT (slug) DO NOTHING`), keeps `school_achievements` empty by default, and upserts initial admin from `ADMIN_INITIAL_*` (bcrypt cost 12, skipping placeholder `ganti_*` passwords).

---

## 9. Verification Strategy

1. **Automated PHPUnit Feature Test Suite (`php artisan test`):**
   Runs against `kindergarten_aba_test` (PostgreSQL 17 on port 5434), mirroring the 7 Express test suites:
   - `HealthAndSecurityTest` (health, 404 envelope, CORS allow/deny, security headers, rate-limit enforcement via `x-test-enforce-rate-limit: 1`, static HTML + `/admin` `X-Robots-Tag` + asset traversal block)
   - `AuthTest` (login by username/email, wrong password, `/me`, expired/invalid JWT, deleted admin rejection, Node.js `$2a$` bcrypt hash compatibility)
   - `MediaTest` (upload JPG/PNG/WebP, magic-byte spoof rejection `415`, `>2MB` `413`, public serve + `ETag` + `304`, delete referenced `409` vs unreferenced `200`)
   - `SiteContentCmsTest` (public/admin site-content defaults & overrides, all 9 tabs, last-slide protection, gallery custom categories + max-5 home + single `isHomeFeatured`, orphan media auto-cleanup, achievements CRUD)
   - `NewsTest` (public list/filter/featured/slug/related, admin CRUD, auto-slug collision, `chipClass` default, `isFeatured` exclusivity)
   - `ContactTest` (public submit, admin list + snake_case summary, status update, email reply with faked mailer + `400` on non-email + `503` when SMTP unconfigured, delete)
   - `PpdbTest` (uploads + `bukti_bayar` image-only + orphan quota, Stage 1 payment submission + status polling + `approvalToken` gating, Stage 2 `lengkap` & `ringkas` registration, duplicate NIK `diterima` lock, `payment-proof` attach, admin review/delete guards, binary document serve `inline`/`attachment`, 51-column CSV export with BOM & formula escaping)
2. **Live Smoke Test:** Run `php artisan serve` against local PostgreSQL and verify `GET /`, `GET /admin`, `GET /api/health`, `GET /api/site-content`, `GET /api/news`, `GET /api/gallery`, `GET /api/achievements` serve cleanly with zero errors.
3. **Non-Regression Guard:** Verify `git status` shows ZERO changes inside `backend/`, `api/`, `assets/`, `*.html`, `server.js`, or `vercel.json` (only `laravel-backend/`, `docs/superpowers/specs/...`, and `.vercelignore`).

---

## 10. What's Left to the Builder

- Choice of internal helper organization, Eloquent attribute accessors vs explicit serializer methods (provided output JSON keys and types match Section 7 byte-for-byte).
- Exact PHPUnit helper/trait structure for seeding/truncating PostgreSQL test tables between tests.
- Whether `ensurePaymentGateSchema()` self-healing check is implemented as a lightweight cached guard in `PpdbService` or solely via migrations (having the lightweight cached check is recommended when attaching to older DB snapshots).
- Laravel cache/session/queue driver defaults in `.env.example` (recommend `file`/`array`/`sync` so zero extra services like Redis are required locally).
