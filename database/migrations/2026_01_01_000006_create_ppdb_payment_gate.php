<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE SEQUENCE IF NOT EXISTS ppdb_pay_seq START WITH 1 INCREMENT BY 1;

CREATE TABLE IF NOT EXISTS ppdb_payment_submissions (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  payment_code VARCHAR(32) NOT NULL UNIQUE,
  academic_year VARCHAR(16) NOT NULL DEFAULT '2026/2027',
  nama_anak VARCHAR(150) NOT NULL,
  nama_orang_tua VARCHAR(150) NOT NULL,
  no_whatsapp VARCHAR(25) NOT NULL,
  rencana_bayar VARCHAR(60) NOT NULL,
  saluran_bayar VARCHAR(80) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'menunggu'
    CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
  admin_notes TEXT,
  reviewed_by UUID REFERENCES admins(id) ON DELETE SET NULL,
  reviewed_at TIMESTAMPTZ,
  access_token_hash VARCHAR(64) NOT NULL,
  proof_document_id UUID NOT NULL UNIQUE REFERENCES ppdb_documents(id) ON DELETE RESTRICT,
  registration_id UUID UNIQUE REFERENCES ppdb_registrations(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_ppdb_pay_sub_status_created
  ON ppdb_payment_submissions (status, created_at DESC);

CREATE INDEX IF NOT EXISTS idx_ppdb_pay_sub_code_upper
  ON ppdb_payment_submissions (UPPER(payment_code));

ALTER TABLE ppdb_registrations
  ADD COLUMN IF NOT EXISTS payment_submission_id UUID UNIQUE REFERENCES ppdb_payment_submissions(id) ON DELETE SET NULL;
SQL);
    }

    public function down(): void
    {
        // Non-destructive: intentionally no-op
    }
};
