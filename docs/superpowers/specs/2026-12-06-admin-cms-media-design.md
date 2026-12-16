# Desain Fitur Pengaturan Tampilan Utama & Unggah Foto dari Dashboard Admin

Tanggal: 2026-12-06
Proyek: Website Resmi & Backend REST API Bustanul Athfal 'Aisyiyah Pacitan

## 1. Tujuan dan Latar Belakang

Saat ini, hanya konten **Berita & Pengumuman** yang dikelola lewat database PostgreSQL dan panel `/admin` (itu pun masih mewajibkan admin mengetik URL/path gambar secara manual). Lima bagian visual utama lainnya masih ditulis statis di file HTML (`index.html`, `profil.html`, `galeri.html`):

1. **Banner Utama (Hero Slideshow)** di Beranda (`index.html`).
2. **Sambutan Kepala Sekolah** di Beranda (`index.html`) dan kartu Kepala Sekolah di Profil (`profil.html`) yang saat ini masih menampilkan placeholder ikon.
3. **Fasilitas Sekolah** di Beranda (`index.html`) dan Profil (`profil.html`), termasuk kartu "Area Bermain Luar Ruang" yang masih kosong fotonya.
4. **Dokumentasi Kegiatan** (grid 5 kartu) di Beranda (`index.html`).
5. **Halaman Galeri** (`galeri.html`) beserta filter kategori dan lightbox.
6. **Foto Artikel Berita** (masih manual URL/path; artikel "Parenting Class" masih menampilkan placeholder).

Tujuan fitur ini adalah memudahkan staf Tata Usaha / admin sekolah mengganti, menambah, mengurutkan, dan mengunggah foto langsung dari dashboard **AdminLTE v4.10.4** (`/admin`) tanpa menyentuh kode HTML, sambil tetap menjaga arsitektur **PostgreSQL murni (`pg`)** yang berjalan mulus baik di localhost (demo UAS) maupun di Vercel production.

## 2. Ruang Lingkup (Goals, Non-Goals, Anti-Goals)

### Goals
- Admin dapat mengunggah gambar (JPG, PNG, WebP, maks. 2 MB) langsung dari browser ke PostgreSQL (`media_assets`) dengan validasi *magic bytes*.
- Admin dapat mengelola 4 area tampilan dalam satu tab **Tampilan & Foto** di sidebar AdminLTE (`/admin`) dengan 4 sub-tab:
  1. **Banner Hero:** CRUD slide foto latar (upload, teks alt, urutan, status aktif) + edit teks utama hero (judul, subjudul, label tombol CTA, baris info).
  2. **Sambutan Kepala Sekolah:** upload/ganti/hapus foto kepala sekolah, edit nama, jabatan, judul sambutan, salam pembuka, dan paragraf sambutan (sinkron ke Beranda `#sambutan` dan kartu Kepala Sekolah di `profil.html`).
  3. **Fasilitas Sekolah:** CRUD kartu fasilitas (upload/hapus foto, judul, deskripsi, urutan, status aktif; sinkron ke Beranda `#fasilitas` dan `profil.html#fasilitas`).
  4. **Galeri & Kegiatan:** CRUD item galeri (upload foto, judul, ringkasan kartu, caption lightbox, kategori `keagamaan | belajar | kreativitas | fasilitas`, urutan, status aktif) serta flag **Tampilkan di Beranda** (`showOnHome`) dan **Kartu Utama Beranda** (`isHomeFeatured`) + badge kegiatan untuk grid 5 kartu di Beranda `#kegiatan`.
- Admin dapat mengunggah foto langsung pada modal **Berita & Pengumuman** (`#admin-news-modal`) dengan pratinjau langsung, sambil tetap mendukung path aset lokal (`assets/images/...`) maupun URL `https://`.
- Halaman publik (`index.html`, `profil.html`, `galeri.html`, `berita.html`, `detail-berita.html`) menampilkan data terbaru dari PostgreSQL tanpa mengubah desain visual, dan tetap menampilkan markup statis HTML sebagai *fallback* bila server sedang offline/gagal.

### Non-Goals
- Tidak mengubah desain visual, tipografi, warna, atau struktur layout 9 halaman publik.
- Tidak menambahkan CMS untuk data statis lain yang tidak diminta (nomor WhatsApp, alamat, link media sosial, struktur tenaga pendidik, sejarah, visi-misi, kurikulum, FAQ, atau biaya PPDB).
- Tidak menggunakan SDK penyimpanan eksternal (`@supabase/supabase-js`, S3, Cloudinary, atau Vercel Blob) agar tetap 100% PostgreSQL murni.

