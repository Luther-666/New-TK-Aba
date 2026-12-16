# Dokumen Desain Teknis: Backend Node.js, Express.js & PostgreSQL Murni untuk Website BA 'Aisyiyah Pacitan

Tanggal: 2026-12-04
Status: Draft (Menunggu Review & Persetujuan)
Lokasi Proyek: `d:/ProjectPortofolio/kindergarten-website/`

## 1. Tujuan & Latar Belakang (Intent & Why)

Website profil resmi **Bustanul Athfal 'Aisyiyah Pacitan** (`aba-pacitan.vercel.app`) telah memiliki 9 halaman frontend statis yang selesai dibangun, termasuk lembar **Formulir Pendaftaran PPDB Tahun Ajaran 2026/2027** langsung di website sesuai dokumen resmi sekolah. Namun seluruh alur data saat ini masih berjalan di sisi browser (kode referensi acak di klien, berkas belum tersimpan di server, berita masih berupa array statis di `assets/js/news.js`, dan formulir kontak belum tercatat di database).

Proyek ini membangun backend REST API lengkap berbasis **Node.js + Express.js + PostgreSQL murni (`pg`)** yang:
1. Menyesuaikan 100% struktur data, validasi, dan alur kerja frontend yang sudah ada tanpa mengubah desain visual halaman publik.
2. Menggunakan SQL standar PostgreSQL tanpa SDK atau fitur khusus vendor (tanpa Supabase SDK, Supabase Auth, maupun Supabase Storage), sehingga dapat dikembangkan dan diuji penuh menggunakan PostgreSQL 17 lokal saat ini, lalu nantinya dapat langsung dihubungkan ke database PostgreSQL Supabase di produksi cukup dengan mengganti `DATABASE_URL`.
3. Kompatibel penuh dengan arsitektur serverless **Vercel Functions** (paket Hobby) maupun eksekusi server Node.js standar di lokal.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
- Menyimpan pendaftaran PPDB lengkap beserta 3 berkas persyaratan (`Akta Kelahiran`, `Kartu Keluarga`, `Pas Foto 3x4`) secara transaksional di PostgreSQL dengan kode referensi unik dari server (`ABA-2026-XXXX`).
- Menghubungkan daftar berita di Beranda (`index.html#berita`), halaman Berita (`berita.html`), dan Detail Berita (`detail-berita.html`) ke REST API berbasis PostgreSQL dengan pencarian, filter kategori, artikel pilihan, dan pagination.
- Menyimpan pesan dari formulir Hubungi Kami (`index.html#kontak`) ke PostgreSQL sambil mempertahankan fitur penerusan pesan ke WhatsApp sekolah.
- Menyediakan sistem autentikasi admin berbasis **JWT + `bcryptjs`** serta halaman panel pengelola `/admin.html` (menggunakan token desain `style.css` yang sama) agar Tata Usaha / Kepala Sekolah dapat memverifikasi pendaftar PPDB, mengunduh berkas privat, mencetak lembar resmi A4, mengekspor CSV, mengelola artikel berita (CRUD), dan mengelola pesan kontak (CRUD).
- Menyediakan SQL migration standar, script seed terkonfigurasi env, pengujian otomatis terhadap PostgreSQL nyata, konfigurasi Vercel, dan dokumentasi `README.md` lengkap.

### Non-Goals
- Tidak mengubah kerangka kerja frontend (tetap HTML5 + CSS3 + Tailwind Play CDN + Vanilla JS).
- Tidak mengubah halaman informasi statis murni (`profil.html`, `akademik.html`, `galeri.html`, `faq.html`, `design-system.html`) menjadi CMS dinamis karena kontennya bersifat kelembagaan tetap dan tidak menggunakan mock array JS.
- Tidak membangun payment gateway otomatis (konfirmasi pembayaran tetap mengikuti prosedur resmi sekolah melalui loket TU / bukti transfer WhatsApp).

### Anti-Goals (Hal yang Wajib Dihindari)
- Menggunakan `@supabase/supabase-js`, Supabase Auth, Supabase Storage, `@vercel/postgres`, atau ekstensi database non-standar.
- Mengekspos data sensitif pendaftar (NIK 16 digit anak/orang tua, nomor telepon, alamat, kesehatan, maupun berkas Akta/KK) ke publik tanpa verifikasi token JWT Admin.
- Menyimpan berkas upload ke filesystem lokal di produksi Vercel (karena bersifat ephemeral/read-only) atau mengirim multi-file sekaligus hingga melewati batas body `4.5 MB` Vercel Functions.
- Mengubah warna, tipografi, tata letak, atau menghapus fitur cetak PDF / unduh CSV / kirim WhatsApp pada halaman publik yang sudah ada.
- Menyimpan password plaintext atau menanamkan kredensial palsu secara hardcoded di kode sumber.

