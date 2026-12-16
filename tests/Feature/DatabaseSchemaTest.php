<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\MediaAsset;
use App\Models\NewsArticle;
use App\Models\PpdbDiseaseHistory;
use App\Models\PpdbDocument;
use App\Models\PpdbFamilyHealth;
use App\Models\PpdbParent;
use App\Models\PpdbPaymentSubmission;
use App\Models\PpdbRegistration;
use App\Models\SchoolAchievement;
use App\Models\SchoolFacility;
use App\Models\SiteSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use UsesPostgresTestDatabase;

    public function test_migrations_create_all_tables_sequences_and_constraints_idempotently(): void
    {
        $exit1 = Artisan::call('migrate');
        $exit2 = Artisan::call('migrate');

        $this->assertSame(0, $exit1);
        $this->assertSame(0, $exit2);

        $expectedTables = [
            'schema_migrations',
            'admins',
            'ppdb_registrations',
            'ppdb_parents',
            'ppdb_family_health',
            'ppdb_disease_histories',
            'ppdb_documents',
            'ppdb_payment_submissions',
            'news_articles',
            'contact_messages',
            'rate_limit_counters',
            'media_assets',
            'site_settings',
            'hero_slides',
            'school_facilities',
            'gallery_items',
            'school_achievements',
        ];

        $rows = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
        $actualTables = array_map(static fn (object $row): string => $row->tablename, $rows);

        foreach ($expectedTables as $table) {
            $this->assertContains($table, $actualTables, "Missing table {$table}");
        }

        $seqRows = DB::select("SELECT sequencename FROM pg_sequences WHERE schemaname = 'public'");
        $sequences = array_map(static fn (object $row): string => $row->sequencename, $seqRows);
        $this->assertContains('ppdb_reg_seq', $sequences);
        $this->assertContains('ppdb_pay_seq', $sequences);

        $idxRows = DB::select("SELECT indexname FROM pg_indexes WHERE schemaname = 'public' AND tablename = 'gallery_items'");
        $indexes = array_map(static fn (object $row): string => $row->indexname, $idxRows);
        $this->assertContains('idx_gallery_single_home_featured', $indexes);

        // Verify ppdb_documents accepts doc_type='bukti_bayar' and mime_type='image/webp'
        $docId = (string) Str::uuid();
        $hash = str_repeat('a', 64);
        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare(
            "INSERT INTO ppdb_documents (id, doc_type, original_name, mime_type, size_bytes, sha256_checksum, upload_token_hash, file_data)
             VALUES (?, 'bukti_bayar', 'bukti.webp', 'image/webp', 12, ?, ?, ?)"
        );
        $stream = fopen('php://memory', 'rb+');
        fwrite($stream, "RIFF1234WEBP");
        rewind($stream);
        $stmt->bindValue(1, $docId);
        $stmt->bindValue(2, $hash);
        $stmt->bindValue(3, $hash);
        $stmt->bindValue(4, $stream, \PDO::PARAM_LOB);
        $this->assertTrue($stmt->execute());
        fclose($stream);

        DB::table('ppdb_documents')->where('id', $docId)->delete();
    }

    public function test_database_seeder_is_idempotent_and_matches_node_seed_counts(): void
    {
        $this->truncateAllTables();

        config([
            'aba.admin_initial' => [
                'username' => 'admin_test_seed',
                'email' => 'admin.seed@example.com',
                'password' => 'StrongSeedPass123!',
                'name' => 'Admin Seed Test',
            ],
        ]);

        (new DatabaseSeeder())->run();
        (new DatabaseSeeder())->run();

        $this->assertSame(6, DB::table('site_settings')->count());
        $this->assertSame(4, DB::table('hero_slides')->count());
        $this->assertSame(4, DB::table('school_facilities')->count());
        $this->assertSame(13, DB::table('gallery_items')->count());
        $this->assertSame(5, DB::table('gallery_items')->where('show_on_home', true)->count());
        $this->assertSame(1, DB::table('gallery_items')->where('is_home_featured', true)->count());
        $this->assertSame(9, DB::table('news_articles')->count());
        $this->assertSame(1, DB::table('news_articles')->where('is_featured', true)->count());
        $this->assertSame(0, DB::table('school_achievements')->count());
        $this->assertSame(1, DB::table('admins')->count());

        $admin = DB::table('admins')->where('username', 'admin_test_seed')->first();
        $this->assertNotNull($admin);
        $this->assertTrue(password_verify('StrongSeedPass123!', $admin->password_hash));

        // Placeholder password starting with ganti_ must be skipped
        DB::table('admins')->delete();
        config([
            'aba.admin_initial' => [
                'username' => 'admin_placeholder',
                'email' => 'placeholder@example.com',
                'password' => 'ganti_password_admin',
                'name' => 'Placeholder Admin',
            ],
        ]);

        (new DatabaseSeeder())->run();
        $this->assertSame(0, DB::table('admins')->count());
    }

    public function test_eloquent_models_map_to_expected_tables_and_hide_sensitive_fields(): void
    {
        $this->assertSame('admins', (new Admin())->getTable());
        $this->assertFalse((new Admin())->getIncrementing());
        $this->assertSame('string', (new Admin())->getKeyType());
        $this->assertContains('password_hash', (new Admin())->getHidden());

        $this->assertSame('media_assets', (new MediaAsset())->getTable());
        $this->assertFalse((new MediaAsset())->getIncrementing());
        $this->assertContains('file_data', (new MediaAsset())->getHidden());

        $this->assertSame('ppdb_documents', (new PpdbDocument())->getTable());
        $this->assertFalse((new PpdbDocument())->getIncrementing());
        $this->assertContains('file_data', (new PpdbDocument())->getHidden());

        $this->assertSame('ppdb_registrations', (new PpdbRegistration())->getTable());
        $this->assertFalse((new PpdbRegistration())->getIncrementing());

        $this->assertSame('ppdb_payment_submissions', (new PpdbPaymentSubmission())->getTable());
        $this->assertFalse((new PpdbPaymentSubmission())->getIncrementing());

        $this->assertSame('site_settings', (new SiteSetting())->getTable());
        $this->assertFalse((new SiteSetting())->usesTimestamps());
        $this->assertFalse((new SiteSetting())->getIncrementing());

        $this->assertSame('ppdb_parents', (new PpdbParent())->getTable());
        $this->assertFalse((new PpdbParent())->usesTimestamps());

        $this->assertSame('ppdb_family_health', (new PpdbFamilyHealth())->getTable());
        $this->assertFalse((new PpdbFamilyHealth())->usesTimestamps());
        $this->assertSame('registration_id', (new PpdbFamilyHealth())->getKeyName());

        $this->assertSame('ppdb_disease_histories', (new PpdbDiseaseHistory())->getTable());
        $this->assertFalse((new PpdbDiseaseHistory())->usesTimestamps());

        $this->assertSame('hero_slides', (new HeroSlide())->getTable());
        $this->assertSame('school_facilities', (new SchoolFacility())->getTable());
        $this->assertSame('gallery_items', (new GalleryItem())->getTable());
        $this->assertSame('school_achievements', (new SchoolAchievement())->getTable());
        $this->assertSame('news_articles', (new NewsArticle())->getTable());
        $this->assertSame('contact_messages', (new ContactMessage())->getTable());
    }
}