### Anti-Goals
- Menyimpan file upload ke disk lokal (`fs.writeFile`) yang akan gagal di Vercel Serverless (filesystem read-only).
- Memperlonggar CSP (`script-src`) atau menambahkan CDN script pihak ketiga baru.
- Membiarkan orphan blob menumpuk tak terkendali di `media_assets` ketika foto diganti atau item dihapus.
- Mematahkan 65 tes backend yang sudah ada atau merusak fungsionalitas PPDB/Berita/Kontak.

## 3. Pendekatan yang Dipertimbangkan

### Pendekatan 1: Tabel Terstruktur + Upload Media Terpusat (Dipilih)
- **Skema:** 1 tabel penyimpanan biner `media_assets` + 4 tabel konten normal (`site_settings`, `hero_slides`, `school_facilities`, `gallery_items`).
- **Keunggulan:** Admin bebas menambah/mengedit/menghapus slide, fasilitas, dan foto galeri baru; Dokumentasi Kegiatan di Beranda terhubung dengan Galeri lewat flag `show_on_home` sehingga tidak perlu upload dua kali; struktur relasional PostgreSQL rapi untuk demo UAS.
- **Trade-off:** Menambah 1 file migrasi SQL (`003_cms_media_and_content.sql`), 2 grup route baru (`/api/media`, `/api/site-content` + `/api/gallery` + `/api/admin/site-content/*`), serta modul UI baru di `/admin`.

### Pendekatan 2: Slot Foto Tetap (*Replace Image Only*) (Ditolak)
- **Skema:** Hanya 2 tabel (`media_assets` dan `photo_slots` dengan slot kunci tetap).
- **Trade-off:** Terlalu kaku: sekolah tidak bisa menambah foto galeri baru saat ada kegiatan baru, tidak bisa menambah fasilitas/slide baru, dan tidak bisa mengubah nama Kepala Sekolah atau caption foto tanpa membuka HTML.

**Keputusan Pengguna:** Memilih **Pendekatan 1**.

## 4. Batasan Teknis & Keamanan

- **Database Murni:** Hanya driver `pg` dengan *parameterized query* (`$1, $2, ...`), transaksi eksplisit bila menyentuh lebih dari satu pernyataan terkoordinasi.
- **Batas Payload Vercel Serverless:** Batas body Serverless Vercel ~4,5 MB; setiap upload gambar dibatasi maksimal **2 MB** (`2 * 1024 * 1024` byte) dengan `multer.memoryStorage()`.
- **Validasi File Upload Gambar:**
  - Hanya mengizinkan `image/jpeg`, `image/png`, dan `image/webp`.
  - Validasi 3 lapis: ekstensi file (`.jpg`, `.jpeg`, `.png`, `.webp`), MIME header klien, dan *magic bytes* biner:
    - JPEG: `FF D8 FF`
    - PNG: `89 50 4E 47 0D 0A 1A 0A`
    - WebP: byte `0..3` = `RIFF` dan byte `8..11` = `WEBP` (minimal 12 byte)
  - Nama asli disanitasi menggunakan helper `sanitizeOriginalName`.
- **Autentikasi & Rate Limit:**
  - `POST /api/admin/media` dan semua `/api/admin/site-content/*` wajib JWT `requireAdmin` dan dibatasi `adminCmsRateLimiter` (maks. 60 request per 15 menit per IP, berbasis tabel `rate_limit_counters` PostgreSQL).
  - `GET /api/media/:id` bersifat publik (agar `<img>` di halaman publik dan admin dapat memuatnya langsung tanpa token), dengan header `X-Content-Type-Options: nosniff`, `Cross-Origin-Resource-Policy: same-origin`, `ETag` (berbasis `sha256_checksum`), dukungan `If-None-Match` -> `304 Not Modified`, dan `Cache-Control: public, max-age=31536000, immutable` (aman karena tiap upload baru menghasilkan UUID baru).