---

## 3. Batasan Teknis & Lingkungan (Constraints)

- **Stack Backend Wajib:** Node.js (`>=20`, lokal terpasang `v26.13.0`), Express.js, PostgreSQL (`pg` / `node-postgres`, lokal aktif `postgresql-x64-17`), REST API, `jsonwebtoken`, `bcryptjs`, `zod`, `dotenv`, `helmet`, `cors`, `express-rate-limit`, `multer` (`memoryStorage` murni tanpa tulis disk).
- **Batas Vercel Hobby:**
  - Ukuran maksimum body per request/response Vercel Function adalah **4.5 MB** (`413 FUNCTION_PAYLOAD_TOO_LARGE`). Karena calon wali murid dapat mengunggah hingga 3 berkas masing-masing maksimal `2 MB` (total hingga `6 MB`), unggah berkas wajib dilakukan **satu per satu per berkas** (`POST /api/ppdb/uploads`) sebelum pengiriman data utama formulir.
  - Filesystem bersifat read-only selain `/tmp` sementara; penyimpanan biner berkas dilakukan di kolom `BYTEA` PostgreSQL (`ppdb_documents`).
  - Fungsi berjalan secara stateless di atas Node.js Fluid Compute (durasi maks 300 detik di Hobby); tidak boleh bergantung pada session in-memory atau `app.listen()` di entry point serverless.
- **Aturan Kualitas UI:** Nol karakter em dash, target sentuh interaktif minimal `44x44px` pada lebar layar `375px`, dan tepat satu elemen `<h1>` per halaman tanpa lompatan hierarki heading.

---

## 4. Pendekatan Arsitektur yang Dipertimbangkan (Approaches)

### Pendekatan A (Dipilih): Unified Project di `kindergarten-website/`
Seluruh 9 file HTML publik dan `assets/` tetap berada di root proyek agar URL produksi di `aba-pacitan.vercel.app` tidak berubah. Kode backend ditempatkan secara modular di dalam `backend/src/...`, dijalankan lokal melalui `server.js` (yang sekaligus melayani file statis root saat mode pengembangan), dan diekspor sebagai handler serverless di `api/index.js` dengan aturan rewrite `/api/(.*)` pada `vercel.json`.
- **Kelebihan:** *Same-origin* antara frontend dan `/api/*` di produksi maupun lokal, cukup 1 kali deploy ke project Vercel yang sudah ada, tidak merusak struktur aset frontend.
- **Konsekuensi:** `package.json` diletakkan di root `kindergarten-website/` agar Vercel otomatis memasang seluruh dependency saat proses build.

### Pendekatan B (Tidak Dipilih): Dua Deployment Terpisah (`frontend/` & `backend/`)
Memisahkan frontend statis dan Express API menjadi dua project/domain berbeda di Vercel.
- **Alasan Ditolak:** Mengharuskan pengelolaan dua domain, konfigurasi URL API lintas origin di script statis, serta preflight CORS tambahan pada setiap request.

---

## 5. Rancangan Detail yang Telah Diputuskan

### 5.1 Struktur Folder Proyek

