<?php

namespace Tests\Feature;

use App\Services\Support\DateHelper;
use App\Services\Support\PgArrayHelper;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use UsesPostgresTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateAllTables();
    }

    public function test_pg_array_helper_round_trips_commas_quotes_backslashes_newlines_and_empty(): void
    {
        $this->assertSame('{}', PgArrayHelper::encode([]));
        $this->assertSame([], PgArrayHelper::decode('{}'));
        $this->assertSame([], PgArrayHelper::decode(null));

        $items = [
            'Paragraf dengan koma, tanda hubung - dan titik.',
            'Kutipan "ganda" di dalam teks.',
            'Path C:\\Users\\Admin\\Dokumen',
            "Baris pertama\nBaris kedua\nBaris ketiga",
            'Kombinasi "kutip", koma, \\backslash\\, dan' . "\nnewline",
        ];

        $encoded = PgArrayHelper::encode($items);
        $decoded = PgArrayHelper::decode($encoded);

        $this->assertSame($items, $decoded);

        // Also verify unquoted PG array literals and empty quoted strings
        $this->assertSame(['satu', 'dua', 'tiga'], PgArrayHelper::decode('{satu,dua,tiga}'));
        $this->assertSame(['', 'isi'], PgArrayHelper::decode('{"","isi"}'));
    }

    public function test_public_news_list_filters_published_only_pagination_search_sqli_and_featured_fallback(): void
    {
        (new DatabaseSeeder())->run();

        DB::statement(
            <<<'SQL'
            INSERT INTO news_articles (
                slug, title, category, chip_class, excerpt, paragraphs,
                image_url, image_alt, is_featured, is_published, published_date, author_name
            ) VALUES (?, ?, ?, ?, ?, ?::text[], ?, ?, ?, ?, ?::date, ?)
            SQL,
            [
                'draf-internal-belum-terbit',
                'Draf Internal 100% Rahasia Sekolah',
                'Pengumuman',
                'chip-sun',
                'Artikel draf ini tidak boleh muncul di API publik sama sekali.',
                PgArrayHelper::encode(['Paragraf draf internal yang masih disusun oleh admin sekolah.']),
                null,
                '',
                false,
                false,
                '2026-12-01',
                'Tata Usaha',
            ]
        );

        $page1Res = $this->getJson('/api/news?page=1&limit=4');
        $page1Res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta', [
                'page' => 1,
                'limit' => 4,
                'total' => 9,
                'totalPages' => 3,
            ]);

        $this->assertArrayNotHasKey('featured', $page1Res->json('meta'));
        foreach ($page1Res->json('data') as $item) {
            $this->assertTrue($item['isPublished']);
            $this->assertArrayNotHasKey('authorId', $item);
        }
        $this->assertSame('peringatan-hari-guru-nasional-2026', $page1Res->json('data.0.slug'));
        $this->assertSame('2026-11-25', $page1Res->json('data.0.publishedDate'));

        $featuredRes = $this->getJson('/api/news?page=1&limit=4&includeFeatured=true');
        $featuredRes->assertStatus(200)
            ->assertJsonPath('meta.featured.slug', 'peringatan-hari-guru-nasional-2026')
            ->assertJsonPath('meta.featured.isFeatured', true)
            ->assertJsonPath('meta.featured.isPublished', true)
            ->assertJsonPath('meta.featured.publishedDate', '2026-11-25');
        $this->assertArrayNotHasKey('authorId', $featuredRes->json('meta.featured'));

        $catRes = $this->getJson('/api/news?category=Kegiatan&limit=10');
        $catRes->assertStatus(200)->assertJsonCount(4, 'data');
        foreach ($catRes->json('data') as $item) {
            $this->assertSame('Kegiatan', $item['category']);
        }

        $allCatRes = $this->getJson('/api/news?category=Semua&limit=20');
        $allCatRes->assertStatus(200)->assertJsonCount(9, 'data');

        $searchRes = $this->getJson('/api/news?search=Manasik');
        $searchRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'praktik-manasik-haji-cilik-pacitan');

        $percentRes = $this->getJson('/api/news?search=' . urlencode('100%'));
        $percentRes->assertStatus(200)
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $sqliRes = $this->getJson('/api/news?search=' . urlencode("' OR '1'='1"));
        $sqliRes->assertStatus(200)
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        // Featured fallback when featured article is draft
        DB::update("UPDATE news_articles SET is_featured = false WHERE slug = 'peringatan-hari-guru-nasional-2026'");
        DB::update("UPDATE news_articles SET is_featured = true WHERE slug = 'draf-internal-belum-terbit'");

        $fallbackRes = $this->getJson('/api/news?includeFeatured=true');
        $fallbackRes->assertStatus(200)
            ->assertJsonPath('meta.featured.slug', 'peringatan-hari-guru-nasional-2026')
            ->assertJsonPath('meta.featured.isPublished', true);

        // Invalid query params return 400
        $this->getJson('/api/news?includeFeatured=maybe')->assertStatus(400);
        $this->getJson('/api/news?limit=999')->assertStatus(400);
    }

    public function test_public_news_with_include_featured_returns_null_when_no_published_articles_exist(): void
    {
        $res = $this->getJson('/api/news?includeFeatured=true');
        $res->assertStatus(200)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta', [
                'page' => 1,
                'limit' => 4,
                'total' => 0,
                'totalPages' => 0,
                'featured' => null,
            ]);
    }

    public function test_public_news_by_slug_returns_article_and_related_and_handles_draft_missing_and_invalid_slug(): void
    {
        (new DatabaseSeeder())->run();

        DB::statement(
            <<<'SQL'
            INSERT INTO news_articles (
                slug, title, category, chip_class, excerpt, paragraphs,
                is_featured, is_published, published_date, author_name
            ) VALUES (?, ?, ?, ?, ?, ?::text[], ?, ?, ?::date, ?)
            SQL,
            [
                'artikel-draf-tersembunyi',
                'Artikel Draf Tersembunyi Terbaru',
                'Kegiatan',
                'chip-sage',
                'Draf ini terbaru tetapi belum diterbitkan oleh admin sekolah.',
                PgArrayHelper::encode(['Konten draf terbaru yang tidak boleh muncul di artikel terkait.']),
                false,
                false,
                '2026-12-03',
                'Admin Sekolah',
            ]
        );

        $detailRes = $this->getJson('/api/news/peringatan-hari-guru-nasional-2026');
        $detailRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.article.slug', 'peringatan-hari-guru-nasional-2026')
            ->assertJsonPath('data.article.category', 'Kegiatan')
            ->assertJsonPath('data.article.chipClass', 'chip-sage')
            ->assertJsonPath('data.article.publishedDate', '2026-11-25')
            ->assertJsonPath('data.article.isFeatured', true)
            ->assertJsonPath('data.article.isPublished', true)
            ->assertJsonCount(3, 'data.related');

        $this->assertIsArray($detailRes->json('data.article.paragraphs'));
        $this->assertArrayNotHasKey('authorId', $detailRes->json('data.article'));

        $relatedSlugs = array_map(static fn (array $r): string => $r['slug'], $detailRes->json('data.related'));
        $this->assertSame([
            'ppdb-tahun-ajaran-2027-2028-segera-dibuka',
            'parenting-class-mendampingi-anak-belajar-di-rumah',
            'praktik-manasik-haji-cilik-pacitan',
        ], $relatedSlugs);

        foreach ($detailRes->json('data.related') as $rel) {
            $this->assertTrue($rel['isPublished']);
            $this->assertArrayNotHasKey('authorId', $rel);
        }

        $this->getJson('/api/news/artikel-draf-tersembunyi')->assertStatus(404)->assertJsonPath('success', false);
        $this->getJson('/api/news/artikel-tidak-pernah-ada')->assertStatus(404)->assertJsonPath('success', false);
        $this->getJson('/api/news/Slug_Tidak_Valid!')->assertStatus(400)->assertJsonPath('success', false);
    }

    public function test_admin_news_create_auto_slug_collision_chip_map_featured_and_pg_text_array_round_trip(): void
    {
        $this->postJson('/api/admin/news', [
            'title' => 'Kegiatan Tanpa Autentikasi',
            'category' => 'Kegiatan',
            'excerpt' => 'Ringkasan artikel kegiatan sekolah untuk pengujian auth.',
            'paragraphs' => ['Paragraf pertama artikel untuk pengujian autentikasi admin.'],
        ])->assertStatus(401);

        $admin = $this->createTestAdmin(['fullName' => 'Siti Admin TU']);
        $token = $this->signTestToken($admin);

        $trickyParagraphs = [
            'Anak-anak belajar membaca, berhitung, dan "bermain bersama" di kelas.',
            'Folder arsip guru: \\\\server\\foto\\kegiatan\\2026.',
            "Baris satu\nBaris dua dengan koma, dan \"kutip\".",
        ];

        $firstRes = $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Kunjungan Edukasi Perpustakaan Daerah',
            'category' => 'Kegiatan',
            'excerpt' => 'Siswa Kelompok B berkunjung ke perpustakaan daerah untuk mengenal budaya baca.',
            'paragraphs' => $trickyParagraphs,
            'imageUrl' => 'assets/images/news/perpustakaan.jpg',
            'imageAlt' => 'Siswa membaca buku bersama di perpustakaan daerah',
            'isFeatured' => true,
            'isPublished' => true,
            'publishedDate' => '2026-12-01',
        ]);

        $firstRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.slug', 'kunjungan-edukasi-perpustakaan-daerah')
            ->assertJsonPath('data.chipClass', 'chip-sage')
            ->assertJsonPath('data.paragraphs', $trickyParagraphs)
            ->assertJsonPath('data.isFeatured', true)
            ->assertJsonPath('data.isPublished', true)
            ->assertJsonPath('data.publishedDate', '2026-12-01')
            ->assertJsonPath('data.authorName', 'Siti Admin TU')
            ->assertJsonPath('data.authorId', $admin['id']);

        $secondRes = $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Kunjungan Edukasi Perpustakaan Daerah',
            'category' => 'Prestasi',
            'excerpt' => 'Dokumentasi lanjutan kunjungan perpustakaan daerah bersama kelompok bermain.',
            'paragraphs' => ['Peserta didik berlatih mengembalikan buku ke rak dengan tertib.'],
            'imageUrl' => 'https://cdn.example.com/foto-kunjungan.jpg',
            'isFeatured' => true,
            'isPublished' => true,
            'authorName' => 'Tim Humas Sekolah',
        ]);

        $secondRes->assertStatus(201)
            ->assertJsonPath('data.slug', 'kunjungan-edukasi-perpustakaan-daerah-2')
            ->assertJsonPath('data.chipClass', 'chip-sun')
            ->assertJsonPath('data.isFeatured', true)
            ->assertJsonPath('data.publishedDate', DateHelper::todayJakarta())
            ->assertJsonPath('data.authorName', 'Tim Humas Sekolah');

        $featuredRows = DB::select('SELECT id, is_featured FROM news_articles ORDER BY id ASC');
        $this->assertCount(2, $featuredRows);
        $this->assertFalse((bool) $featuredRows[0]->is_featured);
        $this->assertTrue((bool) $featuredRows[1]->is_featured);

        $thirdRes = $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Kunjungan Edukasi Perpustakaan Daerah',
            'category' => 'Parenting',
            'excerpt' => 'Artikel ketiga dengan judul identik untuk uji suffix slug -3.',
            'paragraphs' => ['Slug otomatis harus berlanjut ke akhiran -3 saat -2 sudah terpakai.'],
            'imageUrl' => '/assets/images/news/perpustakaan-3.jpg',
        ]);

        $thirdRes->assertStatus(201)
            ->assertJsonPath('data.slug', 'kunjungan-edukasi-perpustakaan-daerah-3')
            ->assertJsonPath('data.chipClass', 'chip-peach');

        $dupSlugRes = $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Judul Berbeda Tetapi Slug Sama',
            'slug' => 'kunjungan-edukasi-perpustakaan-daerah',
            'category' => 'Pengumuman',
            'excerpt' => 'Pengumuman uji bentrokan slug kustom pada pembuatan artikel.',
            'paragraphs' => ['Harus ditolak dengan status 409 Conflict karena slug sudah terpakai.'],
            'isFeatured' => true,
        ]);

        $dupSlugRes->assertStatus(409)->assertJsonPath('success', false);

        $stillFeatured = DB::select('SELECT id FROM news_articles WHERE is_featured = true');
        $this->assertCount(1, $stillFeatured);
        $this->assertSame($secondRes->json('data.id'), (int) $stillFeatured[0]->id);
    }

    public function test_admin_news_create_rejects_dangerous_image_urls_and_invalid_calendar_date(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $base = [
            'title' => 'Uji Validasi Keamanan URL Gambar',
            'category' => 'Pengumuman',
            'excerpt' => 'Pengujian validasi skema URL gambar agar aman dari serangan XSS.',
            'paragraphs' => ['Paragraf artikel pengujian validasi imageUrl pada backend.'],
        ];

        foreach (['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', '  vbscript:msgbox(1)  ', 'assets/images/../../.env'] as $badUrl) {
            $res = $this->withToken($token)->postJson('/api/admin/news', array_merge($base, ['imageUrl' => $badUrl]));
            $res->assertStatus(400)
                ->assertJsonPath('success', false);
            $fields = array_column($res->json('errors') ?? [], 'field');
            $this->assertContains('imageUrl', $fields);
        }

        $badDateRes = $this->withToken($token)->postJson('/api/admin/news', array_merge($base, ['publishedDate' => '2026-02-30']));
        $badDateRes->assertStatus(400);
        $this->assertContains('publishedDate', array_column($badDateRes->json('errors') ?? [], 'field'));
    }

    public function test_admin_news_list_filters_status_and_searches_five_columns(): void
    {
        $this->getJson('/api/admin/news')->assertStatus(401);

        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Artikel Terbit Pertama',
            'slug' => 'slug-khusus-pertama',
            'category' => 'Kegiatan',
            'excerpt' => 'Artikel terbit untuk uji daftar admin berita.',
            'paragraphs' => ['Isi artikel terbit pertama.'],
            'isPublished' => true,
            'authorName' => 'Ustadzah Aisyah',
        ])->assertStatus(201);

        $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Artikel Draf Kedua',
            'category' => 'Parenting',
            'excerpt' => 'Artikel draf untuk uji filter status draft di admin.',
            'paragraphs' => ['Isi artikel draf kedua.'],
            'isPublished' => false,
            'authorName' => 'Operator Sekolah',
        ])->assertStatus(201);

        $allRes = $this->withToken($token)->getJson('/api/admin/news');
        $allRes->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta', [
                'page' => 1,
                'limit' => 10,
                'total' => 2,
                'totalPages' => 1,
            ]);
        $this->assertArrayHasKey('authorId', $allRes->json('data.0'));

        $draftRes = $this->withToken($token)->getJson('/api/admin/news?status=draft');
        $draftRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Artikel Draf Kedua')
            ->assertJsonPath('data.0.isPublished', false);

        // Search by authorName and slug (5-column search)
        $this->withToken($token)->getJson('/api/admin/news?search=Aisyah')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->getJson('/api/admin/news?search=slug-khusus-pertama')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->getJson('/api/admin/news?search=' . urlencode("' OR '1'='1"))
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_news_update_and_delete_with_media_cleanup_and_validation_guards(): void
    {
        $admin = $this->createTestAdmin();
        $token = $this->signTestToken($admin);

        $mediaId1 = (string) Str::uuid();
        $mediaId2 = (string) Str::uuid();
        foreach ([$mediaId1, $mediaId2] as $idx => $mid) {
            DB::table('media_assets')->insert([
                'id' => $mid,
                'original_name' => "news-{$idx}.png",
                'mime_type' => 'image/png',
                'size_bytes' => 8,
                'file_data' => '\\x89504e470d0a1a0a',
                'sha256_checksum' => hash('sha256', "dummy-{$idx}"),
            ]);
        }

        $art1 = $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Artikel Pertama Unggulan',
            'category' => 'Kegiatan',
            'excerpt' => 'Ringkasan artikel pertama untuk uji pembaruan admin.',
            'paragraphs' => ['Paragraf awal artikel pertama.'],
            'imageUrl' => "/api/media/{$mediaId1}",
            'isFeatured' => true,
            'isPublished' => true,
            'publishedDate' => '2026-11-15',
        ])->assertStatus(201);

        $art2 = $this->withToken($token)->postJson('/api/admin/news', [
            'title' => 'Artikel Kedua Biasa',
            'category' => 'Parenting',
            'excerpt' => 'Ringkasan artikel kedua untuk uji pembaruan admin.',
            'paragraphs' => ['Paragraf awal artikel kedua.'],
            'imageUrl' => "/api/media/{$mediaId2}",
            'isFeatured' => false,
            'isPublished' => false,
            'publishedDate' => '2026-11-16',
        ])->assertStatus(201);

        $id1 = $art1->json('data.id');
        $id2 = $art2->json('data.id');

        $this->flushHeaders()->putJson("/api/admin/news/{$id2}", ['title' => 'Gagal Tanpa Token'])->assertStatus(401);

        $updateRes = $this->withToken($token)->putJson("/api/admin/news/{$id2}", [
            'title' => 'Artikel Kedua Diperbarui dan Terbit',
            'paragraphs' => ['Paragraf baru pertama.', 'Paragraf baru kedua.'],
            'isPublished' => true,
            'isFeatured' => true,
        ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('data.id', $id2)
            ->assertJsonPath('data.title', 'Artikel Kedua Diperbarui dan Terbit')
            ->assertJsonPath('data.chipClass', 'chip-peach')
            ->assertJsonPath('data.isPublished', true)
            ->assertJsonPath('data.isFeatured', true);

        // Slug conflict -> 409
        $this->withToken($token)->putJson("/api/admin/news/{$id2}", [
            'slug' => $art1->json('data.slug'),
        ])->assertStatus(409);

        // Same slug + clear imageUrl -> 200 and deletes unreferenced mediaId2
        $clearImgRes = $this->withToken($token)->putJson("/api/admin/news/{$id2}", [
            'slug' => $art2->json('data.slug'),
            'imageUrl' => '',
        ]);
        $clearImgRes->assertStatus(200);
        $this->assertNull($clearImgRes->json('data.imageUrl'));
        $this->assertNull(DB::table('media_assets')->where('id', $mediaId2)->first());

        // Empty body -> 400 with field 'body'
        $emptyBodyRes = $this->withToken($token)->putJson("/api/admin/news/{$id2}", []);
        $emptyBodyRes->assertStatus(400);
        $this->assertContains('body', array_column($emptyBodyRes->json('errors') ?? [], 'field'));

        // Non-numeric ID -> 400, missing ID -> 404
        $this->withToken($token)->putJson('/api/admin/news/abc', ['title' => 'Judul Uji ID Tidak Valid'])->assertStatus(400);
        $this->withToken($token)->putJson('/api/admin/news/999999', ['title' => 'Judul Untuk ID Tidak Ada'])->assertStatus(404);

        // Delete art1 -> cleans up mediaId1
        $this->flushHeaders()->deleteJson("/api/admin/news/{$id1}")->assertStatus(401);
        $this->withToken($token)->deleteJson('/api/admin/news/abc')->assertStatus(400);

        $delRes = $this->withToken($token)->deleteJson("/api/admin/news/{$id1}");
        $delRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', ['id' => $id1]);

        $this->assertNull(DB::table('media_assets')->where('id', $mediaId1)->first());
        $this->getJson('/api/news/' . $art1->json('data.slug'))->assertStatus(404);
        $this->withToken($token)->deleteJson("/api/admin/news/{$id1}")->assertStatus(404);
    }
}
