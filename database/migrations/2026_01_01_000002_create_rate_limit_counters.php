<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS rate_limit_counters (
  bucket_key VARCHAR(200) PRIMARY KEY,
  hits INTEGER NOT NULL DEFAULT 1,
  reset_at TIMESTAMPTZ NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_rate_limit_reset_at
  ON rate_limit_counters (reset_at);
SQL);
    }

    public function down(): void
    {
        // Non-destructive: intentionally no-op
    }
};
