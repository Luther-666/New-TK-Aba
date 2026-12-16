<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE gallery_items
  DROP CONSTRAINT IF EXISTS gallery_items_category_check;

ALTER TABLE gallery_items
  ALTER COLUMN category TYPE VARCHAR(50);

ALTER TABLE gallery_items
  ADD CONSTRAINT gallery_items_category_check
  CHECK (char_length(trim(category)) >= 2 AND category ~ '^[a-z0-9]+(?:-[a-z0-9]+)*$');
SQL);
    }

    public function down(): void
    {
        // Non-destructive: intentionally no-op
    }
};