- **Kebersihan Penyimpanan (Orphan Media Cleanup):**
  - Ketika admin mengganti foto atau menghapus slide, fasilitas, galeri, atau foto kepala sekolah yang sebelumnya menunjuk ke `media_id` (atau URL `/api/media/<uuid>` pada berita), service mengecek apakah UUID tersebut masih direferensikan di salah satu tabel (`hero_slides`, `school_facilities`, `gallery_items`, `site_settings`, `news_articles`). Jika tidak ada referensi tersisa, baris `media_assets` tersebut dihapus otomatis.
- **Whitelist URL Gambar:**
  - Regex validasi di backend (`news.validator.js` dan `siteContent.validator.js`) serta `safeImageUrl` di frontend (`news.js`, `site-content.js`, `gallery.js`, `admin.js`) mengizinkan:
    - `https://...` atau `http://...`
    - `assets/images/...` atau `/assets/images/...`
    - `/api/media/<uuid-v4-format>` (`^\/api\/media\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$`)
  - Menolak `javascript:`, `data:`, `blob:`, path traversal (`..`), atau karakter kontrol.
- **Keamanan Frontend & Aksesibilitas:**
  - Seluruh teks dinamis di-escape (`escapeHtml` / `textContent`) untuk mencegah XSS.
  - Tidak ada perubahan pada `CSP_DIRECTIVES` (`img-src 'self' data: blob: https:` sudah mengizinkan `/api/media/:id` same-origin).
  - Semua kontrol baru di `/admin` mempertahankan target sentuh minimal `44x44px` di mobile (`375px`), 0 overflow horizontal, dan 0 em dash (`U+2014`).

## 5. Skema Database PostgreSQL (`backend/migrations/003_cms_media_and_content.sql`)

```sql
CREATE TABLE IF NOT EXISTS media_assets (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(50) NOT NULL CHECK (mime_type IN ('image/jpeg', 'image/png', 'image/webp')),
  size_bytes INTEGER NOT NULL CHECK (size_bytes > 0 AND size_bytes <= 2097152),
  sha256_checksum CHAR(64) NOT NULL,
  file_data BYTEA NOT NULL,
  uploaded_by UUID REFERENCES admins(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS site_settings (
  key VARCHAR(80) PRIMARY KEY,
  value JSONB NOT NULL,
  updated_by UUID REFERENCES admins(id) ON DELETE SET NULL,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS hero_slides (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  image_url TEXT NOT NULL,
  media_id UUID REFERENCES media_assets(id) ON DELETE SET NULL,
  alt_text VARCHAR(250) NOT NULL,
  sort_order INTEGER NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS school_facilities (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  image_url TEXT,
  media_id UUID REFERENCES media_assets(id) ON DELETE SET NULL,
  image_alt VARCHAR(250) NOT NULL DEFAULT '',
  placeholder_icon VARCHAR(40) NOT NULL DEFAULT 'trees',
  sort_order INTEGER NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS gallery_items (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  short_description VARCHAR(220) NOT NULL DEFAULT '',
  caption TEXT NOT NULL,
  category VARCHAR(30) NOT NULL CHECK (category IN ('keagamaan', 'belajar', 'kreativitas', 'fasilitas')),
  image_url TEXT NOT NULL,
  media_id UUID REFERENCES media_assets(id) ON DELETE SET NULL,
  image_alt VARCHAR(250) NOT NULL DEFAULT '',
  show_on_home BOOLEAN NOT NULL DEFAULT false,
  is_home_featured BOOLEAN NOT NULL DEFAULT false,
  home_badge VARCHAR(60) NOT NULL DEFAULT '',
  sort_order INTEGER NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_hero_slides_active_order
  ON hero_slides (is_active, sort_order ASC, id ASC);

CREATE INDEX IF NOT EXISTS idx_facilities_active_order
  ON school_facilities (is_active, sort_order ASC, id ASC);

CREATE INDEX IF NOT EXISTS idx_gallery_active_order
  ON gallery_items (is_active, sort_order ASC, id ASC);

CREATE INDEX IF NOT EXISTS idx_gallery_home
  ON gallery_items (show_on_home, is_home_featured DESC, sort_order ASC, id ASC)
  WHERE is_active = true AND show_on_home = true;

CREATE UNIQUE INDEX IF NOT EXISTS idx_gallery_single_home_featured
  ON gallery_items (is_home_featured)
  WHERE is_home_featured = true;
```