```text
kindergarten-website/
├── index.html                  (tetap - integrasi preview berita & contact form)
├── profil.html                 (tetap)
├── akademik.html               (tetap)
├── ppdb.html                   (tetap - integrasi upload & submit PPDB ke API)
├── galeri.html                 (tetap)
├── berita.html                 (tetap - integrasi daftar berita dari API)
├── detail-berita.html          (tetap - integrasi detail berita dari API)
├── faq.html                    (tetap)
├── design-system.html          (tetap)
├── admin.html                  (BARU - panel login & dashboard admin TU/Kepsek)
├── assets/
│   ├── css/                    (tetap)
│   ├── images/                 (tetap)
│   ├── favicon/                (tetap)
│   └── js/
│       ├── tailwind.config.js  (tetap)
│       ├── navigation.js       (tetap)
│       ├── main.js             (tetap)
│       ├── gallery.js          (tetap)
│       ├── api.js              (BARU - API client terpusat frontend)
│       ├── forms.js            (diperbarui - integrasi API PPDB & Kontak)
│       ├── news.js             (diperbarui - integrasi API Berita)
│       └── admin.js            (BARU - logika UI & CRUD halaman admin.html)
├── api/
│   └── index.js                (Entry point Vercel Serverless Function - mengekspor Express app)
├── backend/
│   ├── src/
│   │   ├── config/
│   │   │   ├── env.js          (Validasi & pemuatan variabel environment via dotenv + Zod)
│   │   │   └── database.js     (Singleton pg.Pool ramah serverless + helper transaksi)
│   │   ├── middlewares/
│   │   │   ├── auth.middleware.js      (Verifikasi Bearer JWT & otorisasi role)
│   │   │   ├── validate.middleware.js  (Middleware validasi Zod body/query/params)
│   │   │   ├── upload.middleware.js    (Multer memoryStorage maks 2 MB + cek magic bytes)
│   │   │   ├── rateLimit.middleware.js (Pembatas request login & form publik)
│   │   │   └── error.middleware.js     (Penanganan error terpusat & 404 JSON)
│   │   ├── validators/
│   │   │   ├── auth.validator.js
│   │   │   ├── ppdb.validator.js
│   │   │   ├── news.validator.js
│   │   │   └── contact.validator.js
│   │   ├── repositories/
│   │   │   ├── admin.repository.js
│   │   │   ├── ppdb.repository.js
│   │   │   ├── news.repository.js
│   │   │   └── contact.repository.js
│   │   ├── services/
│   │   │   ├── auth.service.js
│   │   │   ├── ppdb.service.js
│   │   │   ├── news.service.js
│   │   │   └── contact.service.js
│   │   ├── controllers/
│   │   │   ├── health.controller.js
│   │   │   ├── auth.controller.js
│   │   │   ├── ppdb.controller.js
│   │   │   ├── news.controller.js
│   │   │   └── contact.controller.js
│   │   ├── routes/
│   │   │   ├── index.js
│   │   │   ├── auth.routes.js
│   │   │   ├── ppdb.routes.js
│   │   │   ├── news.routes.js
│   │   │   └── contact.routes.js
│   │   ├── utils/
│   │   │   ├── AppError.js
│   │   │   ├── response.js
│   │   │   ├── asyncHandler.js
│   │   │   └── csv.js
│   │   └── app.js              (Konfigurasi Express, Helmet, CORS, routes, error handler)
│   ├── migrations/
│   │   ├── 001_initial_schema.sql
│   │   ├── setup-db.js         (Helper idempotent pembuat DB dev & test jika belum ada)
│   │   └── run-migrations.js   (Runner migrasi SQL berurutan dengan tabel schema_migrations)
│   ├── seeds/
│   │   └── run-seed.js         (Seed 9 artikel awal + akun admin dari variabel env)
│   └── tests/                  (Pengujian integrasi Vitest + Supertest terhadap PostgreSQL nyata)
├── server.js                   (Entry point pengembangan lokal: menjalankan app.listen)
├── vercel.json                 (Routing serverless /api/* ke api/index.js)
├── package.json
├── .env.example
└── README.md
```

### 5.2 Rancangan Skema PostgreSQL (`001_initial_schema.sql`)

Menggunakan fungsi standar PostgreSQL 13+ (`gen_random_uuid()`, `BIGINT GENERATED ALWAYS AS IDENTITY`, `TIMESTAMPTZ`, `TEXT[]`, `BYTEA`) tanpa ketergantungan ekstensi eksternal:

1. **`schema_migrations`** *(keputusan builder untuk pelacakan migrasi idempotent)*:
   - `filename VARCHAR(255) PRIMARY KEY`, `applied_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`.

2. **`admins`**:
   - `id UUID PRIMARY KEY DEFAULT gen_random_uuid()`
   - `username VARCHAR(50) NOT NULL UNIQUE`
   - `email VARCHAR(120) NOT NULL UNIQUE`
   - `password_hash VARCHAR(255) NOT NULL`
   - `full_name VARCHAR(120) NOT NULL`
   - `role VARCHAR(20) NOT NULL DEFAULT 'admin' CHECK (role IN ('admin'))`
   - `created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`
   - `updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`

