<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS schema_migrations (
  filename VARCHAR(255) PRIMARY KEY,
  applied_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS admins (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'admin' CHECK (role IN ('admin')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE SEQUENCE IF NOT EXISTS ppdb_reg_seq START WITH 1 INCREMENT BY 1;

CREATE TABLE IF NOT EXISTS ppdb_registrations (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  reg_code VARCHAR(25) NOT NULL UNIQUE,
  academic_year VARCHAR(9) NOT NULL DEFAULT '2026/2027',
  status VARCHAR(20) NOT NULL DEFAULT 'baru' CHECK (status IN ('baru', 'verifikasi', 'diterima', 'ditolak')),
  admin_notes TEXT,
  verified_by UUID REFERENCES admins(id) ON DELETE SET NULL,
  verified_at TIMESTAMPTZ,
  kelompok_belajar VARCHAR(20) NOT NULL CHECK (kelompok_belajar IN ('kelompok-a', 'kelompok-b')),
  program_kelas VARCHAR(60) NOT NULL,
  ukuran_hijau VARCHAR(5) NOT NULL,
  ukuran_batik VARCHAR(5) NOT NULL,
  ukuran_olga VARCHAR(5) NOT NULL,
  penghasilan_sebulan VARCHAR(60) NOT NULL,
  email_ortu VARCHAR(120),
  rencana_bayar VARCHAR(60) NOT NULL,
  saluran_bayar VARCHAR(80) NOT NULL,
  penandatangan_pernyataan VARCHAR(20) NOT NULL CHECK (penandatangan_pernyataan IN ('Ayah', 'Ibu', 'Wali Lainnya')),
  persetujuan BOOLEAN NOT NULL DEFAULT true CHECK (persetujuan = true),
  nama_anak VARCHAR(150) NOT NULL,
  nama_panggilan VARCHAR(80),
  nik_anak CHAR(16) NOT NULL,
  jenis_kelamin VARCHAR(15) NOT NULL CHECK (jenis_kelamin IN ('Laki-laki', 'Perempuan')),
  agama_anak VARCHAR(20) NOT NULL DEFAULT 'Islam',
  tempat_lahir VARCHAR(100) NOT NULL,
  tanggal_lahir DATE NOT NULL,
  alamat_jalan TEXT NOT NULL,
  alamat_rt VARCHAR(5) NOT NULL,
  alamat_rw VARCHAR(5) NOT NULL,
  desa_kelurahan VARCHAR(100) NOT NULL,
  kecamatan VARCHAR(100) NOT NULL,
  kabupaten VARCHAR(100) NOT NULL,
  kode_pos VARCHAR(10),
  no_whatsapp VARCHAR(25) NOT NULL,
  jumlah_saudara SMALLINT,
  status_anak VARCHAR(40) NOT NULL DEFAULT 'Orang Tua Lengkap',
  asal_sekolah VARCHAR(150),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS ppdb_parents (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  registration_id UUID NOT NULL REFERENCES ppdb_registrations(id) ON DELETE CASCADE,
  parent_role VARCHAR(10) NOT NULL CHECK (parent_role IN ('ayah', 'ibu', 'wali')),
  relation_status VARCHAR(60) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  birth_place VARCHAR(100),
  birth_date DATE,
  nik CHAR(16),
  education VARCHAR(60),
  occupation VARCHAR(120) NOT NULL,
  phone VARCHAR(25) NOT NULL,
  UNIQUE (registration_id, parent_role)
);

CREATE TABLE IF NOT EXISTS ppdb_family_health (
  registration_id UUID PRIMARY KEY REFERENCES ppdb_registrations(id) ON DELETE CASCADE,
  status_rumah VARCHAR(60),
  penghuni_total SMALLINT,
  penghuni_dewasa SMALLINT,
  penghuni_anak SMALLINT,
  tempat_bermain VARCHAR(20),
  pergaulan_sebaya VARCHAR(40),
  makan_pagi VARCHAR(20),
  makan_siang VARCHAR(20),
  makan_sore VARCHAR(20),
  makan_sela VARCHAR(40),
  hubungan_ayah VARCHAR(30),
  hubungan_ibu VARCHAR(30),
  hubungan_saudara VARCHAR(30),
  bak_mandiri VARCHAR(40),
  bab_mandiri VARCHAR(40),
  tidur_malam_jam VARCHAR(10),
  bangun_pagi_jam VARCHAR(10),
  tidur_siang_mulai VARCHAR(10),
  tidur_siang_selesai VARCHAR(10),
  kualitas_tidur_malam VARCHAR(40),
  frekuensi_tidur_siang VARCHAR(40),
  kencing_tidur VARCHAR(20),
  mulut_tidur VARCHAR(30),
  catatan_tidur TEXT,
  kondisi_kandungan VARCHAR(30),
  ket_kandungan TEXT,
  perkembangan_12bln VARCHAR(30),
  ket_perkembangan TEXT,
  disusui_oleh VARCHAR(30),
  lama_asi SMALLINT,
  jenis_susu VARCHAR(40),
  makanan_tambahan TEXT,
  kelainan_tubuh TEXT,
  bakat_anak TEXT,
  penyakit_keras TEXT,
  imunisasi TEXT[] NOT NULL DEFAULT '{}',
  imunisasi_lainnya TEXT
);

CREATE TABLE IF NOT EXISTS ppdb_disease_histories (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  registration_id UUID NOT NULL REFERENCES ppdb_registrations(id) ON DELETE CASCADE,
  jenis_penyakit VARCHAR(150) NOT NULL,
  waktu_menderita VARCHAR(80),
  lama_menderita VARCHAR(80),
  sort_order SMALLINT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS ppdb_documents (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  registration_id UUID REFERENCES ppdb_registrations(id) ON DELETE CASCADE,
  doc_type VARCHAR(10) NOT NULL CHECK (doc_type IN ('akta', 'kk', 'foto')),
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(50) NOT NULL CHECK (mime_type IN ('application/pdf', 'image/jpeg', 'image/png')),
  size_bytes INTEGER NOT NULL CHECK (size_bytes > 0 AND size_bytes <= 2097152),
  sha256_checksum CHAR(64) NOT NULL,
  upload_token_hash CHAR(64) NOT NULL,
  file_data BYTEA NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS news_articles (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  slug VARCHAR(180) NOT NULL UNIQUE,
  title VARCHAR(220) NOT NULL,
  category VARCHAR(30) NOT NULL CHECK (category IN ('Kegiatan', 'Pengumuman', 'Parenting', 'Prestasi')),
  chip_class VARCHAR(30) NOT NULL DEFAULT 'chip-sage',
  excerpt TEXT NOT NULL,
  paragraphs TEXT[] NOT NULL,
  image_url TEXT,
  image_alt TEXT NOT NULL DEFAULT '',
  placeholder_label VARCHAR(100),
  is_featured BOOLEAN NOT NULL DEFAULT false,
  is_published BOOLEAN NOT NULL DEFAULT true,
  published_date DATE NOT NULL DEFAULT CURRENT_DATE,
  author_name VARCHAR(120) NOT NULL,
  author_id UUID REFERENCES admins(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS contact_messages (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  sender_name VARCHAR(120) NOT NULL,
  sender_contact VARCHAR(120) NOT NULL,
  topic VARCHAR(80) NOT NULL,
  message TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'belum_dibaca' CHECK (status IN ('belum_dibaca', 'sudah_dibaca', 'ditindaklanjuti')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_ppdb_nik_anak ON ppdb_registrations (nik_anak, academic_year);
CREATE INDEX IF NOT EXISTS idx_ppdb_status_created ON ppdb_registrations (status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_ppdb_docs_registration ON ppdb_documents (registration_id);
CREATE INDEX IF NOT EXISTS idx_ppdb_docs_orphan ON ppdb_documents (created_at) WHERE registration_id IS NULL;
CREATE INDEX IF NOT EXISTS idx_news_published_date ON news_articles (is_published, published_date DESC, id DESC);
CREATE INDEX IF NOT EXISTS idx_news_category ON news_articles (category);
CREATE INDEX IF NOT EXISTS idx_contact_status_created ON contact_messages (status, created_at DESC);
SQL);
    }

    public function down(): void
    {
        // Non-destructive: intentionally no-op
    }
};