### Seed Data Awal (`backend/seeds/run-seed.js`)
Menambahkan fungsi idempoten `seedSiteContent(pool)` yang dipanggil oleh `npm run db:seed`:
- `site_settings` (`ON CONFLICT (key) DO NOTHING`):
  - `hero_content`: judul `"Tumbuh ceria, berakhlak mulia, siap bersekolah."`, subjudul, label tombol `"Daftar PPDB 2027/2028"`, `"Kenali Sekolah Kami"`, info `"Usia 4-6 tahun (Kelompok A & B)"`.
  - `principal_greeting`: `photoUrl: null`, `photoMediaId: null`, `photoAlt: "Foto Kepala Bustanul Athfal Aisyiyah Pacitan"`, `name: "Pimpinan Bustanul Athfal Aisyiyah Pacitan"`, `role: "Kepala Sekolah"`, `heading: "Tumbuh bersama dalam kebiasaan baik setiap hari"`, `salutation: "Assalamu'alaikum warahmatullahi wabarakatuh,"`, dan 2 paragraf sambutan yang ada saat ini. Satu pasang field `name` dan `role` ini dipakai konsisten di kartu placeholder (bila foto belum diunggah), tanda tangan sambutan Beranda, dan kartu Kepala Sekolah di `profil.html`.
- `hero_slides` (hanya insert jika `COUNT(*) = 0`): 4 foto hero default (`hero-main.jpg`, `manasik-haji.jpg`, `about-1.jpg`, `senam-pagi.jpg`).
- `school_facilities` (hanya insert jika `COUNT(*) = 0`): 4 fasilitas default (`Ruang Kelas Nyaman`, `Area Bermain Luar Ruang` dengan `image_url = null`, `Pojok Baca & Literasi`, `Mushola Mini`).
- `gallery_items` (hanya insert jika `COUNT(*) = 0`): 13 item galeri default persis seperti di `galeri.html`, dengan 5 item ditandai `show_on_home = true`:
  - `Manasik Haji Cilik` (`is_home_featured = true`, `home_badge = 'Kegiatan Keagamaan'`)
  - `Senam Pagi Ceria`, `Kriya & Kreativitas`, `Market Day Anak`, `Berkebun & Cinta Alam` (`is_home_featured = false`).

## 6. Kontrak REST API

### Endpoint Publik
| Method | Path | Deskripsi |
| :--- | :--- | :--- |
| `GET` | `/api/media/:id` | Mengembalikan file biner gambar dari `media_assets` dengan `Content-Type`, `ETag`, `Cache-Control: public, max-age=31536000, immutable`, `304` jika `If-None-Match` cocok. |
| `GET` | `/api/site-content` | Mengembalikan gabungan konten aktif untuk Beranda & Profil: `{ hero, heroSlides, principalGreeting, facilities, homeActivities }`. Header `Cache-Control: no-cache`. |
| `GET` | `/api/gallery` | Mengembalikan daftar `gallery_items` aktif (`?category=semua|keagamaan|belajar|kreativitas|fasilitas`). Header `Cache-Control: no-cache`. |

Aturan `homeActivities` pada `GET /api/site-content`:
- Mengambil maksimal 5 item `gallery_items` yang `is_active = true AND show_on_home = true`, diurutkan `is_home_featured DESC, sort_order ASC, id ASC`. Item pertama menjadi kartu besar (featured bento), 4 sisanya menjadi kartu kecil.