3. **`ppdb_registrations`** + Sequence `ppdb_reg_seq`:
   - `id UUID PRIMARY KEY DEFAULT gen_random_uuid()`
   - `reg_code VARCHAR(25) NOT NULL UNIQUE` (dihasilkan atomik oleh DB/service: `'ABA-2026-' || LPAD(nextval('ppdb_reg_seq')::text, 4, '0')`)
   - `academic_year VARCHAR(9) NOT NULL DEFAULT '2026/2027'`
   - `status VARCHAR(20) NOT NULL DEFAULT 'baru' CHECK (status IN ('baru', 'verifikasi', 'diterima', 'ditolak'))`
   - `admin_notes TEXT`
   - `verified_by UUID REFERENCES admins(id) ON DELETE SET NULL`
   - `verified_at TIMESTAMPTZ`
   - Program, seragam, & pembayaran: `kelompok_belajar VARCHAR(20) NOT NULL CHECK (kelompok_belajar IN ('kelompok-a', 'kelompok-b'))`, `program_kelas VARCHAR(60) NOT NULL`, `ukuran_hijau VARCHAR(5) NOT NULL`, `ukuran_batik VARCHAR(5) NOT NULL`, `ukuran_olga VARCHAR(5) NOT NULL`, `penghasilan_sebulan VARCHAR(60) NOT NULL`, `email_ortu VARCHAR(120)`, `rencana_bayar VARCHAR(60) NOT NULL`, `saluran_bayar VARCHAR(80) NOT NULL`, `penandatangan_pernyataan VARCHAR(20) NOT NULL CHECK (penandatangan_pernyataan IN ('Ayah', 'Ibu', 'Wali Lainnya'))`, `persetujuan BOOLEAN NOT NULL DEFAULT true CHECK (persetujuan = true)`
   - Identitas Anak (butir 1 s.d. 12): `nama_anak VARCHAR(150) NOT NULL`, `nama_panggilan VARCHAR(80)`, `nik_anak CHAR(16) NOT NULL`, `jenis_kelamin VARCHAR(15) NOT NULL CHECK (jenis_kelamin IN ('Laki-laki', 'Perempuan'))`, `agama_anak VARCHAR(20) NOT NULL DEFAULT 'Islam'`, `tempat_lahir VARCHAR(100) NOT NULL`, `tanggal_lahir DATE NOT NULL`, `alamat_jalan TEXT NOT NULL`, `alamat_rt VARCHAR(5) NOT NULL`, `alamat_rw VARCHAR(5) NOT NULL`, `desa_kelurahan VARCHAR(100) NOT NULL`, `kecamatan VARCHAR(100) NOT NULL`, `kabupaten VARCHAR(100) NOT NULL`, `kode_pos VARCHAR(10)`, `no_whatsapp VARCHAR(25) NOT NULL`, `jumlah_saudara SMALLINT`, `status_anak VARCHAR(40) NOT NULL DEFAULT 'Orang Tua Lengkap'`, `asal_sekolah VARCHAR(150)`
   - `created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`, `updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`
   - **Catatan keunikan NIK Anak** *(keputusan builder)*: Tidak dipasang `UNIQUE` kaku pada `nik_anak` di level tabel agar orang tua yang salah ketik dan mengirim ulang sebelum diverifikasi tidak terkunci error teknis yang membingungkan; sebagai gantinya index `idx_ppdb_nik_anak` dibuat dan endpoint admin menandai jika terdapat NIK yang sama pada tahun ajaran berjalan, serta mencegah duplikasi aktif jika pendaftaran dengan `nik_anak` + `academic_year` berstatus `diterima` sudah ada (`409 Conflict`).

4. **`ppdb_parents`** (Relasi **1-to-Many** ke `ppdb_registrations` `ON DELETE CASCADE`):
   - `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`
   - `registration_id UUID NOT NULL REFERENCES ppdb_registrations(id) ON DELETE CASCADE`
   - `parent_role VARCHAR(10) NOT NULL CHECK (parent_role IN ('ayah', 'ibu', 'wali'))`
   - `relation_status VARCHAR(60) NOT NULL` (contoh: `Ayah Kandung`, `Ibu Kandung`, atau hubungan wali seperti `Kakek`)
   - `full_name VARCHAR(150) NOT NULL`
   - `birth_place VARCHAR(100)` (wajib untuk `ayah` & `ibu`, opsional untuk `wali`)
   - `birth_date DATE` (wajib untuk `ayah` & `ibu`, opsional untuk `wali`)
   - `nik CHAR(16)` (wajib untuk `ayah` & `ibu`, opsional untuk `wali`)
   - `education VARCHAR(60)` (wajib untuk `ayah` & `ibu`, opsional untuk `wali`)
   - `occupation VARCHAR(120) NOT NULL`
   - `phone VARCHAR(25) NOT NULL`
   - `UNIQUE (registration_id, parent_role)`

