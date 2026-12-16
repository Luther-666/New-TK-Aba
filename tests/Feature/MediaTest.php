<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use UsesPostgresTestDatabase;

    private const VALID_JPEG = "\xff\xd8\xff\xe0\x00\x10JFIF\x00\x01\xff\xd9";

    private const VALID_PNG = "\x89PNG\r\n\x1a\n"
        . "\x00\x00\x00\rIHDR"
        . "\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00"
        . "\x90wS\xde"
        . "\x00\x00\x00\x00IEND\xaeB`\x82";

    private const VALID_WEBP = "RIFF\x18\x00\x00\x00WEBPVP8 \x0c\x00\x00\x000123456789ab";

    private const FAKE_SVG = '<svg xmlns="http://www.w3.org/2000/svg"></svg>';

    private string $adminToken = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateAllTables();
        $admin = $this->createTestAdmin();
        $this->adminToken = $this->signTestToken($admin);
    }

    private function makeUploadedFile(string $bytes, string $name, string $mime): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'aba_media_');
        file_put_contents($tmpPath, $bytes);

        return new UploadedFile($tmpPath, $name, $mime, UPLOAD_ERR_OK, true);
    }

    public function test_upload_enforces_auth_empty_file_magic_bytes_and_size_limit(): void
    {
        // 1. Unauthenticated -> 401
        $unauth = $this->post('/api/admin/media', [
            'file' => $this->makeUploadedFile(self::VALID_PNG, 'foto.png', 'image/png'),
        ]);
        $unauth->assertStatus(401)
            ->assertJsonPath('success', false);

        // 2. Missing file -> 400
        $missing = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->post('/api/admin/media', []);
        $missing->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.0.field', 'file');

        // 3. Zero-byte file -> 400
        $empty = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->post('/api/admin/media', [
                'file' => $this->makeUploadedFile('', 'kosong.png', 'image/png'),
            ]);
        $empty->assertStatus(400)
            ->assertJsonPath('success', false);

        // 4. Fake SVG disguised as PNG -> 415
        $spoofed = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->post('/api/admin/media', [
                'file' => $this->makeUploadedFile(self::FAKE_SVG, 'spoof.png', 'image/png'),
            ]);
        $spoofed->assertStatus(415)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.0.field', 'file');

        // 5. Extension / client MIME mismatch (.jpg with image/png) -> 415
        $mismatch = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->post('/api/admin/media', [
                'file' => $this->makeUploadedFile(self::VALID_JPEG, 'foto.jpg', 'image/png'),
            ]);
        $mismatch->assertStatus(415)
            ->assertJsonPath('success', false);

        // 6. Oversized > 2 MB -> 413
        $oversizedBytes = self::VALID_JPEG . str_repeat('A', 2 * 1024 * 1024 + 32);
        $oversized = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->post('/api/admin/media', [
                'file' => $this->makeUploadedFile($oversizedBytes, 'besar.jpg', 'image/jpeg'),
            ]);
        $oversized->assertStatus(413)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.0.field', 'file');
    }

    public function test_valid_jpeg_png_with_null_bytes_and_webp_upload_and_serve_with_etag_304(): void
    {
        $samples = [
            ['bytes' => self::VALID_JPEG, 'name' => 'kegiatan.jpg', 'mime' => 'image/jpeg'],
            ['bytes' => self::VALID_PNG, 'name' => 'kepsek.png', 'mime' => 'image/png'],
            ['bytes' => self::VALID_WEBP, 'name' => 'galeri.webp', 'mime' => 'image/webp'],
        ];

        foreach ($samples as $sample) {
            $upload = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
                ->post('/api/admin/media', [
                    'file' => $this->makeUploadedFile($sample['bytes'], $sample['name'], $sample['mime']),
                ]);

            $upload->assertStatus(201)
                ->assertJsonPath('success', true)
                ->assertJsonPath('message', 'Foto berhasil diunggah.')
                ->assertJsonStructure([
                    'success',
                    'message',
                    'data' => [
                        'id',
                        'url',
                        'originalName',
                        'mimeType',
                        'sizeBytes',
                        'sha256Checksum',
                        'createdAt',
                    ],
                ]);

            $data = $upload->json('data');
            $this->assertSame($sample['mime'], $data['mimeType']);
            $this->assertSame('/api/media/' . $data['id'], $data['url']);
            $this->assertSame(strlen($sample['bytes']), $data['sizeBytes']);
            $this->assertSame(hash('sha256', $sample['bytes']), $data['sha256Checksum']);

            $serve = $this->get($data['url']);
            $serve->assertStatus(200);
            $this->assertSame($sample['mime'], $serve->headers->get('Content-Type'));
            $this->assertSame((string) strlen($sample['bytes']), $serve->headers->get('Content-Length'));
            $this->assertSame('"' . $data['sha256Checksum'] . '"', $serve->headers->get('ETag'));
            $cacheControl = (string) $serve->headers->get('Cache-Control');
            $this->assertStringContainsString('public', $cacheControl);
            $this->assertStringContainsString('max-age=31536000', $cacheControl);
            $this->assertStringContainsString('immutable', $cacheControl);
            $this->assertSame('nosniff', $serve->headers->get('X-Content-Type-Options'));
            $this->assertSame('same-origin', $serve->headers->get('Cross-Origin-Resource-Policy'));

            $actualBytes = $serve->getContent();
            $this->assertSame(strlen($sample['bytes']), strlen($actualBytes));
            $this->assertSame(md5($sample['bytes']), md5($actualBytes));
            $this->assertTrue($sample['bytes'] === $actualBytes);

            $notModified = $this->withHeader('If-None-Match', (string) $serve->headers->get('ETag'))
                ->get($data['url']);
            $notModified->assertStatus(304);
            $this->assertSame('', $notModified->getContent());
        }
    }

    public function test_invalid_uuid_returns_400_and_missing_uuid_returns_404(): void
    {
        $badGet = $this->get('/api/media/bukan-uuid');
        $badGet->assertStatus(400)
            ->assertJsonPath('success', false);

        $missingGet = $this->get('/api/media/00000000-0000-4000-8000-000000000000');
        $missingGet->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Berkas gambar tidak ditemukan.');

        $badDelete = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/bukan-uuid');
        $badDelete->assertStatus(400)
            ->assertJsonPath('success', false);

        $missingDelete = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/00000000-0000-4000-8000-000000000000');
        $missingDelete->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Berkas gambar tidak ditemukan.');
    }

    public function test_delete_returns_409_when_referenced_across_all_6_tables_and_200_when_unreferenced(): void
    {
        $uploadMedia = function (string $name): array {
            $res = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
                ->post('/api/admin/media', [
                    'file' => $this->makeUploadedFile(self::VALID_PNG, $name, 'image/png'),
                ]);
            $res->assertStatus(201);

            return $res->json('data');
        };

        // 1. hero_slides
        $mHero = $uploadMedia('hero.png');
        DB::table('hero_slides')->insert([
            'media_id' => $mHero['id'],
            'image_url' => $mHero['url'],
            'alt_text' => 'Slide test',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/' . $mHero['id'])
            ->assertStatus(409);

        // 2. school_facilities
        $mFac = $uploadMedia('fac.png');
        DB::table('school_facilities')->insert([
            'title' => 'Ruang Kelas',
            'description' => 'Nyaman untuk belajar.',
            'media_id' => $mFac['id'],
            'image_url' => $mFac['url'],
            'image_alt' => 'Ruang Kelas',
            'placeholder_icon' => 'building',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/' . $mFac['id'])
            ->assertStatus(409);

        // 3. gallery_items
        $mGal = $uploadMedia('gal.png');
        DB::table('gallery_items')->insert([
            'title' => 'Kegiatan Menggambar',
            'caption' => 'Anak-anak sedang menggambar bersama.',
            'category' => 'kreativitas',
            'media_id' => $mGal['id'],
            'image_url' => $mGal['url'],
            'image_alt' => 'Kegiatan Menggambar',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/' . $mGal['id'])
            ->assertStatus(409);

        // 4. school_achievements
        $mAch = $uploadMedia('ach.png');
        DB::table('school_achievements')->insert([
            'title' => 'Juara Lomba Mewarnai',
            'description' => 'Juara 1 tingkat kabupaten.',
            'achievement_year' => '2026',
            'category' => 'prestasi',
            'media_id' => $mAch['id'],
            'image_url' => $mAch['url'],
            'image_alt' => 'Juara Lomba Mewarnai',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/' . $mAch['id'])
            ->assertStatus(409);

        // 5. site_settings (JSONB)
        $mSet = $uploadMedia('set.png');
        DB::table('site_settings')->insert([
            'key' => 'principal_greeting',
            'value' => json_encode(['photoMediaId' => $mSet['id'], 'photoUrl' => $mSet['url']]),
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/' . $mSet['id'])
            ->assertStatus(409);

        // 6. news_articles (image_url)
        $mNews = $uploadMedia('news.png');
        DB::table('news_articles')->insert([
            'title' => 'Berita Kegiatan',
            'slug' => 'berita-kegiatan-' . Str::random(6),
            'category' => 'Kegiatan',
            'excerpt' => 'Ringkasan berita.',
            'paragraphs' => '{"Paragraf pertama berita."}',
            'image_url' => $mNews['url'],
            'author_name' => 'Admin Test',
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/' . $mNews['id'])
            ->assertStatus(409);

        // 7. Unreferenced media -> 200 and deleted
        $mFree = $uploadMedia('free.png');
        $delFree = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->delete('/api/admin/media/' . $mFree['id']);
        $delFree->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Berkas foto yang tidak terpakai berhasil dihapus.')
            ->assertJsonPath('data.id', $mFree['id'])
            ->assertJsonPath('data.deleted', true);

        $this->get($mFree['url'])->assertStatus(404);
    }
}