### Endpoint Admin (Wajib `Authorization: Bearer <token>`)
| Method | Path | Deskripsi |
| :--- | :--- | :--- |
| `POST` | `/api/admin/media` | Upload 1 gambar (`multipart/form-data`, field `file`). Validasi JPG/PNG/WebP maks. 2 MB + magic bytes. Return `201`: `{ id, url: "/api/media/<id>", originalName, mimeType, sizeBytes }`. |
| `GET` | `/api/admin/site-content` | Mengambil seluruh data CMS untuk dashboard admin (`hero`, `heroSlides`, `principalGreeting`, `facilities`, `galleryItems`, termasuk yang nonaktif). |
| `PUT` | `/api/admin/site-content/hero` | Memperbarui teks `hero_content` di `site_settings`. |
| `POST` | `/api/admin/site-content/hero-slides` | Menambah slide banner baru. |
| `PUT` | `/api/admin/site-content/hero-slides/:id` | Memperbarui foto/alt/urutan/status aktif slide banner. Menolak dengan `400` jika mencoba menonaktifkan (`isActive: false`) satu-satunya slide aktif yang tersisa (dicek dalam transaksi dengan row lock). |
| `DELETE` | `/api/admin/site-content/hero-slides/:id` | Menghapus slide banner. Menolak dengan `400` jika slide yang dihapus adalah satu-satunya slide **aktif** yang tersisa (slide nonaktif tetap boleh dihapus bebas). |
| `PUT` | `/api/admin/site-content/principal` | Memperbarui data & foto `principal_greeting` di `site_settings` (mengizinkan `photoUrl: null` untuk kembali ke placeholder). |
| `POST` | `/api/admin/site-content/facilities` | Menambah fasilitas sekolah baru. |
| `PUT` | `/api/admin/site-content/facilities/:id` | Memperbarui fasilitas (foto boleh `null` untuk placeholder, judul, deskripsi, urutan, aktif). |
| `DELETE` | `/api/admin/site-content/facilities/:id` | Menghapus fasilitas. |
| `POST` | `/api/admin/site-content/gallery` | Menambah item galeri baru (aturan transaksi batas maksimal 5 foto Beranda & 1 foto Utama Beranda di bawah). |
| `PUT` | `/api/admin/site-content/gallery/:id` | Memperbarui item galeri (aturan transaksi sama). |
| `DELETE` | `/api/admin/site-content/gallery/:id` | Menghapus item galeri. |

Aturan transaksi invariant untuk `gallery_items` pada `POST` dan `PUT`:
- Jika `isActive === false`, server otomatis menyetel `show_on_home = false` dan `is_home_featured = false` agar item nonaktif tidak memakan kuota Beranda.
- Jika `isHomeFeatured === true`, server otomatis memaksa `show_on_home = true` dan `is_active = true`, lalu menonaktifkan `is_home_featured = false` pada baris lain di transaksi yang sama.
- Kuota **maksimal 5 item aktif** dengan `show_on_home = true` dijaga secara transaksional (`SELECT id FROM gallery_items WHERE is_active = true AND show_on_home = true FOR UPDATE`): jika operasi akan menghasilkan > 5 item (kecuali item tersebut sudah termasuk 5 item saat ini), server menolak dengan HTTP `400` dan pesan jelas *"Maksimal 5 foto galeri yang dapat ditampilkan di Beranda. Nonaktifkan opsi Tampil di Beranda pada salah satu foto lain terlebih dahulu."*
- Di UI AdminLTE tab **Galeri & Kegiatan**, disediakan filter cepat **"Tampil di Beranda (X/5)"** dan tombol toggle 1-klik untuk melepas/memasang tampilan di Beranda dengan mudah.

### Pembaruan Berita
- `news.validator.js`: Memperluas `IMAGE_URL_SCHEME_REGEX` agar menerima `/api/media/<uuid>`.
- `news.service.js`: Saat artikel dihapus atau `image_url` diganti dari `/api/media/<uuid-lama>` ke nilai lain, jalankan `deleteMediaIfUnreferenced` pada `<uuid-lama>` agar tidak ada file yatim.

## 7. Hidrasi Frontend Publik

- **Modul baru `assets/js/site-content.js`:**
  - Dimuat dengan `defer` setelah `api.js` pada `index.html` dan `profil.html`.
  - Memanggil `window.ABA_API.getSiteContent()` satu kali saat halaman dimuat.
  - Jika API gagal atau mengembalikan daftar kosong untuk suatu bagian, DOM HTML statis yang sudah ada dipertahankan tanpa error ke pengunjung.
  - Pada `index.html`:
    - Memperbarui `#hero-bg-stack` dengan slide aktif lalu memanggil `window.ABA.refreshHeroCarousel()` (diekspos dari `assets/js/main.js`) agar counter `1 / N`, tombol prev/next, dan autoplay 3 detik sinkron dengan jumlah slide baru.
    - Memperbarui teks hero (`#hero-heading`, `#hero-subtitle`, `#hero-cta-primary`, `#hero-cta-secondary`, `#hero-info-line`).
    - Memperbarui `#sambutan` (jika `photoUrl` ada, render `<img class="w-full h-full object-cover">` dalam bingkai `aspect-[4/5] rounded-lg overflow-hidden border border-sage-200`; jika kosong, tampilkan kartu placeholder bawaan; serta perbarui nama, jabatan, judul, salam, dan paragraf).
    - Memperbarui `#facilities-track` dengan kartu fasilitas aktif (foto atau placeholder ikon Lucide bila `imageUrl` kosong), lalu memanggil `window.ABA.refreshFacilitiesSlider()` dan `window.lucide.createIcons()`.
    - Memperbarui `#home-activities-grid` (grid 5 kartu bento dari `homeActivities`: item ke-1 sebagai kartu besar `sm:col-span-2 md:col-span-2 md:row-span-2` dengan badge & caption, item ke-2..5 sebagai 4 kartu kecil).
  - Pada `profil.html`:
    - Memperbarui `#profil-principal-card` (foto bundar `w-24 h-24 rounded-full object-cover` jika ada, nama, dan jabatan) serta `#profil-facilities-grid` dengan daftar fasilitas aktif yang sama.