5. **`ppdb_family_health`** (Relasi **1-to-1** ke `ppdb_registrations` `ON DELETE CASCADE`):
   - `registration_id UUID PRIMARY KEY REFERENCES ppdb_registrations(id) ON DELETE CASCADE`
   - Lingkungan & keseharian (Bagian B): `status_rumah VARCHAR(60)`, `penghuni_total SMALLINT`, `penghuni_dewasa SMALLINT`, `penghuni_anak SMALLINT`, `tempat_bermain VARCHAR(20)`, `pergaulan_sebaya VARCHAR(40)`, `makan_pagi VARCHAR(20)`, `makan_siang VARCHAR(20)`, `makan_sore VARCHAR(20)`, `makan_sela VARCHAR(40)`, `hubungan_ayah VARCHAR(30)`, `hubungan_ibu VARCHAR(30)`, `hubungan_saudara VARCHAR(30)`, `bak_mandiri VARCHAR(40)`, `bab_mandiri VARCHAR(40)`, `tidur_malam_jam VARCHAR(10)`, `bangun_pagi_jam VARCHAR(10)`, `tidur_siang_mulai VARCHAR(10)`, `tidur_siang_selesai VARCHAR(10)`, `kualitas_tidur_malam VARCHAR(40)`, `frekuensi_tidur_siang VARCHAR(40)`, `kencing_tidur VARCHAR(20)`, `mulut_tidur VARCHAR(30)`, `catatan_tidur TEXT`
   - Kesehatan & tumbuh kembang (Bagian C): `kondisi_kandungan VARCHAR(30)`, `ket_kandungan TEXT`, `perkembangan_12bln VARCHAR(30)`, `ket_perkembangan TEXT`, `disusui_oleh VARCHAR(30)`, `lama_asi SMALLINT`, `jenis_susu VARCHAR(40)`, `makanan_tambahan TEXT`, `kelainan_tubuh TEXT`, `bakat_anak TEXT`, `penyakit_keras TEXT`, `imunisasi TEXT[] NOT NULL DEFAULT '{}'`, `imunisasi_lainnya TEXT`

6. **`ppdb_disease_histories`** (Relasi **1-to-Many** ke `ppdb_registrations` `ON DELETE CASCADE`):
   - `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`
   - `registration_id UUID NOT NULL REFERENCES ppdb_registrations(id) ON DELETE CASCADE`
   - `jenis_penyakit VARCHAR(150) NOT NULL`
   - `waktu_menderita VARCHAR(80)`
   - `lama_menderita VARCHAR(80)`
   - `sort_order SMALLINT NOT NULL DEFAULT 0`

7. **`ppdb_documents`** (Relasi **1-to-Many** ke `ppdb_registrations` `ON DELETE CASCADE`):
   - `id UUID PRIMARY KEY DEFAULT gen_random_uuid()`
   - `registration_id UUID REFERENCES ppdb_registrations(id) ON DELETE CASCADE` (bernilai `NULL` sesaat ketika diunggah melalui `/api/ppdb/uploads`, lalu diisi dalam transaksi submit `/api/ppdb/registrations`)
   - `doc_type VARCHAR(10) NOT NULL CHECK (doc_type IN ('akta', 'kk', 'foto'))`
   - `original_name VARCHAR(255) NOT NULL`
   - `mime_type VARCHAR(50) NOT NULL CHECK (mime_type IN ('application/pdf', 'image/jpeg', 'image/png'))`
   - `size_bytes INTEGER NOT NULL CHECK (size_bytes > 0 AND size_bytes <= 2097152)`
   - `sha256_checksum CHAR(64) NOT NULL`
   - `upload_token_hash CHAR(64) NOT NULL` *(keputusan builder untuk mencegah pengaitan dokumen milik pengguna lain saat submit)*
   - `file_data BYTEA NOT NULL`
   - `created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`

8. **`news_articles`**:
   - `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`
   - `slug VARCHAR(180) NOT NULL UNIQUE`
   - `title VARCHAR(220) NOT NULL`
   - `category VARCHAR(30) NOT NULL CHECK (category IN ('Kegiatan', 'Pengumuman', 'Parenting', 'Prestasi'))`
   - `chip_class VARCHAR(30) NOT NULL DEFAULT 'chip-sage'`
   - `excerpt TEXT NOT NULL`
   - `paragraphs TEXT[] NOT NULL`
   - `image_url TEXT`
   - `image_alt TEXT NOT NULL DEFAULT ''`
   - `placeholder_label VARCHAR(100)`
   - `is_featured BOOLEAN NOT NULL DEFAULT false`
   - `is_published BOOLEAN NOT NULL DEFAULT true`
   - `published_date DATE NOT NULL DEFAULT CURRENT_DATE`
   - `author_name VARCHAR(120) NOT NULL`
   - `author_id UUID REFERENCES admins(id) ON DELETE SET NULL`
   - `created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`
   - `updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`

9. **`contact_messages`**:
   - `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`
   - `sender_name VARCHAR(120) NOT NULL`
   - `sender_contact VARCHAR(120) NOT NULL`
   - `topic VARCHAR(80) NOT NULL`
   - `message TEXT NOT NULL`
   - `status VARCHAR(20) NOT NULL DEFAULT 'belum_dibaca' CHECK (status IN ('belum_dibaca', 'sudah_dibaca', 'ditindaklanjuti'))`
   - `created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`
   - `updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()`

