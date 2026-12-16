# Backend Node.js, Express.js & PostgreSQL Murni Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a complete Node.js + Express.js + pure PostgreSQL (`pg`) REST API backend, connect the existing public frontend pages (`ppdb.html`, `berita.html`, `detail-berita.html`, `index.html`) without visual redesign, add `/admin.html`, prepare Vercel Functions serverless deployment, and verify every feature against real local PostgreSQL 17.

**Architecture:** Unified Project (Pendekatan A) inside `kindergarten-website/` keeping all 9 public HTML pages and `assets/` at project root while placing modular Express layers under `backend/src/`. Local development runs `server.js` (serving static root + `/api/*`), whereas Vercel Serverless uses `api/index.js` exporting the Express `app` without `listen()`, paired with `vercel.json` rewriting `/api/(.*)` to `/api/index.js`. All DB access uses parameterized native PostgreSQL queries over a serverless-safe singleton `pg.Pool` so future migration to Supabase PostgreSQL requires only env changes (`DATABASE_URL`, `DB_SSL`).

**Tech Stack:** Node.js `>=20` (CommonJS for frictionless Express + Vercel Functions + Vitest compatibility), Express.js, PostgreSQL 17 (`pg`), `jsonwebtoken`, `bcryptjs`, `zod`, `dotenv`, `helmet`, `cors`, `express-rate-limit`, `multer` (`memoryStorage`), Vitest + Supertest, Playwright (frontend integration check).