- **Pembaruan `galeri.html` dan `assets/js/gallery.js`:**
  - Menambahkan `<script defer src="assets/js/api.js"></script>` sebelum `gallery.js` dan `id="gallery-grid"` pada container grid galeri.
  - Saat dimuat, `gallery.js` mengambil `window.ABA_API.getGallery()`. Jika berhasil dan ada data, me-render ulang seluruh `<figure data-gallery-item ...>` ke `#gallery-grid`, memperbarui array `items`, mengikat ulang event klik lightbox, dan menjalankan ulang `applyFilter(activeFilter)` agar filter kategori & navigasi keyboard lightbox bekerja mulus. Jika gagal, tetap menggunakan 13 `<figure>` statis yang sudah ada.
- **Pembaruan `assets/js/news.js`:**
  - Memperbarui `safeImageUrl` agar menerima `/api/media/<uuid>` (format UUID standar) selain `assets/images/...` dan `https://...`.

## 8. Antarmuka Dashboard AdminLTE v4.10.4 (`/admin`)

- **Sidebar:** Menambahkan 1 item tab baru di grup `MENU PENGELOLAAN`:
  - **Tampilan & Foto** (`#tab-btn-appearance`, ikon `image`, membuka `#panel-appearance`).
- **Struktur `#panel-appearance`:**
  - Card AdminLTE `card-primary card-outline card-tabs` dengan 4 sub-tab `nav-tabs`:
    1. **Banner Hero:**
       - Kartu daftar slide (thumbnail 16:9, teks alt, urutan, badge Aktif/Nonaktif, tombol Edit & Hapus) + tombol **Tambah Slide**.
       - Form ringkas edit teks judul/subjudul/CTA Hero + tombol **Simpan Teks Hero**.
    2. **Sambutan Kepala Sekolah:**
       - Kolom kiri: pratinjau foto potret `4:5` + tombol **Unggah Foto Kepsek** (JPG/PNG/WebP maks. 2 MB) + tombol **Hapus Foto** (kembali ke placeholder).
       - Kolom kanan: input Nama Lengkap, Jabatan, Judul Sambutan, Salam Pembuka, Isi Sambutan (1 baris kosong = paragraf baru), tombol **Simpan Sambutan**.
    3. **Fasilitas Sekolah:**
       - Grid kartu fasilitas dengan pratinjau foto (atau badge "Belum ada foto"), judul, deskripsi, urutan, tombol **Edit** & **Hapus**, serta tombol **Tambah Fasilitas**.
    4. **Galeri & Kegiatan:**
       - Filter kategori (`Semua`, `Keagamaan`, `Belajar`, `Kreativitas`, `Fasilitas`) + info jumlah foto yang tampil di Beranda (`X / 5 foto di Beranda`).
       - Grid/tabel foto galeri dengan thumbnail, kategori, badge **Tampil di Beranda** / **Utama Beranda**, tombol **Edit** & **Hapus**, serta tombol **Tambah Foto Galeri**.
- **Modal Editor CMS (`#admin-cms-modal`):**
  - Satu modal Bootstrap 5 / AdminLTE reusable (menggunakan mekanisme `modalStack` yang sudah ada agar kompatibel dengan modal konfirmasi hapus dan focus trap) untuk Tambah/Edit **Slide Hero**, **Fasilitas**, atau **Galeri**.
  - Komponen upload gambar standar di dalam modal: pratinjau langsung, tombol pilih file (`accept="image/jpeg,image/png,image/webp"`), indikator progres upload, pesan error validasi ukuran/format di klien sebelum kirim, dan tombol hapus foto (khusus Fasilitas yang fotonya opsional).