### 5.3 Keamanan Upload, Koneksi Pool Serverless & Autentikasi

- **Validasi Berkas Berlapis:** `upload.middleware.js` memakai `multer.memoryStorage()` dengan batas `2 MB`. Selain memeriksa ekstensi dan `mimetype`, service memeriksa **magic bytes** buffer secara langsung (`%PDF-` untuk PDF, `FF D8 FF` untuk JPG/JPEG, `89 50 4E 47 0D 0A 1A 0A` untuk PNG) sehingga file berbahaya yang dipalsukan ekstensinya langsung ditolak (`415 Unsupported Media Type`).
- **Token Klaim Berkas (`upload_token`):** Saat `POST /api/ppdb/uploads` berhasil, server membuat token acak 32 byte, menyimpan hash SHA-256-nya di `upload_token_hash`, dan mengembalikan `{ id, upload_token, doc_type, original_name, size_bytes }`. Saat `POST /api/ppdb/registrations` dipanggil, server memverifikasi `id` + `upload_token` serta memastikan `registration_id IS NULL` sehingga satu berkas tidak bisa diklaim oleh pendaftar lain. Dokumen yatim (`registration_id IS NULL` lebih dari 2 jam) otomatis dibersihkan saat ada unggahan baru.
- **Connection Pooling Ramah Serverless & Supabase:** `database.js` menyimpan instance `pg.Pool` pada variabel modul/global agar di Vercel Fluid Compute koneksi dipakai ulang lintas invocasi hangat (`max: 5` secara default, dapat diatur lewat `DB_POOL_MAX`). Konfigurasi SSL diaktifkan otomatis bila `DB_SSL=true` atau `DATABASE_URL` memuat `sslmode=require`, sehingga perpindahan dari PostgreSQL lokal ke Supabase Transaction/Session Pooler nantinya hanya membutuhkan perubahan `DATABASE_URL` (dan `DB_SSL=true` bila diperlukan).
- **JWT & Password Hashing:** Password admin di-hash menggunakan `bcryptjs` (`12` salt rounds). Login mengembalikan JWT HS256 dengan klaim minimal `{ sub: admin.id, role: admin.role, username: admin.username }` dan masa berlaku `JWT_EXPIRES_IN` (default `8h`). Middleware `authenticate` memvalidasi header `Authorization: Bearer <token>` dan memastikan akun admin masih ada di database; middleware `authorize('admin')` memverifikasi role dari payload server, tidak pernah mempercayai role dari body/query request.
- **Helmet, CORS & Rate Limiting:**
  - `helmet()` aktif dengan penyesuaian `contentSecurityPolicy: false` pada pengembangan statis yang memakai Tailwind Play CDN, Google Fonts, Google Maps iframe, dan Unpkg Lucide agar aset CDN halaman publik tidak terblokir, sambil tetap menjaga header keamanan utama (`X-Content-Type-Options: nosniff`, `X-Frame-Options`, `Referrer-Policy`, dll).
  - `cors()` hanya mengizinkan origin yang terdaftar pada `CORS_ORIGINS` (serta request *same-origin* tanpa header `Origin`).
  - `express-rate-limit` membatasi percobaan login (`POST /api/auth/login`), unggah berkas (`POST /api/ppdb/uploads`), submit PPDB (`POST /api/ppdb/registrations`), dan kirim pesan kontak (`POST /api/contacts`). Pada mode pengujian (`NODE_ENV === 'test'`), batas dapat diuji secara deterministik.

### 5.4 Kontrak Konsistensi REST API

Seluruh endpoint mengembalikan JSON seragam:
- **Sukses:** `{ "success": true, "message": "...", "data": { ... }, "meta": { "page": 1, "limit": 10, "total": 25, "totalPages": 3 } }`
- **Error:** `{ "success": false, "message": "Pesan ramah pengguna dalam Bahasa Indonesia", "errors": [ { "field": "nikAnak", "message": "NIK anak harus 16 digit angka." } ] }`

