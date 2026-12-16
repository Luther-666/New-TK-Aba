<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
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
SQL);
    }

    public function down(): void
    {
        // Non-destructive: intentionally no-op
    }
};
