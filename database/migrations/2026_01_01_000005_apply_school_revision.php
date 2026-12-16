<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE ppdb_registrations
  ADD COLUMN IF NOT EXISTS registration_mode VARCHAR(20) NOT NULL DEFAULT 'lengkap',
  ADD COLUMN IF NOT EXISTS nama_orang_tua VARCHAR(150);

ALTER TABLE ppdb_registrations
  DROP CONSTRAINT IF EXISTS ppdb_registrations_registration_mode_check;

ALTER TABLE ppdb_registrations
  ADD CONSTRAINT ppdb_registrations_registration_mode_check
  CHECK (registration_mode IN ('lengkap', 'ringkas'));

ALTER TABLE ppdb_registrations
  ALTER COLUMN kelompok_belajar DROP NOT NULL,
  ALTER COLUMN program_kelas DROP NOT NULL,
  ALTER COLUMN ukuran_hijau DROP NOT NULL,
  ALTER COLUMN ukuran_batik DROP NOT NULL,
  ALTER COLUMN ukuran_olga DROP NOT NULL,
  ALTER COLUMN penghasilan_sebulan DROP NOT NULL,
  ALTER COLUMN rencana_bayar DROP NOT NULL,
  ALTER COLUMN saluran_bayar DROP NOT NULL,
  ALTER COLUMN penandatangan_pernyataan DROP NOT NULL,
  ALTER COLUMN nik_anak DROP NOT NULL,
  ALTER COLUMN jenis_kelamin DROP NOT NULL,
  ALTER COLUMN agama_anak DROP NOT NULL,
  ALTER COLUMN tempat_lahir DROP NOT NULL,
  ALTER COLUMN tanggal_lahir DROP NOT NULL,
  ALTER COLUMN alamat_rt DROP NOT NULL,
  ALTER COLUMN alamat_rw DROP NOT NULL,
  ALTER COLUMN desa_kelurahan DROP NOT NULL,
  ALTER COLUMN kecamatan DROP NOT NULL,
  ALTER COLUMN kabupaten DROP NOT NULL,
  ALTER COLUMN status_anak DROP NOT NULL;

ALTER TABLE ppdb_documents
  DROP CONSTRAINT IF EXISTS ppdb_documents_doc_type_check;

ALTER TABLE ppdb_documents
  ALTER COLUMN doc_type TYPE VARCHAR(20);

ALTER TABLE ppdb_documents
  ADD CONSTRAINT ppdb_documents_doc_type_check
  CHECK (doc_type IN ('akta', 'kk', 'foto', 'bukti_bayar'));

ALTER TABLE ppdb_documents
  DROP CONSTRAINT IF EXISTS ppdb_documents_mime_type_check;

ALTER TABLE ppdb_documents
  ADD CONSTRAINT ppdb_documents_mime_type_check
  CHECK (mime_type IN ('application/pdf', 'image/jpeg', 'image/png', 'image/webp'));

CREATE TABLE IF NOT EXISTS school_achievements (
  id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  achievement_year VARCHAR(20) NOT NULL,
  category VARCHAR(60) NOT NULL DEFAULT 'Prestasi Sekolah',
  image_url TEXT,
  media_id UUID REFERENCES media_assets(id) ON DELETE SET NULL,
  image_alt VARCHAR(250) NOT NULL DEFAULT '',
  sort_order INTEGER NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_achievements_active_order
  ON school_achievements (is_active, achievement_year DESC, sort_order ASC, id DESC);

UPDATE site_settings
SET value = jsonb_set(value, '{heading}', '"Bisa, Hebat, Gembira, Siap Bersekolah"'::jsonb, true),
    updated_at = NOW()
WHERE key = 'hero_content'
  AND value->>'heading' = 'Tumbuh ceria, berakhlak mulia, siap bersekolah.';

INSERT INTO site_settings (key, value)
VALUES (
  'hallway_info',
  '{
    "title": "Lorong & Lingkungan Ruangan Kelas",
    "subtitle": "Suasana lorong yang bersih, terang, dan tertata rapi menyambut anak-anak setiap pagi menuju ruang belajar yang aman dan ramah anak.",
    "photoUrl": null,
    "photoMediaId": null,
    "photoAlt": "Foto lorong dan lingkungan sekolah Bustanul Athfal Aisyiyah Pacitan",
    "rooms": [
      {
        "name": "Ruang Kelas Kelompok A",
        "tag": "Usia 4-5 Tahun",
        "description": "Ruang belajar ceria dengan meja-kursi proporsional anak, area bermain balok, dan rak alat peraga yang mudah dijangkau."
      },
      {
        "name": "Ruang Kelas Kelompok B",
        "tag": "Usia 5-6 Tahun",
        "description": "Ruang belajar aktif untuk penguatan pra-literasi, sains sederhana, proyek tematik, dan kesiapan memasuki Sekolah Dasar."
      },
      {
        "name": "Mushola Mini",
        "tag": "Program Religius",
        "description": "Ruang ibadah berskala anak yang bersih dan tenang untuk pembiasaan wudhu, shalat dhuha, dan hafalan doa harian."
      },
      {
        "name": "Pojok Baca & Literasi",
        "tag": "Literasi Dini",
        "description": "Sudut membaca yang hangat dengan koleksi buku cerita bergambar dan kisah keteladanan untuk menumbuhkan minat baca."
      },
      {
        "name": "Area Bermain & Eksplorasi",
        "tag": "Motorik & Sains",
        "description": "Halaman dan sudut bermain teduh untuk senam pagi, aktivitas motorik kasar, serta percobaan sains sederhana."
      },
      {
        "name": "Ruang Tata Usaha & Layanan Orang Tua",
        "tag": "Layanan Sekolah",
        "description": "Ruang penerimaan tamu, administrasi pendaftaran, dan konsultasi perkembangan anak bersama guru dan kepala sekolah."
      }
    ]
  }'::jsonb
)
ON CONFLICT (key) DO NOTHING;
SQL);
    }

    public function down(): void
    {
        // Non-destructive: intentionally no-op
    }
};