Daftar lengkap endpoint:
1. `GET /api/health` -> Cek aplikasi & `SELECT 1` PostgreSQL.
2. `POST /api/auth/login` -> Validasi kredensial, kembalikan `{ token, expiresIn, admin }`.
3. `GET /api/auth/me` -> Profil admin yang sedang login.
4. `POST /api/ppdb/uploads` -> Unggah 1 file (`akta` / `kk` / `foto`).
5. `POST /api/ppdb/registrations` -> Simpan pendaftaran PPDB utuh dalam 1 transaksi SQL (`BEGIN ... COMMIT`), kembalikan `{ id, regCode, submittedAt }` beserta ringkasan untuk modal cetak/CSV/WA.
6. `GET /api/admin/ppdb` -> Daftar pendaftar + ringkasan agregat status (`total`, `baru`, `verifikasi`, `diterima`, `ditolak`), mendukung `page`, `limit`, `search`, `status`, `kelompok`, `program`, `sortBy`, `sortOrder`.
7. `GET /api/admin/ppdb/export` -> Unduh rekap seluruh pendaftaran berformat CSV UTF-8 BOM.
8. `GET /api/admin/ppdb/:id` -> Ambil detail lengkap 1 pendaftaran (termasuk orang tua, kesehatan, riwayat penyakit, dan metadata berkas tanpa memuat kolom `BYTEA` besar ke JSON).
9. `PATCH /api/admin/ppdb/:id` -> Perbarui `status` dan `adminNotes` (mencatat `verified_by` dan `verified_at`).
10. `DELETE /api/admin/ppdb/:id` -> Hapus 1 data pendaftaran beserta relasinya.
11. `GET /api/admin/ppdb/documents/:docId` -> Stream biner berkas dari `ppdb_documents.file_data` dengan header `Content-Type` dan `Content-Disposition` yang aman.
12. `GET /api/news` -> Daftar berita publik (`is_published = true`), mendukung `category`, `search`, `featured`, `page`, `limit`, plus menyertakan artikel featured utama bila diminta.
13. `GET /api/news/:slug` -> Detail 1 artikel publik berdasarkan `slug` beserta `related` (3 artikel terbaru lain).
14. `GET /api/admin/news` -> Daftar seluruh artikel (published maupun draft) dengan pagination & pencarian.
15. `POST /api/admin/news` -> Buat artikel berita baru (otomatis menghasilkan `slug` unik jika tidak diisi; jika `is_featured = true`, menonaktifkan flag featured artikel sebelumnya dalam transaksi).
16. `PUT /api/admin/news/:id` -> Perbarui artikel berita.
17. `DELETE /api/admin/news/:id` -> Hapus artikel berita.
18. `POST /api/contacts` -> Simpan pesan kontak dari pengunjung.
19. `GET /api/admin/contacts` -> Daftar pesan kontak masuk (`status`, `search`, `page`, `limit`).
20. `PATCH /api/admin/contacts/:id` -> Perbarui status tindak lanjut pesan kontak.
21. `DELETE /api/admin/contacts/:id` -> Hapus pesan kontak.

### 5.5 Integrasi Frontend & Desain Halaman `/admin.html`

- **Pemisahan Logika API (`assets/js/api.js`):** Seluruh pemanggilan `fetch`, manajemen token JWT admin (`sessionStorage` agar sesi tertutup otomatis saat tab ditutup dan lebih aman dari penyimpanan lintas sesi panjang), dan pemformatan error dipusatkan pada `window.ABA_API`.
- **Halaman Publik Tetap Utuh:**
  - `ppdb.html` + `assets/js/forms.js`: Mempertahankan seluruh tampilan vertikal formulir, sinkronisasi dua arah Kartu Pendaftaran, autosave `localStorage`, cetak A4 `#ppdb-print-sheet`, unduh CSV individu, dan konfirmasi WhatsApp. Saat tombol kirim ditekan: tombol dikunci dalam state memuat (*"Mengunggah berkas (1/2)..."* -> *"Menyimpan pendaftaran..."*), berkas diunggah ke `/api/ppdb/uploads`, data dikirim ke `/api/ppdb/registrations`, lalu modal `#ppdb-modal` tampil menggunakan `regCode` resmi dari database.
  - `berita.html`, `detail-berita.html`, `index.html#berita`, + `assets/js/news.js`: Mengganti sumber data lokal `ARTICLES` dengan `ABA_API.getNews(...)` dan `ABA_API.getNewsBySlug(slug)`, dilengkapi indikator memuat, state kosong (`#news-empty`), dan state gagal memuat dengan tombol *Muat Ulang* tanpa mengubah kelas kartu atau layout grid.
  - `index.html#kontak` + `assets/js/forms.js`: Mengirim pesan ke `POST /api/contacts` dengan state tombol memuat & penanganan error, menampilkan konfirmasi bahwa pesan telah tersimpan di sistem sekolah, dan tetap menampilkan tombol `#contact-wa-direct` untuk chat langsung ke WhatsApp.