**Spec:** [2026-12-04-backend-postgresql-design.md](file:///d:/ProjectPortofolio/kindergarten-website/docs/superpowers/specs/2026-12-04-backend-postgresql-design.md)

## Global Constraints

- Pure PostgreSQL only: zero `@supabase/supabase-js`, zero Supabase Auth/Storage, zero `@vercel/postgres`, zero non-standard PostgreSQL extensions.
- Standard PostgreSQL 13+ SQL (`gen_random_uuid()`, `BIGINT GENERATED ALWAYS AS IDENTITY`, `TIMESTAMPTZ`, `TEXT[]`, `BYTEA`) via `DATABASE_URL`; every SQL query must be 100% parameterized (`$1, $2, ...`).
- Never hardcode credentials, weak default admin passwords, or fake secrets in source files or `.env.example`; never commit `.env`.
- Vercel Hobby compatibility: max `4.5 MB` body per request/response -> sequential single-file upload (`POST /api/ppdb/uploads`, max `2 MB`, `multer.memoryStorage()`, no disk writes); serverless entry `api/index.js` exports `app` without calling `app.listen()`.
- Frontend public pages (`index.html`, `profil.html`, `akademik.html`, `ppdb.html`, `galeri.html`, `berita.html`, `detail-berita.html`, `faq.html`, `design-system.html`): keep framework (HTML5 + CSS3 + Tailwind Play CDN + Vanilla JS), colors, fonts, spacing, layout, responsiveness, print PDF, CSV export, and WhatsApp flows intact.
- UI & copy quality: zero em dash characters (U+2014) in code/copy/docs, interactive tap targets at least `44x44px` at `375px` viewport, strictly one `<h1>` per page with no skipped heading levels, no invented bank account numbers.
- Note on repository state: `d:/ProjectPortofolio/kindergarten-website/` is not a git repository (`.git` absent); each task ends with its own automated verification command instead of `git commit`.

## Review Focus

1. **Cross-type, hijacked, or reused PPDB file claims:** Submitting `POST /api/ppdb/registrations` with a valid document `id` whose `uploadToken` is wrong, whose `doc_type` does not match the slot (`foto` passed as `akta`), or that is already linked to another registration must fail (`400`/`403`/`409`) and roll back the entire transaction without creating an orphan registration row. (Pinned in Task 6.)
2. **CSV Formula Injection in Admin Export (`GET /api/admin/ppdb/export`):** Parent-supplied fields beginning with `=`, `+`, `-`, `@`, `\t`, or `\r` must be neutralized before RFC-4180 quoting so TU spreadsheets cannot execute formulas when opened in Excel/Sheets. (Pinned in Task 1 & Task 6.)
3. **XSS via API-supplied text or `javascript:` URLs in Frontend DOM:** HTML payloads inside article titles/excerpts/paragraphs or `image_url: "javascript:alert(1)"` must be rejected by backend validator (for invalid URL schemes) and escaped before DOM insertion on `berita.html`, `detail-berita.html`, `index.html`, and `admin.html`. (Pinned in Task 5 & Task 7.)
4. **Sequential Upload Failure & Retry Resilience on `ppdb.html`:** If `akta` succeeds and `kk` fails (`415` or network error) or `POST /api/ppdb/registrations` returns `409`/`400`, `#ppdb-submit-btn` must unlock, localStorage draft must stay intact, backend field errors must map to existing `.form-error` elements, and re-submitting must succeed cleanly without reloading. (Pinned in Task 7.)
5. **Expired or Revoked Admin JWT (`401` handling):** A structurally valid, correctly signed JWT whose `admins` row was deleted must be rejected with `401` by `authenticate`, and any `401` response in `admin.html` must clear `sessionStorage`, return to the Login screen, and show a session-expired Indonesian notice. (Pinned in Task 3 & Task 8.)

## File Map

- **Root config & entry points:** `package.json`, `.env.example`, `.gitignore`, `vitest.config.js`, `vercel.json`, `api/index.js`, `server.js`, `README.md`
- **Backend config & utils:** `backend/src/config/env.js`, `backend/src/config/database.js`, `backend/src/utils/{AppError.js,response.js,asyncHandler.js,csv.js}`
- **Backend migrations & seed:** `backend/migrations/{001_initial_schema.sql,setup-db.js,run-migrations.js}`, `backend/seeds/run-seed.js`
- **Backend middlewares:** `backend/src/middlewares/{error.middleware.js,validate.middleware.js,rateLimit.middleware.js,auth.middleware.js,upload.middleware.js}`
- **Backend domain modules (validators, repositories, services, controllers, routes):** `auth`, `contact`, `news`, `ppdb`, plus `health.controller.js`, `routes/index.js`, `app.js`
- **Backend integration tests (real PostgreSQL):** `backend/tests/helpers/db.helper.js`, `backend/tests/{database,health-security,auth,contact,news,ppdb}.test.js`
- **Frontend integration & Admin UI:** Create `assets/js/api.js`, `admin.html`, `assets/js/admin.js`; Modify `assets/js/forms.js`, `assets/js/news.js`, `index.html`, `ppdb.html`, `berita.html`, `detail-berita.html`

---

### Task 1: Project Scaffolding, Env Config, PostgreSQL Pool, Migration & Utilities

**Files:**
- Create: `package.json`
- Create: `.env.example`
- Modify: `.gitignore`
- Create: `vitest.config.js`
- Create: `vercel.json`
- Create: `backend/src/config/env.js`
- Create: `backend/src/config/database.js`
- Create: `backend/src/utils/AppError.js`
- Create: `backend/src/utils/response.js`
- Create: `backend/src/utils/asyncHandler.js`
- Create: `backend/src/utils/csv.js`
- Create: `backend/migrations/001_initial_schema.sql`
- Create: `backend/migrations/setup-db.js`
- Create: `backend/migrations/run-migrations.js`
- Create: `backend/seeds/run-seed.js`
- Test: `backend/tests/helpers/db.helper.js`
- Test: `backend/tests/database.test.js`

**Interfaces:**
- Consumes: Local PostgreSQL 17 service on port `5434` via `.env` (`DATABASE_URL`, `DATABASE_URL_TEST`).
- Produces:
  - `backend/src/config/env.js`: `loadEnv(sourceEnv?) -> { nodeEnv, port, databaseUrl, databaseUrlTest, dbSsl, dbPoolMax, jwtSecret, jwtExpiresIn, corsOrigins, rateLimitDisabled }`
  - `backend/src/config/database.js`: `getPool() -> pg.Pool`, `query(text, params?) -> Promise<pg.QueryResult>`, `withTransaction(fn) -> Promise<T>`, `closePool() -> Promise<void>`, `resolveSslConfig(url, dbSsl) -> false | { rejectUnauthorized: false }`
  - `backend/src/utils/AppError.js`: `class AppError extends Error { constructor(statusCode, message, errors?) }`
  - `backend/src/utils/response.js`: `sendSuccess(res, { statusCode?, message, data?, meta? })`, `sendError(res, { statusCode, message, errors? })`
  - `backend/src/utils/asyncHandler.js`: `asyncHandler(fn) -> ExpressMiddleware`
  - `backend/src/utils/csv.js`: `sanitizeCsvCell(value) -> string`, `buildCsv(headers, rows) -> string` (UTF-8 BOM `\uFEFF`, `\r\n`, formula-injection safe)
  - `backend/migrations/run-migrations.js`: `runMigrations(pool) -> Promise<string[]>`
  - `backend/seeds/run-seed.js`: `seedNewsArticles(pool) -> Promise<number>`, `seedInitialAdmin(pool, adminEnv) -> Promise<boolean>`

- [ ] **Step 1: Initialize root `package.json`, `.env.example`, `.gitignore`, `vitest.config.js`, and `vercel.json`**

Configure `package.json` with `"engines": { "node": ">=20.0.0" }`, scripts (`start`, `dev`, `db:setup`, `db:migrate`, `db:seed`, `test`), dependencies (`express`, `pg`, `bcryptjs`, `jsonwebtoken`, `zod`, `dotenv`, `helmet`, `cors`, `express-rate-limit`, `multer`), and devDependencies (`vitest`, `supertest`).
Set `.gitignore` to ignore `.vercel`, `node_modules/`, `.env`, `.env.*` (with `!.env.example`), `coverage/`, `*.log`.
Set `vercel.json` with `{ "version": 2, "rewrites": [{ "source": "/api/(.*)", "destination": "/api/index.js" }] }`.
Set `.env.example` with placeholders for `NODE_ENV`, `PORT`, `DATABASE_URL` (comment noting local PostgreSQL 17 port `5434` vs standard `5432` and Supabase Postgres compatibility), `DATABASE_URL_TEST`, `DB_SSL`, `DB_POOL_MAX`, `JWT_SECRET`, `JWT_EXPIRES_IN`, `CORS_ORIGINS`, `ADMIN_INITIAL_USERNAME`, `ADMIN_INITIAL_EMAIL`, `ADMIN_INITIAL_PASSWORD`, `ADMIN_INITIAL_NAME` (zero real or weak default passwords).
Set `vitest.config.js` with `pool: 'forks'`, `fileParallelism: false`, `testTimeout: 20000`, `environment: 'node'` so integration tests share the test PostgreSQL DB cleanly without race conditions.

- [ ] **Step 2: Install npm packages**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npm install`
Expected: Exit code `0`, `node_modules/` installed without errors.

- [ ] **Step 3: Write failing tests in `backend/tests/database.test.js` and `backend/tests/helpers/db.helper.js`**

```js
// backend/tests/database.test.js assertions:
// 1. resolveSslConfig('postgresql://u:p@localhost:5434/db', false) === false
// 2. resolveSslConfig('postgresql://u:p@db.example.co:6543/postgres?sslmode=require', false) -> { rejectUnauthorized: false }
// 3. sanitizeCsvCell('=HYPERLINK("http://evil")') starts with "'=" (neutralized) and buildCsv starts with '\uFEFF'
// 4. query('SELECT 1 AS ok') returns rows[0].ok === 1 against real PostgreSQL test DB
// 5. runMigrations(pool) is idempotent (second run returns []) and all 9 tables + sequence ppdb_reg_seq exist in information_schema
// 6. withTransaction rolls back inserted row when callback throws
// 7. seedNewsArticles(pool) inserts 9 published articles idempotently (second call inserts 0, total remains 9)
```

- [ ] **Step 4: Run test to verify it fails**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/database.test.js`
Expected: FAIL with module-not-found errors for `backend/src/config/database.js` and `backend/src/utils/csv.js`.

- [ ] **Step 5: Implement `env.js`, `database.js`, `utils/*`, `001_initial_schema.sql`, `setup-db.js`, `run-migrations.js`, and `run-seed.js`**

- `backend/src/config/env.js`: Loads `.env` via `dotenv`, validates required variables with Zod (`JWT_SECRET` min 32 chars in non-test, `DATABASE_URL` or `DATABASE_URL_TEST` when `NODE_ENV === 'test'`), splits `CORS_ORIGINS` by comma.
- `backend/src/config/database.js`: Stores singleton `pg.Pool` on `globalThis.__ABA_PG_POOL__` keyed by connection string so Vercel warm invocations reuse the pool (`max: env.dbPoolMax`, `idleTimeoutMillis: 10000`, `connectionTimeoutMillis: 10000`, `ssl: resolveSslConfig(...)`). Provides `query`, `withTransaction`, and `closePool`.
- `backend/src/utils/csv.js`: `sanitizeCsvCell(v)` prefixes values whose trimmed or raw first character is `=`, `+`, `-`, `@`, `\t`, or `\r` with `'`, then wraps in RFC-4180 double quotes escaping `"` as `""`. `buildCsv` prepends `\uFEFF` and joins rows with `\r\n`.
- `backend/migrations/001_initial_schema.sql`: Exact 9 tables + `ppdb_reg_seq` + indexes (`idx_ppdb_nik_anak`, `idx_ppdb_status_created`, `idx_ppdb_docs_registration`, `idx_ppdb_docs_orphan`, `idx_news_published_date`, `idx_news_category`, `idx_contact_status_created`) from Spec Section 5.2, using pure PostgreSQL 13+ SQL and zero extensions.
- `backend/migrations/setup-db.js`: Parses `DATABASE_URL` and `DATABASE_URL_TEST`, connects to maintenance DB `postgres`, creates missing databases safely (validating identifier `/^[a-zA-Z0-9_]+$/` before `CREATE DATABASE`), exits cleanly if already present.
- `backend/migrations/run-migrations.js`: Ensures `schema_migrations` exists, executes unapplied `.sql` files in lexical order each wrapped in `BEGIN ... COMMIT`.
- `backend/seeds/run-seed.js`: Exports `INITIAL_ARTICLES` (exact 9 articles migrated from `assets/js/news.js` with `published_date` ISO values), `seedNewsArticles` (`ON CONFLICT (slug) DO NOTHING`), and `seedInitialAdmin` (reads `ADMIN_INITIAL_*` from env, hashes with `bcryptjs` 12 rounds, prints clear Indonesian guidance if password missing without creating weak fallback accounts).

- [ ] **Step 6: Verify local `.env` exists (coordinate credentials with user if absent), run DB setup, migrations, seed, and tests**

Run:
```powershell
Set-Location d:\ProjectPortofolio\kindergarten-website
npm run db:setup
npm run db:migrate
npx vitest run backend/tests/database.test.js
```
Expected: Databases ready, `001_initial_schema.sql` applied cleanly, all assertions in `database.test.js` PASS against real PostgreSQL.

---

### Task 2: Express App Core, Security Middlewares, Health Endpoint & Entry Points

**Files:**
- Create: `backend/src/middlewares/error.middleware.js`
- Create: `backend/src/middlewares/validate.middleware.js`
- Create: `backend/src/middlewares/rateLimit.middleware.js`
- Create: `backend/src/controllers/health.controller.js`
- Create: `backend/src/routes/index.js`
- Create: `backend/src/app.js`
- Create: `api/index.js`
- Create: `server.js`
- Test: `backend/tests/health-security.test.js`

**Interfaces:**
- Consumes: `env.js`, `database.js`, `AppError`, `sendSuccess`, `sendError`, `asyncHandler`.
- Produces:
  - `validate({ body?, query?, params? }) -> ExpressMiddleware`: validates with Zod schemas, assigns parsed values back to `req`, converts Zod issues into `AppError(400, 'Data yang dikirim tidak valid.', errors[])`.
  - `loginRateLimiter`, `publicWriteRateLimiter`, `uploadRateLimiter`: `express-rate-limit` middlewares (skip when `env.rateLimitDisabled` unless test explicitly sets header `x-test-enforce-rate-limit: 1`).
  - `notFoundHandler`, `errorHandler`: centralized JSON error handler mapping `AppError`, `SyntaxError` (malformed JSON -> `400`), `MulterError` (`LIMIT_FILE_SIZE` -> `413`), PG error codes (`22P02` invalid UUID/input -> `400`, `23505` unique violation -> `409`), and hiding internal stack/SQL details for `500` errors.
  - `backend/src/app.js`: exports `app` and `createApp()`.
  - `api/index.js`: exports Express `app` directly for Vercel Serverless Functions (never calls `listen()`).
  - `server.js`: mounts `express.static(projectRoot)` ONLY for local development and calls `app.listen(env.port)` with graceful `SIGINT`/`SIGTERM` pool close.

- [ ] **Step 1: Write failing tests in `backend/tests/health-security.test.js`**

```js
// Assertions via Supertest against app:
// 1. GET /api/health -> 200, { success: true, data: { status: 'ok', database: 'connected' } }
// 2. Helmet headers present: x-content-type-options === 'nosniff', x-frame-options defined
// 3. CORS: allowed origin receives access-control-allow-origin; disallowed origin 'https://evil.example' is rejected (no ACAO header / 403)
// 4. Malformed JSON body on POST /api/health -> 400 JSON with { success: false }
// 5. Unknown route GET /api/does-not-exist -> 404 JSON { success: false, message: ... }
// 6. require('../../api/index.js') exports a callable Express function without starting a listening socket
```

- [ ] **Step 2: Run test to verify it fails**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/health-security.test.js`
Expected: FAIL because `backend/src/app.js` and `api/index.js` do not exist yet.

- [ ] **Step 3: Implement middlewares, `health.controller.js`, `routes/index.js`, `app.js`, `api/index.js`, and `server.js`**

Configure `app.set('trust proxy', 1)` for Vercel reverse proxy IP resolution, `helmet({ contentSecurityPolicy: false, crossOriginResourcePolicy: { policy: 'same-origin' } })`, strict `cors` checking `env.corsOrigins` (allowing requests with no `Origin` header for same-origin/server tools), `express.json({ limit: '512kb' })`, `express.urlencoded({ extended: false, limit: '512kb' })`, mount `/api` router, `notFoundHandler` for `/api/*`, and `errorHandler`.

- [ ] **Step 4: Run test to verify it passes**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/health-security.test.js`
Expected: All assertions PASS.

---

### Task 3: Admin Authentication & Role-Based Authorization (JWT + bcryptjs)

**Files:**
- Create: `backend/src/validators/auth.validator.js`
- Create: `backend/src/repositories/admin.repository.js`
- Create: `backend/src/services/auth.service.js`
- Create: `backend/src/controllers/auth.controller.js`
- Create: `backend/src/middlewares/auth.middleware.js`
- Create: `backend/src/routes/auth.routes.js`
- Modify: `backend/src/routes/index.js`
- Test: `backend/tests/auth.test.js`

**Interfaces:**
- Consumes: `database.js`, `env.js`, `AppError`, `validate`, `loginRateLimiter`, `sendSuccess`, `asyncHandler`.
- Produces:
  - Endpoints: `POST /api/auth/login`, `GET /api/auth/me`.
  - `authenticate`: verifies `Authorization: Bearer <token>` (HS256), reloads admin row via `adminRepository.findById(payload.sub)` to ensure account still exists (Review Focus #5), attaches `req.admin = { id, username, email, fullName, role }`.
  - `authorize(...roles)`: checks `roles.includes(req.admin?.role)` purely from DB-verified `req.admin`, throwing `403` otherwise (never trusts `req.body.role`).

- [ ] **Step 1: Write failing tests in `backend/tests/auth.test.js`**

```js
// Seed 1 test admin in beforeAll via bcryptjs(10) into admins table.
// Assertions:
// 1. POST /api/auth/login with valid username + password -> 200, returns { token, expiresIn, admin: { id, username, email, fullName, role: 'admin' } } without password_hash
// 2. POST /api/auth/login with valid email (case-insensitive) + password -> 200
// 3. POST /api/auth/login with wrong password -> 401 generic Indonesian message
// 4. POST /api/auth/login with empty body -> 400 with field errors
// 5. GET /api/auth/me with valid Bearer token -> 200 with admin profile
// 6. GET /api/auth/me with missing / tampered / expired token -> 401
// 7. Review Focus #5: valid signed JWT for an admin deleted from DB -> GET /api/auth/me returns 401
// 8. Attempting to spoof { role: 'admin' } in request body without valid admin JWT still returns 401
// 9. Deterministic rate limit test: exceeding login limit with header 'x-test-enforce-rate-limit: 1' returns 429 JSON
```

- [ ] **Step 2: Run test to verify it fails**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/auth.test.js`
Expected: FAIL (`404` on `/api/auth/login`).

- [ ] **Step 3: Implement `auth.validator.js`, `admin.repository.js`, `auth.service.js`, `auth.controller.js`, `auth.middleware.js`, `auth.routes.js`, and mount in `routes/index.js`**

- `loginSchema`: `{ identifier: z.string().trim().min(3).max(120), password: z.string().min(1).max(128) }` (accepts username or email).
- `admin.repository.js`: parameterized queries `findByIdentifier(identifier)` (`LOWER(username) = LOWER($1) OR LOWER(email) = LOWER($1)`) and `findById(id)`.
- `auth.service.js`: compares password via `bcryptjs.compare`, signs JWT with `algorithm: 'HS256'`, payload `{ sub: admin.id, role: admin.role, username: admin.username }`, `expiresIn: env.jwtExpiresIn`.

- [ ] **Step 4: Run test to verify it passes**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/auth.test.js`
Expected: All assertions PASS.

---

### Task 4: Contact Messages Public Submission & Admin CRUD

**Files:**
- Create: `backend/src/validators/contact.validator.js`
- Create: `backend/src/repositories/contact.repository.js`
- Create: `backend/src/services/contact.service.js`
- Create: `backend/src/controllers/contact.controller.js`
- Create: `backend/src/routes/contact.routes.js`
- Modify: `backend/src/routes/index.js`
- Test: `backend/tests/contact.test.js`

**Interfaces:**
- Consumes: `database.js`, `AppError`, `validate`, `authenticate`, `authorize`, `publicWriteRateLimiter`.
- Produces:
  - `POST /api/contacts`: body `{ senderName, senderContact, topic, message }` -> `201` `{ id, senderName, senderContact, topic, message, status: 'belum_dibaca', createdAt }`.
  - `GET /api/admin/contacts` (JWT Admin): query `{ status?, search?, page?, limit? }` -> `200` array + `meta` + `summary` (`belum_dibaca`, `sudah_dibaca`, `ditindaklanjuti`, `total`).
  - `PATCH /api/admin/contacts/:id` (JWT Admin): body `{ status: 'belum_dibaca' | 'sudah_dibaca' | 'ditindaklanjuti' }` -> `200`.
  - `DELETE /api/admin/contacts/:id` (JWT Admin): -> `200`.

- [ ] **Step 1: Write failing tests in `backend/tests/contact.test.js`**

```js
// Assertions:
// 1. POST /api/contacts valid payload -> 201, persisted in contact_messages with status 'belum_dibaca'
// 2. POST /api/contacts with short message (<10 chars) or missing senderName -> 400 with field errors
// 3. GET /api/admin/contacts without token -> 401
// 4. GET /api/admin/contacts with admin token supports pagination, status filter, and search; SQLi payload search="' OR '1'='1" returns 0 matches safely without DB error
// 5. PATCH /api/admin/contacts/:id updates status to 'sudah_dibaca' -> 200; invalid status -> 400; missing ID -> 404
// 6. DELETE /api/admin/contacts/:id -> 200; subsequent PATCH returns 404
```

- [ ] **Step 2: Run test to verify it fails**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/contact.test.js`
Expected: FAIL (`404` on `/api/contacts`).

- [ ] **Step 3: Implement Contact validator, repository, service, controller, routes, and mount in `routes/index.js`**

Validate `senderName` (2..120), `senderContact` (5..120), `topic` (2..80, default `'Lainnya'`), `message` (10..2000). Use parameterized `ILIKE $n` for `search` across `sender_name`, `sender_contact`, `topic`, `message`.

- [ ] **Step 4: Run test to verify it passes**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/contact.test.js`
Expected: All assertions PASS.

---

### Task 5: News Articles Public API & Admin CRUD

**Files:**
- Create: `backend/src/validators/news.validator.js`
- Create: `backend/src/repositories/news.repository.js`
- Create: `backend/src/services/news.service.js`
- Create: `backend/src/controllers/news.controller.js`
- Create: `backend/src/routes/news.routes.js`
- Modify: `backend/src/routes/index.js`
- Test: `backend/tests/news.test.js`

**Interfaces:**
- Consumes: `database.js`, `AppError`, `validate`, `authenticate`, `authorize`.
- Produces:
  - `GET /api/news`: query `{ category?, search?, page?, limit?, includeFeatured? }` -> returns published articles (`is_published = true`) ordered by `published_date DESC, id DESC`, `meta`, and `featured` article object when `includeFeatured === 'true'`.
  - `GET /api/news/:slug`: returns `{ article, related }` (up to 3 other published articles) or `404` if missing/unpublished.
  - `GET /api/admin/news` (JWT Admin): all articles (published + draft), filterable by `category`, `status` (`published`|`draft`), `search`, paginated.
  - `POST /api/admin/news` (JWT Admin): creates article, auto-generates URL-safe unique `slug` if omitted (appending `-2`, `-3`, ... on collision), maps default `chipClass` by category (`Kegiatan -> chip-sage`, `Pengumuman -> chip-sun`, `Parenting -> chip-peach`, `Prestasi -> chip-sun`), atomically unsets previous `is_featured` when `isFeatured === true`.
  - `PUT /api/admin/news/:id` (JWT Admin): updates article inside transaction when toggling `isFeatured`.
  - `DELETE /api/admin/news/:id` (JWT Admin): deletes article or `404`.
  - Response item shape: `{ id, slug, title, category, chipClass, excerpt, paragraphs, imageUrl, imageAlt, placeholderLabel, isFeatured, isPublished, publishedDate, authorName, createdAt, updatedAt }`.

- [ ] **Step 1: Write failing tests in `backend/tests/news.test.js`**

```js
// Assertions:
// 1. GET /api/news returns only is_published=true articles, paginated (page=1&limit=4), supports category & search; SQLi search payload is safe
// 2. GET /api/news/:slug returns article + up to 3 related published articles; draft slug returns 404 to public
// 3. POST /api/admin/news without JWT -> 401
// 4. POST /api/admin/news with JWT creates article, auto-generates unique slug on duplicate title, and sets isFeatured=true while clearing previous featured article
// 5. Review Focus #3: POST /api/admin/news with imageUrl: 'javascript:alert(1)' -> 400 validation error
// 6. GET /api/admin/news returns both draft and published items
// 7. PUT /api/admin/news/:id updates title/paragraphs/isPublished; DELETE /api/admin/news/:id removes article -> subsequent GET returns 404
```

- [ ] **Step 2: Run test to verify it fails**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/news.test.js`
Expected: FAIL (`404` on `/api/news`).

- [ ] **Step 3: Implement News validator, repository, service, controller, routes, and mount in `routes/index.js`**

Validate `imageUrl` (optional/empty string allowed; when non-empty must match `/^(https?:\/\/|assets\/images\/|\/assets\/images\/)/i` and reject `javascript:`/`data:` schemes), `paragraphs` (array of 1..30 non-empty trimmed strings), `category` enum `['Kegiatan', 'Pengumuman', 'Parenting', 'Prestasi']`, `slug` pattern `/^[a-z0-9]+(?:-[a-z0-9]+)*$/`.

- [ ] **Step 4: Run test to verify it passes**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/news.test.js`
Expected: All assertions PASS.

---

### Task 6: PPDB Secure Uploads, Transactional Registration & Admin PPDB Management

**Files:**
- Create: `backend/src/middlewares/upload.middleware.js`
- Create: `backend/src/validators/ppdb.validator.js`
- Create: `backend/src/repositories/ppdb.repository.js`
- Create: `backend/src/services/ppdb.service.js`
- Create: `backend/src/controllers/ppdb.controller.js`
- Create: `backend/src/routes/ppdb.routes.js`
- Modify: `backend/src/routes/index.js`
- Test: `backend/tests/ppdb.test.js`

**Interfaces:**
- Consumes: `database.js`, `AppError`, `validate`, `authenticate`, `authorize`, `uploadRateLimiter`, `publicWriteRateLimiter`, `buildCsv`.
- Produces:
  - `POST /api/ppdb/uploads`: `multipart/form-data` fields `file` (single file, max `2097152` bytes) + `docType` (`'akta' | 'kk' | 'foto'`). Validates extension, MIME, and **magic bytes** (`%PDF-`, `FF D8 FF`, `89 50 4E 47 0D 0A 1A 0A` -> else `415`), cleans unlinked orphan rows older than 2 hours, stores `BYTEA` + `sha256_checksum` + `upload_token_hash`, returns `201` `{ id, uploadToken, docType, originalName, mimeType, sizeBytes }`.
  - `POST /api/ppdb/registrations`: validates full nested payload matching `ppdb.html`, runs `withTransaction`:
    1. Checks duplicate accepted NIK (`nik_anak = $1 AND academic_year = $2 AND status = 'diterima'` -> `409 Conflict`).
    2. Verifies & claims `documents.akta`, `documents.kk`, and optional `documents.foto` (`id` exists, `registration_id IS NULL`, `doc_type` matches slot, `SHA-256(uploadToken) === upload_token_hash` -> else `400`/`403`/`409` and rolls back).
    3. Generates atomic `reg_code` via `ppdb_reg_seq` (`'ABA-2026-' || LPAD(nextval('ppdb_reg_seq')::text, 4, '0')`).
    4. Inserts `ppdb_registrations`, `ppdb_parents` (`ayah`, `ibu`, and `wali` when `penandatanganPernyataan === 'Wali Lainnya'`), `ppdb_family_health`, `ppdb_disease_histories` (0..5 rows), and updates `ppdb_documents.registration_id`.
    5. Returns `201` `{ id, regCode, academicYear, status, submittedAt }`.
  - `GET /api/admin/ppdb` (JWT Admin): supports `page`, `limit`, `search`, `status`, `kelompok`, `program`, `sortBy` (strict whitelist map: `created_at`, `nama_anak`, `reg_code`, `status`), `sortOrder` (`asc`|`desc`). Returns `data` items (each includes `hasDuplicateNik: boolean` within same `academic_year`), `summary` (`total`, `baru`, `verifikasi`, `diterima`, `ditolak`), and `meta`.
  - `GET /api/admin/ppdb/export` (JWT Admin): returns UTF-8 BOM CSV (`text/csv; charset=utf-8`, `Content-Disposition: attachment; filename="rekap-ppdb-2026-2027.csv"`) using `buildCsv`.
  - `GET /api/admin/ppdb/:id` (JWT Admin): full detail (`registration`, `parents` keyed by `ayah`/`ibu`/`wali`, `familyHealth`, `diseaseHistories`, `documents` metadata WITHOUT `file_data` bytes).
  - `PATCH /api/admin/ppdb/:id` (JWT Admin): `{ status, adminNotes? }`, sets `verified_by = req.admin.id`, `verified_at = NOW()`.
  - `DELETE /api/admin/ppdb/:id` (JWT Admin): deletes registration (`ON DELETE CASCADE` removes child tables & documents).
  - `GET /api/admin/ppdb/documents/:docId` (JWT Admin): streams `file_data` buffer with `Content-Type`, `X-Content-Type-Options: nosniff`, sanitized `Content-Disposition` (`inline` when `?download=0`, else `attachment`).

- [ ] **Step 1: Write failing tests in `backend/tests/ppdb.test.js`**

```js
// Helper buffers: validPdfBuffer ('%PDF-1.4\n...'), validPngBuffer (89 50 4E 47 0D 0A 1A 0A ...), fakePdfBuffer ('not a real pdf')
// Assertions:
// 1. POST /api/ppdb/uploads accepts valid PDF ('akta'), valid PNG ('kk') -> 201 with { id, uploadToken }; also deletes stale orphan doc (registration_id IS NULL, created_at 3 hours ago) automatically
// 2. POST /api/ppdb/uploads rejects fakePdfBuffer named 'akta.pdf' -> 415; rejects > 2 MB -> 413; rejects invalid docType -> 400
// 3. Review Focus #1: POST /api/ppdb/registrations with wrong uploadToken -> 403; with 'kk' doc ID placed in 'akta' slot -> 400; DB ppdb_registrations count remains 0 (atomic rollback)
// 4. POST /api/ppdb/registrations with valid payload + valid akta & kk tokens (and optional wali) -> 201 with regCode matching /^ABA-2026-\d{4}$/; persists all child tables
// 5. Review Focus #1 (reuse): re-submitting with already-claimed akta/kk IDs -> 409
// 6. GET /api/admin/ppdb without JWT -> 401; GET /api/admin/ppdb/documents/:docId without JWT -> 401
// 7. GET /api/admin/ppdb with JWT returns summary counts, pagination, search/filter/sort; SQLi payload in search & invalid sortBy safely handled
// 8. GET /api/admin/ppdb/:id returns full nested detail and documents[].file_data is undefined
// 9. GET /api/admin/ppdb/documents/:docId with JWT returns exact uploaded bytes and matching Content-Type
// 10. PATCH /api/admin/ppdb/:id to 'diterima' with adminNotes records verified_by & verified_at; subsequent registration with same nikAnak -> 409 Conflict
// 11. Review Focus #2: Registration with namaAnak '=SUM(1,2)' exported via GET /api/admin/ppdb/export returns text/csv starting with '\uFEFF' and contains "'=SUM(1,2)"
// 12. DELETE /api/admin/ppdb/:id -> 200 and cascades parents, family_health, disease_histories, documents (0 rows left)
```

- [ ] **Step 2: Run test to verify it fails**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npx vitest run backend/tests/ppdb.test.js`
Expected: FAIL (`404` on `/api/ppdb/uploads`).

- [ ] **Step 3: Implement `upload.middleware.js`, `ppdb.validator.js`, `ppdb.repository.js`, `ppdb.service.js`, `ppdb.controller.js`, `ppdb.routes.js`, and mount in `routes/index.js`**

Verify magic bytes helper checks:
- PDF: `buf.subarray(0, 5).toString('ascii') === '%PDF-'`
- JPEG: `buf[0] === 0xff && buf[1] === 0xd8 && buf[2] === 0xff`
- PNG: `buf.subarray(0, 8).equals(Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]))`
Ensure `ppdb.validator.js` accepts exact option strings from `ppdb.html` (`kelompok-a`/`kelompok-b`, exact `program_kelas`, `rencana_bayar`, `saluran_bayar`, `ukuran_*` in `S..XXL`, 16-digit NIK regex `/^\d{16}$/`, Indonesian phone regex matching `forms.js`, `persetujuan === true`, and conditionally requires `wali` fields when `penandatanganPernyataan === 'Wali Lainnya'`).
Ensure `/api/admin/ppdb/export` and `/api/admin/ppdb/documents/:docId` are declared BEFORE `/api/admin/ppdb/:id` in `ppdb.routes.js` so Express does not treat `'export'` as `:id`.

- [ ] **Step 4: Run full backend test suite**

Run: `Set-Location d:\ProjectPortofolio\kindergarten-website; npm test`
Expected: All test files (`database`, `health-security`, `auth`, `contact`, `news`, `ppdb`) PASS against real PostgreSQL.

---

### Task 7: Frontend API Client & Public Pages Integration (Zero Visual Redesign)

**Files:**
- Create: `assets/js/api.js`
- Modify: `assets/js/forms.js` (contact form submit lines 161-236; PPDB submit lines 242-250, 1057-1168, 1473-1536)
- Modify: `assets/js/news.js` (replace hardcoded `ARTICLES` with live `/api/news` & `/api/news/:slug`, add homepage `#home-news-grid` hydration, loading/empty/error+retry states, and `escapeHtml`)
- Modify: `index.html` (add `id="home-news-grid"` on line 798 grid container; add `<script defer src="assets/js/api.js">` and `<script defer src="assets/js/news.js">` at lines 1236-1240; zero visual or class changes)
- Modify: `ppdb.html` (add `<script defer src="assets/js/api.js">` before `forms.js` at line 2049; zero visual changes)
- Modify: `berita.html` (add `<script defer src="assets/js/api.js">` before `news.js` at line 248; zero visual changes)
- Modify: `detail-berita.html` (add `<script defer src="assets/js/api.js">` before `news.js` at line 231; zero visual changes)

**Interfaces:**
- Consumes: All public REST endpoints (`/api/ppdb/uploads`, `/api/ppdb/registrations`, `/api/news`, `/api/news/:slug`, `/api/contacts`) and admin endpoints (for Task 8).
- Produces:
  - `window.ABA_API` in `assets/js/api.js`:
    - Token helpers (`sessionStorage` key `'aba_admin_token'`): `getToken()`, `setToken(token)`, `clearToken()`, `onUnauthorized(cb)`
    - Core fetch wrapper: `request(path, options)` -> parses JSON `{ success, message, data, meta, errors }`, throws normalized error `{ status, message, errors }` on non-2xx, fires `onUnauthorized` on `401`
    - Public methods: `uploadPpdbDocument(file, docType)`, `submitPpdbRegistration(payload)`, `getNews(params)`, `getNewsBySlug(slug)`, `submitContact(payload)`
    - Admin methods: `login(identifier, password)`, `getMe()`, `getAdminPpdbList(params)`, `getAdminPpdbDetail(id)`, `updateAdminPpdb(id, body)`, `deleteAdminPpdb(id)`, `downloadAdminPpdbCsv(params)`, `fetchAdminDocumentBlob(docId, download?)`, `getAdminNewsList(params)`, `createAdminNews(body)`, `updateAdminNews(id, body)`, `deleteAdminNews(id)`, `getAdminContacts(params)`, `updateAdminContact(id, body)`, `deleteAdminContact(id)`

- [ ] **Step 1: Create `assets/js/api.js` implementing `window.ABA_API`**

Use relative base URL `'/api'` (same-origin on both `server.js` and Vercel), JSON headers except when `body instanceof FormData`, automatic `Authorization: Bearer <token>` when `auth: true`, and safe handling of network failures (`'Tidak dapat terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.'`).

- [ ] **Step 2: Integrate `assets/js/forms.js` with `/api/contacts`, `/api/ppdb/uploads`, and `/api/ppdb/registrations`**

- Contact form (`#contact-form`): disable submit button with `'Mengirim pesan...'`, call `ABA_API.submitContact({ senderName, senderContact, topic, message })`, on success reveal `#contact-success` (updating confirmation text to confirm message was recorded in school system while keeping `#contact-wa-direct` WhatsApp link updated), clear inputs, and re-enable button; on error show server message + field errors without losing typed message.
- PPDB form (`#ppdb-form`):
  1. Remove dummy `Math.random()` `regCode` generation and empty `PPDB_SUBMIT_ENDPOINT`.
  2. Build `collectApiPayload(uploadedDocs)` mapping every form field to Task 6's exact JSON contract.
  3. On submit: lock `#ppdb-submit-btn`, upload selected files sequentially (`doc-akta`, `doc-kk`, optional `doc-foto`), updating button text `'Mengunggah berkas (1/2)...'` -> `'Mengunggah berkas (2/2)...'` -> `'Menyimpan pendaftaran...'`. Cache successful `{ fileSignature, id, uploadToken }` in memory per file input so if a subsequent file or submit fails (Review Focus #4), retrying reuses unchanged uploaded tokens cleanly or re-uploads if user changed file!
  4. Call `ABA_API.submitPpdbRegistration(apiPayload)`. On `201`, pass server's `data.regCode` into `collectFullPayload(data.regCode)`, `renderPrintSheet(payload)`, update `#ppdb-modal-code`, `#ppdb-modal-summary`, `#ppdb-modal-wa`, clear `localStorage` draft, reset uploaded cache, and call `openModal()`.
  5. On failure (`400`/`409`/`413`/`415`/`500`/network): unlock `#ppdb-submit-btn`, restore original label, keep form inputs & `localStorage` draft intact, map `err.errors[]` onto matching `#err-*` elements, focus first error, and show warning/error toast.

- [ ] **Step 3: Integrate `assets/js/news.js` with `/api/news` and `/api/news/:slug`**

- Remove hardcoded `ARTICLES` array completely.
- Add `escapeHtml(str)` and `safeImageUrl(url)` (allowing only `https://`, `http://`, `assets/images/`, `/assets/images/`) applied to EVERY interpolated article field (Review Focus #3).
- Format `publishedDate` (`YYYY-MM-DD`) into Indonesian long date (`25 November 2026`).
- Hydrate 3 views using existing exact card CSS classes:
  1. `index.html` (`#home-news-grid`): fetch `GET /api/news?limit=3&includeFeatured=true`, render Featured (left `lg:col-span-7`) + 2 Compact cards (right `lg:col-span-5`) preserving exact markup/classes; show retry message on API failure.
  2. `berita.html` (`#news-featured`, `#news-grid`, `#news-pagination`, `#news-empty`, `#news-count-info`): server-side pagination (`PER_PAGE = 4`), category filter, debounced (250ms) search input, loading skeleton state, empty state, and error state with `'Muat Ulang'` button.
  3. `detail-berita.html` (`#detail-title`, `#detail-body`, `#detail-related`): fetch `GET /api/news/:slug` (if `?slug` absent, fetch latest 1 from `/api/news?limit=1`), show loading state, `404` friendly state with link back to `berita.html`, or render full paragraphs + 3 related cards.

- [ ] **Step 4: Add script tags to `index.html`, `ppdb.html`, `berita.html`, `detail-berita.html` via `edit_file`**

Make minimal targeted edits only (add `api.js` before `forms.js`/`news.js`, add `id="home-news-grid"` on `index.html` line 798 and load `news.js` on `index.html`). Do NOT alter any layout, CSS class, copy, or visual tokens.

- [ ] **Step 5: Verify public frontend integration live against `server.js` + PostgreSQL**

Seed initial 9 articles (`npm run db:seed`), start `server.js` temporarily on localhost, and run a Playwright verification script testing:
1. `index.html`: `#home-news-grid` renders DB news; `#contact-form` submits -> `201` -> row verified in `contact_messages`.
2. `berita.html` & `detail-berita.html`: category filter, search, page 2 pagination, article detail load + related cards, zero console errors.
3. `ppdb.html`: fill required fields + attach real test PDF/PNG -> submit -> sequential upload + `201` -> `#ppdb-modal` displays DB `ABA-2026-XXXX` -> row & documents verified in PostgreSQL; also test error recovery (fake `.pdf` rejected -> button unlocks & draft preserved).

---

### Task 8: Admin Panel (`/admin.html` & `assets/js/admin.js`)

**Files:**
- Create: `admin.html`
- Create: `assets/js/admin.js`

**Interfaces:**
- Consumes: `assets/css/style.css`, `assets/css/responsive.css`, `assets/js/tailwind.config.js`, `assets/js/main.js`, `assets/js/api.js` (`window.ABA_API`).
- Produces:
  - `/admin.html`: standalone admin portal matching Opsi B (`sage`, `cream`, `sun`, `peach`, `ink`, Nunito + Inter), strictly 1 `<h1>`, no skipped heading levels, zero em dashes, `>=44x44px` tap targets at `375px` width, hidden `#ppdb-print-sheet` for official A4 printing.
  - `assets/js/admin.js`: full state & CRUD orchestration for Login/Logout, PPDB tab, News tab, Contact Messages tab, plus global `401` handler clearing `sessionStorage` and showing session-expired notice (Review Focus #5).

- [ ] **Step 1: Create `admin.html` with Login View, Authenticated Dashboard Shell, 3 Tab Panels, PPDB Detail Modal, News Create/Edit Modal, and `#ppdb-print-sheet`**

Structure:
- Top bar (`<header class="site-header is-solid ...">`) with school logo, single `<h1>` (`Panel Admin Sekolah`), link back to `index.html`, and active admin badge + `Keluar` button (hidden until logged in).
- `#admin-login-section`: centered card with `username`/`email` input, `password` input (with show/hide toggle `min-h-[44px] min-w-[44px]`), inline error region, submit button.
- `#admin-dashboard-section` (initially `hidden`):
  - Accessible `role="tablist"` with 3 `min-h-[44px]` tab buttons: `Pendaftaran PPDB`, `Berita & Pengumuman`, `Pesan Kontak`.
  - **Tab PPDB:** 5 summary metric cards (`Total`, `Baru`, `Verifikasi`, `Diterima`, `Ditolak`), toolbar (search input, status select, kelompok select, program select, `Ekspor CSV` button), responsive overflow-safe table + pagination.
  - **Tab Berita:** toolbar (search input, category select, status select, `Tambah Artikel` button), responsive table (title, category chip, status badge, featured badge, date, edit/delete buttons `>=44px`) + pagination.
  - **Tab Pesan Kontak:** status filter pills (`Semua`, `Belum Dibaca`, `Sudah Dibaca`, `Ditindaklanjuti`), search input, list/table cards with quick status `<select>`, reply shortcut (`https://wa.me/...` or `mailto:...`), and delete button.
- Modals (`role="dialog"`, `aria-modal="true"`, Escape & backdrop close, `44x44px` close button):
  - `#admin-ppdb-modal`: displays full child, parents (`ayah`/`ibu`/`wali`), family/health, disease history, authenticated document buttons (`Lihat` / `Unduh` fetching blob via JWT), status + `adminNotes` update form, `Cetak Formulir A4` button, and `Hapus Pendaftaran` button with confirmation.
  - `#admin-news-modal`: form for creating/editing articles (`title`, optional `slug`, `category`, `authorName`, `publishedDate`, `imageUrl`, `imageAlt`, `placeholderLabel`, `excerpt`, `paragraphs` textarea split by blank line, `isPublished` & `isFeatured` checkboxes).
- `#ppdb-print-sheet` (`class="ppdb-print-sheet"`, `aria-hidden="true"`).

- [ ] **Step 2: Create `assets/js/admin.js` wiring all admin workflows cleanly with XSS escaping and `401` recovery**

- Register `ABA_API.onUnauthorized(...)` to clear token, hide dashboard, show login card, and display `'Sesi admin telah berakhir. Silakan masuk kembali.'` (Review Focus #5).
- On load: if `ABA_API.getToken()` exists, verify with `ABA_API.getMe()`; otherwise show login view.
- Escape every rendered field from API responses via `escapeHtml` before inserting into DOM or `#ppdb-print-sheet` (Review Focus #3).
- Document viewing/downloading uses `ABA_API.fetchAdminDocumentBlob(docId, download)` -> creates temporary `Blob` URL -> opens in new tab or triggers download -> revokes URL cleanly (never puts JWT in URL query strings!).
- CSV export uses `ABA_API.downloadAdminPpdbCsv(activeFilters)` -> triggers download of UTF-8 BOM CSV.

- [ ] **Step 3: Verify `/admin.html` end-to-end with Playwright (desktop `1440px` + mobile `375px`)**

Run Playwright check against live `server.js` + PostgreSQL proving:
1. Unauthenticated load shows Login view; invalid login shows Indonesian error; valid login loads Dashboard + 3 tabs.
2. PPDB tab: stats accurate, search/filter works, Detail modal opens, status updates to `verifikasi` + `adminNotes` persists across reload, authenticated document fetch returns `200` with valid PDF bytes, CSV export returns `200` `text/csv`.
3. News tab: create new article -> appears in `/api/news` and `berita.html` -> edit -> delete.
4. Contact tab: shows message submitted in Task 7 -> mark `sudah_dibaca` -> delete.
5. Simulated `401` (corrupting `sessionStorage` token and triggering refresh) immediately clears token and returns to Login card.
6. Layout & a11y audit at `375px` and `1440px`: strictly 1 `<h1>`, zero skipped headings, zero horizontal overflow, all visible interactive controls `>=44px` height, zero console errors, zero em dashes.

---

### Task 9: Complete Documentation (`README.md`) & Final Verification Gate

**Files:**
- Modify: `README.md`

**Interfaces:**
- Consumes: Final implemented folder structure, npm scripts, 21 REST endpoints, env variables, Vercel config, and test commands from Tasks 1-8.
- Produces: Production-ready `README.md` satisfying all 13 required sections of Phase 11 in the user specification.

- [ ] **Step 1: Update `README.md` with all 13 required documentation sections**

Include:
1. Arsitektur aplikasi (Pendekatan A Unified Project + alur frontend -> Express API -> PostgreSQL).
2. Teknologi yang digunakan (frontend & backend).
3. Struktur folder lengkap.
4. Persyaratan instalasi (Node.js `>=20`, PostgreSQL `>=13` / lokal PostgreSQL 17 port `5434`).
5. Cara membuat database PostgreSQL (`npm run db:setup` atau manual via `psql`/pgAdmin).
6. Cara menjalankan migration & seed (`npm run db:migrate`, `npm run db:seed`).
7. Cara mengisi environment variables (tabel seluruh variabel dari `.env.example`, tanpa kredensial asli).
8. Cara menjalankan backend lokal (`npm run dev` / `npm start`).
9. Cara menjalankan frontend (terintegrasi same-origin di `http://localhost:3000`, termasuk akses `/admin.html`).
10. Daftar lengkap 21 endpoint API (HTTP method, path, auth, query/body, contoh response JSON).
11. Cara menjalankan testing (`npm test` terhadap `DATABASE_URL_TEST`).
12. Persiapan deployment Vercel (struktur `api/index.js` + `vercel.json`, batas Vercel Hobby `4.5 MB` body / read-only FS / Fluid Compute, env vars di Vercel Dashboard).
13. Panduan konfigurasi database production & migrasi ke Supabase PostgreSQL (cukup ubah `DATABASE_URL` ke Supabase Transaction/Session Pooler + `DB_SSL=true` dan jalankan `npm run db:migrate`, tanpa mengubah kode backend).

- [ ] **Step 2: Run Final Verification Gate (Fresh Evidence Before Any Completion Claim)**

Run:
```powershell
Set-Location d:\ProjectPortofolio\kindergarten-website
npm test
node -e "const app = require('./api/index.js'); if (typeof app !== 'function') process.exit(1); console.log('VERCEL_ENTRY_OK');"
```
And run a static check confirming:
- Zero occurrences of `@supabase` or `@vercel/postgres` in `package.json`, `backend/`, `api/`, `assets/js/`.
- Zero em dash characters (`U+2014`) in new/modified code and docs.
- `.env` is ignored by `.gitignore` and zero hardcoded secrets exist in tracked files.
Expected: Every test in `npm test` PASSES against real PostgreSQL, `VERCEL_ENTRY_OK` prints, and all static checks pass cleanly.