- **Modal Berita (`#admin-news-modal`):**
  - Menambahkan blok **Unggah Foto Berita** (pratinjau + tombol pilih file JPG/PNG/WebP maks. 2 MB + tombol hapus foto) tepat di atas input `URL / Path Gambar` sehingga admin cukup memilih file foto dari laptop/HP untuk mengganti foto berita (termasuk mengisi foto artikel "Parenting Class").

## 9. Keputusan Desain yang Ditetapkan

- **Urutan item:** Memakai angka integer `sortOrder` sederhana (lebih ringan dan reliabel di mobile dibanding drag-and-drop kompleks).
- **Minimal 1 slide Hero aktif:** Ditegakkan pada `PUT` (tidak bisa menonaktifkan slide aktif terakhir) maupun `DELETE` (tidak bisa menghapus slide aktif terakhir, sedangkan slide nonaktif tetap bisa dihapus) agar banner utama tidak pernah kosong atau diam-diam kembali ke foto statis lama.
- **Kuota 5 foto Beranda pada Galeri:** Maksimal 5 foto galeri aktif dapat dicentang `Tampil di Beranda` (1 kartu utama besar + 4 kartu kecil). Jika sudah 5/5, admin diberi pesan `400` yang jelas serta filter cepat `Di Beranda` untuk melepas centang foto lama dulu, sehingga tidak ada foto yang diam-diam tergeser tanpa sepengetahuan admin.
- **Satu field Nama & Jabatan Kepsek:** `principal_greeting` memakai satu `name` dan satu `role` yang otomatis sinkron di Beranda `#sambutan` dan kartu Kepala Sekolah di `profil.html`.
- **Pembersihan Media Yatim:** Server otomatis menghapus baris `media_assets` lama yang tidak lagi direferensikan di tabel mana pun saat foto diganti atau item dihapus; selain itu disediakan endpoint `DELETE /api/admin/media/:id` (hanya menghapus jika tidak direferensikan) agar upload yang dibatalkan dari modal admin bisa langsung dibersihkan.
- **Sinkronisasi `profil.html`:** Foto/nama Kepala Sekolah dan daftar Fasilitas di `profil.html` ikut otomatis terhubung ke database tanpa memerlukan tab admin terpisah.

## 10. Strategi Pengujian & Deployment

1. **Migrasi & Seed Lokal:** Jalankan `npm run db:migrate` dan `npm run db:seed` terhadap database dev (`kindergarten_aba`) dan test (`kindergarten_aba_test`).
2. **Tes Backend Otomatis (`backend/tests/cms-media.test.js`):**
   - Upload valid JPG, PNG, WebP -> `201` + `GET /api/media/:id` mengembalikan bytes identik, `ETag`, `304 Not Modified`, `nosniff`.
   - Tolak non-admin (`401`), file > 2 MB (`413`), file palsu / magic bytes tidak cocok (`415`), SVG/HTML/PDF di endpoint media gambar (`415`).
   - CRUD lengkap Hero Slides, Hero Content, Principal Greeting, Facilities, Gallery (termasuk invariant 1 `isHomeFeatured` dan orphan media cleanup).
   - Berita menerima `/api/media/<uuid>` dan membersihkan media lama saat diganti/dihapus.
   - Seluruh 65 tes lama tetap lulus.
3. **Playwright E2E & Visual Audit (`1440px` & `375px`):**
   - Login `/admin`, buka tab **Tampilan & Foto**, upload foto uji ke Sambutan Kepsek, Fasilitas, Galeri (lepas centang 1 foto lama lalu centang Tampil di Beranda pada foto uji baru agar sesuai aturan maks. 5 foto Beranda), Hero Slide, dan Berita; verifikasi perubahan tampil langsung di `index.html`, `profil.html`, `galeri.html`, dan `berita.html`; kembalikan status awal & bersihkan data uji; cek 0 error konsol, 0 CSP violation, 0 overflow mobile, semua tap target `>= 44px`.
4. **Deployment Production:**
   - Jalankan migrasi `003_cms_media_and_content.sql` dan `seedSiteContent` ke database production Supabase PostgreSQL (melalui `DATABASE_URL` murni, tanpa merusak data PPDB/Berita/Admin yang sudah ada).
   - `npm run build`, `vercel --prod --yes`, perbarui alias `aba-pacitan.vercel.app`, dan verifikasi live endpoints + halaman publik & `/admin`.