- **Halaman Baru `/admin.html` + `assets/js/admin.js`:**
  - Memakai stylesheet `assets/css/style.css`, konfigurasi Tailwind `assets/js/tailwind.config.js`, font Nunito + Inter, dan palet **Opsi B: Ceria Bermain** (`sage`, `cream`, `sun`, `peach`, `ink`).
  - Tampilan sebelum login: Kartu Login Admin Tata Usaha / Kepala Sekolah.
  - Tampilan sesudah login:
    1. Header Admin (identitas pengguna aktif + tombol Keluar + pintasan ke Website Publik).
    2. Navigasi 3 Tab: **Pendaftaran PPDB**, **Berita & Pengumuman**, **Pesan Kontak**.
    3. Tab PPDB: Kartu statistik ringkas (`Total`, `Baru`, `Verifikasi`, `Diterima`, `Ditolak`), bilah pencarian + filter kelompok/status + tombol **Ekspor CSV**, tabel responsif daftar pendaftar + pagination, serta Modal Detail Pendaftar (menampilkan seluruh bagian formulir, tombol unduh/lihat berkas `Akta`/`KK`/`Foto` terautentikasi, form ubah status & catatan TU, tombol **Cetak Formulir Resmi A4** menggunakan `#ppdb-print-sheet`, dan tombol hapus dengan konfirmasi).
    4. Tab Berita: Tombol **Tambah Artikel**, filter/pencarian, tabel artikel (judul, kategori, status terbit, unggulan, tanggal), modal form Buat/Edit Artikel (judul, slug opsional, kategori, penulis, tanggal, URL gambar/alt, ringkasan, isi paragraf, toggle terbit & artikel pilihan), dan hapus artikel.
    5. Tab Pesan Kontak: Filter status (`belum_dibaca`, `sudah_dibaca`, `ditindaklanjuti`), daftar pesan masuk, ubah status cepat, pintasan balas via WhatsApp/email, dan hapus pesan.

### 5.6 Strategi Setup DB Lokal, Seed & Pengujian Nyata (Testing)

- **Penyiapan Database Lokal (`backend/migrations/setup-db.js` - keputusan builder):** Pada mesin pengembangan ini, service `postgresql-x64-17` berjalan aktif di port `5434` dengan autentikasi `scram-sha-256`. Script `npm run db:setup` membaca `DATABASE_URL` dan `DATABASE_URL_TEST` dari `.env`, lalu memeriksa apakah database target (misal `kindergarten_aba` dan `kindergarten_aba_test`) sudah tersedia; jika belum ada dan role memiliki hak `CREATEDB`, script membuatnya otomatis, atau lanjut mulus bila database sudah dibuat manual oleh pengguna melalui pgAdmin/`psql`.
- **Seed Tanpa Kredensial Palsu Hardcoded:** `backend/seeds/run-seed.js` membaca `ADMIN_INITIAL_USERNAME`, `ADMIN_INITIAL_EMAIL`, `ADMIN_INITIAL_PASSWORD`, dan `ADMIN_INITIAL_NAME` dari `.env` lokal saat dijalankan; jika variabel password belum diisi, script memberi petunjuk jelas agar pengembang mengisi password admin pilihannya sendiri di `.env` (tidak ada password default lemah yang ditanam di kode). Ke-9 artikel dari `news.js` di-seed secara idempotent agar konten awal website tetap konsisten.
- **Suite Pengujian Otomatis (`Vitest` + `Supertest`):** Menjalankan pengujian langsung ke database PostgreSQL uji terpisah (`DATABASE_URL_TEST` / database `kindergarten_aba_test` pada instance PostgreSQL 17 lokal) mencakup: koneksi DB, migrasi, login JWT & otorisasi role, validasi Zod & penolakan input rusak, proteksi SQL injection pada parameter pencarian/filter, unggah berkas valid vs file palsu (magic bytes mismatch / ukuran berlebih), siklus penuh CRUD PPDB + unduh berkas privat + ekspor CSV, CRUD Berita, CRUD Pesan Kontak, header keamanan Helmet & CORS, serta pemeriksaan integrasi frontend dengan Playwright.

---

## 6. Keputusan Teknis yang Diserahkan kepada Builder (Left to the Builder)

- Pemecahan fungsi bantu internal di dalam `utils/` dan `repositories/`.
- Angka spesifik batas `express-rate-limit` per jendela waktu (misal 15 percobaan login per 15 menit, 20 pendaftaran/unggah PPDB per jam per IP di produksi) selama ramah bagi orang tua murid yang mengisi formulir normal.
- Urutan kolom detail pada file ekspor CSV Admin (`GET /api/admin/ppdb/export`) selama memuat seluruh informasi inti pendaftaran, orang tua, seragam, kesehatan ringkas, status verifikasi, dan catatan TU.
- Detail penataan skrip npm di `package.json` (`dev`, `start`, `db:migrate`, `db:seed`, `test`).
