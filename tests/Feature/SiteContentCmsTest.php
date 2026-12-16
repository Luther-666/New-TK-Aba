<?php

namespace Tests\Feature;

use App\Services\Support\InitialSiteContent;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\UsesPostgresTestDatabase;
use Tests\TestCase;

class SiteContentCmsTest extends TestCase
{
    use UsesPostgresTestDatabase;

    private const VALID_JPEG = "\xff\xd8\xff\xe0\x00\x10JFIF\x00\x01\xff\xd9";

    private const VALID_PNG = "\x89PNG\r\n\x1a\n"
        . "\x00\x00\x00\rIHDR"
        . "\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00"
        . "\x90wS\xde"
        . "\x00\x00\x00\x00IEND\xaeB`\x82";

    private const VALID_WEBP = "RIFF\x18\x00\x00\x00WEBPVP8 \x0c\x00\x00\x000123456789ab";

    private string $adminToken = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncateAllTables();
        $admin = $this->createTestAdmin();
        $this->adminToken = $this->signTestToken($admin);
    }

    private function uploadMedia(string $bytes, string $name, string $mime): array
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'aba_cms_');
        file_put_contents($tmpPath, $bytes);
        $file = new UploadedFile($tmpPath, $name, $mime, UPLOAD_ERR_OK, true);

        $res = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->post('/api/admin/media', ['file' => $file]);

        $res->assertStatus(201);

        return $res->json('data');
    }

    public function test_public_endpoints_return_no_cache_and_shallow_merged_defaults(): void
    {
        // Insert a partial site_settings row to verify shallow merge with InitialSiteContent
        DB::table('site_settings')->insert([
            'key' => 'hero_content',
            'value' => json_encode(['heading' => 'Judul Kustom Parsial'], JSON_UNESCAPED_UNICODE),
        ]);

        $siteRes = $this->getJson('/api/site-content');
        $siteRes->assertStatus(200);
        $this->assertStringContainsString('no-cache', (string) $siteRes->headers->get('Cache-Control'));

        $siteData = $siteRes->json('data');
        $this->assertSame('Judul Kustom Parsial', $siteData['hero']['heading']);
        $this->assertSame(InitialSiteContent::heroContent()['subtitle'], $siteData['hero']['subtitle']);
        $this->assertSame(InitialSiteContent::principalGreeting()['name'], $siteData['principalGreeting']['name']);
        $this->assertSame(InitialSiteContent::hallwayInfo()['title'], $siteData['hallwayInfo']['title']);
        $this->assertSame(InitialSiteContent::aboutSchool()['heading'], $siteData['aboutSchool']['heading']);
        $this->assertSame(InitialSiteContent::featuredPrograms()['heading'], $siteData['featuredPrograms']['heading']);
        $this->assertSame(InitialSiteContent::teachersTeam()['heading'], $siteData['teachersTeam']['heading']);
        $this->assertSame([], $siteData['heroSlides']);
        $this->assertSame([], $siteData['facilities']);
        $this->assertSame([], $siteData['homeActivities']);
        $this->assertSame([], $siteData['achievements']);

        $galleryRes = $this->getJson('/api/gallery');
        $galleryRes->assertStatus(200)
            ->assertJsonPath('data', []);
        $this->assertStringContainsString('no-cache', (string) $galleryRes->headers->get('Cache-Control'));

        $achRes = $this->getJson('/api/achievements');
        $achRes->assertStatus(200)
            ->assertJsonPath('data', []);
        $this->assertStringContainsString('no-cache', (string) $achRes->headers->get('Cache-Control'));
    }

    public function test_admin_site_content_returns_all_items_including_inactive_and_meta_counts(): void
    {
        $this->getJson('/api/admin/site-content')->assertStatus(401);

        $this->seed(DatabaseSeeder::class);

        // Add 1 inactive gallery item and 1 inactive slide
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/hero-slides', [
                'imageUrl' => 'assets/images/hero/hero-main.jpg',
                'altText' => 'Slide Nonaktif',
                'sortOrder' => 99,
                'isActive' => false,
            ])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/gallery', [
                'title' => 'Galeri Nonaktif',
                'caption' => 'Item ini nonaktif sehingga tidak tampil di publik.',
                'category' => 'kegiatan',
                'imageUrl' => 'assets/images/activities/berkebun.jpg',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'sortOrder' => 99,
                'isActive' => false,
            ])
            ->assertStatus(201);

        $adminRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/site-content');

        $adminRes->assertStatus(200)
            ->assertJsonPath('data.meta.homeActivitiesCount', 5)
            ->assertJsonPath('data.meta.maxHomeActivities', 5);

        $this->assertCount(5, $adminRes->json('data.heroSlides'));
        $this->assertCount(14, $adminRes->json('data.galleryItems'));
        $this->assertCount(4, $adminRes->json('data.facilities'));

        $publicRes = $this->getJson('/api/site-content');
        $publicRes->assertStatus(200);
        $this->assertCount(4, $publicRes->json('data.heroSlides'));
        $this->assertCount(5, $publicRes->json('data.homeActivities'));
    }

    public function test_settings_tabs_validate_bounds_verify_media_and_cleanup_replaced_media(): void
    {
        // 1. Hero content
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/hero', ['heading' => 'Hai'])
            ->assertStatus(400);

        $heroRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/hero', [
                'heading' => 'Sekolah Ramah Anak Pacitan',
                'subtitle' => 'Mendampingi anak usia dini tumbuh berakhlak mulia dan gembira.',
                'primaryCtaLabel' => 'Daftar PPDB',
                'secondaryCtaLabel' => 'Profil Sekolah',
                'infoLine' => 'Usia 4-6 Tahun',
            ]);
        $heroRes->assertStatus(200)
            ->assertJsonPath('data.heading', 'Sekolah Ramah Anak Pacitan');

        // 2. Principal greeting (rejects unknown media UUID, injects photoMediaId, cleans old)
        $unknownUuid = '00000000-0000-4000-8000-000000000000';
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/principal', [
                'photoUrl' => "/api/media/{$unknownUuid}",
                'name' => 'Ibu Siti Aminah',
                'role' => 'Kepala Sekolah',
                'heading' => 'Mendidik dengan kasih sayang',
                'salutation' => 'Assalamualaikum,',
                'paragraphs' => ['Paragraf pertama.'],
            ])
            ->assertStatus(400);

        // Rejects path traversal '..'
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/principal', [
                'photoUrl' => 'assets/images/../secret.png',
                'name' => 'Ibu Siti Aminah',
                'role' => 'Kepala Sekolah',
                'heading' => 'Mendidik dengan kasih sayang',
                'salutation' => 'Assalamualaikum,',
                'paragraphs' => ['Paragraf pertama.'],
            ])
            ->assertStatus(400);

        $upPrincipal = $this->uploadMedia(self::VALID_PNG, 'kepsek.png', 'image/png');
        $savedPrincipal = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/principal', [
                'photoUrl' => $upPrincipal['url'],
                'name' => 'Ibu Siti Aminah',
                'role' => 'Kepala Sekolah',
                'heading' => 'Mendidik dengan kasih sayang',
                'salutation' => 'Assalamualaikum,',
                'paragraphs' => ['Paragraf pertama.'],
            ]);
        $savedPrincipal->assertStatus(200)
            ->assertJsonPath('data.photoUrl', $upPrincipal['url'])
            ->assertJsonPath('data.photoMediaId', $upPrincipal['id']);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/media/{$upPrincipal['id']}")
            ->assertStatus(409);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/principal', [
                'photoUrl' => null,
                'name' => 'Ibu Siti Aminah',
                'role' => 'Kepala Sekolah',
                'heading' => 'Mendidik dengan kasih sayang',
                'salutation' => 'Assalamualaikum,',
                'paragraphs' => ['Paragraf pertama.'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.photoUrl', null)
            ->assertJsonPath('data.photoMediaId', null);

        $this->get($upPrincipal['url'])->assertStatus(404);

        // 3. Hallway info
        $upHallway = $this->uploadMedia(self::VALID_JPEG, 'lorong.jpg', 'image/jpeg');
        $hallwayRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/hallway', [
                'title' => 'Lorong & Ruangan Belajar',
                'subtitle' => 'Lorong utama yang bersih, terang, dan ramah anak.',
                'photoUrl' => $upHallway['url'],
                'rooms' => [
                    ['name' => 'Ruang A', 'tag' => '4-5 Th', 'description' => 'Ruang belajar kelompok A.'],
                ],
            ]);
        $hallwayRes->assertStatus(200)
            ->assertJsonPath('data.photoMediaId', $upHallway['id']);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/hallway', [
                'title' => 'Lorong & Ruangan Belajar',
                'subtitle' => 'Lorong utama yang bersih, terang, dan ramah anak.',
                'photoUrl' => null,
                'rooms' => [
                    ['name' => 'Ruang A', 'description' => 'Ruang belajar kelompok A.'],
                ],
            ])
            ->assertStatus(200);
        $this->get($upHallway['url'])->assertStatus(404);

        // 4. About school (2 photos)
        $upAbout1 = $this->uploadMedia(self::VALID_JPEG, 'about1.jpg', 'image/jpeg');
        $upAbout2 = $this->uploadMedia(self::VALID_PNG, 'about2.png', 'image/png');
        $aboutRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/about', [
                'heading' => 'Rumah belajar penuh kasih',
                'description' => 'Lingkungan belajar Islami yang menyenangkan untuk anak.',
                'primaryPhotoUrl' => $upAbout1['url'],
                'secondaryPhotoUrl' => $upAbout2['url'],
                'highlights' => [
                    ['title' => 'Islami', 'description' => 'Pembiasaan doa harian setiap pagi.'],
                ],
            ]);
        $aboutRes->assertStatus(200)
            ->assertJsonPath('data.primaryPhotoMediaId', $upAbout1['id'])
            ->assertJsonPath('data.secondaryPhotoMediaId', $upAbout2['id']);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/about', [
                'heading' => 'Rumah belajar penuh kasih',
                'description' => 'Lingkungan belajar Islami yang menyenangkan untuk anak.',
                'primaryPhotoUrl' => 'assets/images/hero/about-1.jpg',
                'secondaryPhotoUrl' => $upAbout2['url'],
                'highlights' => [
                    ['title' => 'Islami', 'description' => 'Pembiasaan doa harian setiap pagi.'],
                ],
            ])
            ->assertStatus(200);
        $this->get($upAbout1['url'])->assertStatus(404);
        $this->get($upAbout2['url'])->assertStatus(200);

        // 5. Featured programs (theme enum & per-item imageMediaId)
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/featured-programs', [
                'heading' => 'Program Unggulan',
                'subtitle' => 'Program terbaik untuk tumbuh kembang anak.',
                'programs' => [
                    [
                        'badge' => 'Sains',
                        'title' => 'Sains Cilik',
                        'tagline' => 'Eksplorasi Alam',
                        'imageUrl' => 'assets/images/activities/berkebun.jpg',
                        'points' => ['Percobaan sains sederhana yang aman.'],
                        'theme' => 'invalid-theme',
                    ],
                ],
            ])
            ->assertStatus(400);

        $upProg = $this->uploadMedia(self::VALID_WEBP, 'prog.webp', 'image/webp');
        $progRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/featured-programs', [
                'heading' => 'Program Unggulan',
                'subtitle' => 'Program terbaik untuk tumbuh kembang anak.',
                'programs' => [
                    [
                        'badge' => 'Sains',
                        'title' => 'Sains Cilik',
                        'tagline' => 'Eksplorasi Alam',
                        'imageUrl' => $upProg['url'],
                        'points' => ['Percobaan sains sederhana yang aman.'],
                        'theme' => 'sage',
                    ],
                ],
            ]);
        $progRes->assertStatus(200)
            ->assertJsonPath('data.programs.0.imageMediaId', $upProg['id']);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/featured-programs', [
                'heading' => 'Program Unggulan',
                'subtitle' => 'Program terbaik untuk tumbuh kembang anak.',
                'programs' => [
                    [
                        'badge' => 'Sains',
                        'title' => 'Sains Cilik',
                        'tagline' => 'Eksplorasi Alam',
                        'imageUrl' => 'assets/images/activities/berkebun.jpg',
                        'points' => ['Percobaan sains sederhana yang aman.'],
                        'theme' => 'peach',
                    ],
                ],
            ])
            ->assertStatus(200);
        $this->get($upProg['url'])->assertStatus(404);

        // 6. Teachers team (per-item photoMediaId & cleanup)
        $upTeacher = $this->uploadMedia(self::VALID_JPEG, 'guru.jpg', 'image/jpeg');
        $teacherRes = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/teachers', [
                'heading' => 'Tim Tenaga Pendidik',
                'subtitle' => 'Para pendidik berpengalaman dan penuh kasih sayang.',
                'teachers' => [
                    [
                        'name' => 'Ibu Siti Aminah',
                        'role' => 'Wali Kelas A1',
                        'description' => 'Pendampingan adaptasi dini dan kemandirian anak.',
                        'photoUrl' => $upTeacher['url'],
                    ],
                ],
            ]);
        $teacherRes->assertStatus(200)
            ->assertJsonPath('data.teachers.0.photoMediaId', $upTeacher['id']);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/teachers', [
                'heading' => 'Tim Tenaga Pendidik',
                'subtitle' => 'Para pendidik berpengalaman dan penuh kasih sayang.',
                'teachers' => [
                    [
                        'name' => 'Ibu Siti Aminah',
                        'role' => 'Wali Kelas A1',
                        'description' => 'Pendampingan adaptasi dini dan kemandirian anak.',
                        'photoUrl' => null,
                    ],
                ],
            ])
            ->assertStatus(200);
        $this->get($upTeacher['url'])->assertStatus(404);
    }

    public function test_hero_slides_enforce_last_active_guard_empty_update_rejection_and_media_cleanup(): void
    {
        $up1 = $this->uploadMedia(self::VALID_JPEG, 'hero1.jpg', 'image/jpeg');
        $up2 = $this->uploadMedia(self::VALID_PNG, 'hero2.png', 'image/png');

        $created = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/hero-slides', [
                'imageUrl' => $up1['url'],
                'altText' => 'Slide Aktif Pertama',
                'sortOrder' => 1,
                'isActive' => true,
            ]);
        $created->assertStatus(201);
        $slideId = $created->json('data.id');

        // Empty body partial update -> 400
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson("/api/admin/site-content/hero-slides/{$slideId}", [])
            ->assertStatus(400);

        // Invalid {id} -> 400
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/hero-slides/abc', ['altText' => 'Ubah'])
            ->assertStatus(400);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson('/api/admin/site-content/hero-slides/0')
            ->assertStatus(400);

        // Cannot deactivate or delete last active slide
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson("/api/admin/site-content/hero-slides/{$slideId}", ['isActive' => false])
            ->assertStatus(400);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/site-content/hero-slides/{$slideId}")
            ->assertStatus(400);

        // Inactive slide can be deleted
        $inactive = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/hero-slides', [
                'imageUrl' => 'assets/images/hero/hero-main.jpg',
                'altText' => 'Slide Cadangan',
                'isActive' => false,
            ]);
        $inactive->assertStatus(201);
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson('/api/admin/site-content/hero-slides/' . $inactive->json('data.id'))
            ->assertStatus(200);

        // Replace media -> old media auto-cleaned
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson("/api/admin/site-content/hero-slides/{$slideId}", [
                'imageUrl' => $up2['url'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.mediaId', $up2['id']);

        $this->get($up1['url'])->assertStatus(404);
        $this->get($up2['url'])->assertStatus(200);
    }

    public function test_facilities_crud_validates_enum_defaults_and_cleans_media(): void
    {
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/facilities', [
                'title' => 'Area Bermain',
                'description' => 'Halaman luas ramah anak untuk permainan outdoor.',
                'placeholderIcon' => 'rocket',
            ])
            ->assertStatus(400);

        $upFac = $this->uploadMedia(self::VALID_WEBP, 'fac.webp', 'image/webp');
        $created = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/facilities', [
                'title' => 'Area Bermain Baru',
                'description' => 'Halaman luas ramah anak untuk permainan outdoor dan motorik.',
                'imageUrl' => $upFac['url'],
                'placeholderIcon' => 'trees',
            ]);
        $created->assertStatus(201)
            ->assertJsonPath('data.imageAlt', 'Area Bermain Baru')
            ->assertJsonPath('data.mediaId', $upFac['id']);

        $facId = $created->json('data.id');

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson("/api/admin/site-content/facilities/{$facId}", [])
            ->assertStatus(400);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson("/api/admin/site-content/facilities/{$facId}", ['title' => 'Taman Bermain Hijau'])
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Taman Bermain Hijau');

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/site-content/facilities/{$facId}")
            ->assertStatus(200);

        $this->get($upFac['url'])->assertStatus(404);
    }

    public function test_gallery_enforces_custom_slugs_max_5_home_single_featured_and_inactive_auto_unset(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Disallow 'semua' and 'home' on create/update
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/gallery', [
                'title' => 'Foto Terlarang',
                'caption' => 'Kategori semua tidak boleh dipakai pada item galeri.',
                'category' => 'semua',
                'imageUrl' => 'assets/images/activities/kriya.jpg',
            ])
            ->assertStatus(400);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/gallery', [
                'title' => 'Foto Terlarang 2',
                'caption' => 'Kategori home tidak boleh dipakai pada item galeri.',
                'category' => 'Home',
                'imageUrl' => 'assets/images/activities/kriya.jpg',
            ])
            ->assertStatus(400);

        // Seed already has 5 active showOnHome items -> 6th must fail with 400
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/gallery', [
                'title' => 'Lomba Mewarnai Anak',
                'caption' => 'Anak-anak mengikuti lomba mewarnai dengan penuh ceria.',
                'category' => 'kreativitas',
                'imageUrl' => 'assets/images/activities/kriya.jpg',
                'showOnHome' => true,
                'isHomeFeatured' => false,
                'isActive' => true,
            ])
            ->assertStatus(400);

        $adminData = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->getJson('/api/admin/site-content')
            ->json('data');

        $nonFeaturedHome = collect($adminData['galleryItems'])
            ->first(fn (array $item) => $item['showOnHome'] && !$item['isHomeFeatured']);
        $this->assertNotNull($nonFeaturedHome);

        // Deactivating frees homepage slot and unsets showOnHome
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson('/api/admin/site-content/gallery/' . $nonFeaturedHome['id'], ['isActive' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.showOnHome', false)
            ->assertJsonPath('data.isHomeFeatured', false);

        // Creating new featured home item succeeds, sets showOnHome=true, clears previous featured
        $newFeatured = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/gallery', [
                'title' => 'Pawai Muharram Ceria',
                'caption' => 'Anak-anak mengikuti pawai Tahun Baru Islam bersama guru dan orang tua.',
                'category' => 'keagamaan',
                'imageUrl' => 'assets/images/activities/manasik-haji.jpg',
                'showOnHome' => false, // will be forced true because isHomeFeatured=true
                'isHomeFeatured' => true,
                'homeBadge' => 'Momen Spesial',
                'sortOrder' => 15,
                'isActive' => true,
            ]);
        $newFeatured->assertStatus(201)
            ->assertJsonPath('data.showOnHome', true)
            ->assertJsonPath('data.isHomeFeatured', true);

        $publicSite = $this->getJson('/api/site-content')->json('data');
        $this->assertCount(5, $publicSite['homeActivities']);
        $this->assertSame('Pawai Muharram Ceria', $publicSite['homeActivities'][0]['title']);
        $featuredCount = collect($publicSite['homeActivities'])->where('isHomeFeatured', true)->count();
        $this->assertSame(1, $featuredCount);

        // Custom category slug normalization
        $customCat = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/gallery', [
                'title' => 'Ekstra Kurikuler Panahan',
                'caption' => 'Anak-anak berlatih fokus dan koordinasi melalui panahan aman.',
                'category' => 'Ekstra Kurikuler!',
                'imageUrl' => 'assets/images/activities/berkebun.jpg',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'sortOrder' => 30,
                'isActive' => true,
            ]);
        $customCat->assertStatus(201)
            ->assertJsonPath('data.category', 'ekstra-kurikuler');

        // Public gallery filtering with 'semua' and custom category
        $this->getJson('/api/gallery?category=semua')
            ->assertStatus(200);
        $this->assertCount(14, $this->getJson('/api/gallery?category=semua')->json('data'));

        $filtered = $this->getJson('/api/gallery?category=Ekstra%20Kurikuler');
        $filtered->assertStatus(200);
        $this->assertCount(1, $filtered->json('data'));
        $this->assertSame('Ekstra Kurikuler Panahan', $filtered->json('data.0.title'));
    }

    public function test_achievements_crud_validates_year_orders_properly_and_cleans_media(): void
    {
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/achievements', [
                'title' => 'Juara 1 Mewarnai',
                'description' => 'Meraih juara pertama lomba mewarnai tingkat kecamatan.',
                'achievementYear' => '26',
            ])
            ->assertStatus(400);

        $upAch = $this->uploadMedia(self::VALID_PNG, 'piala.png', 'image/png');

        $a1 = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/achievements', [
                'title' => 'Prestasi Tahun 2025/2026',
                'description' => 'Meraih penghargaan sekolah ramah anak tingkat kabupaten.',
                'achievementYear' => '2025/2026',
                'imageUrl' => $upAch['url'],
                'sortOrder' => 2,
                'isActive' => true,
            ]);
        $a1->assertStatus(201)
            ->assertJsonPath('data.imageAlt', 'Prestasi Tahun 2025/2026')
            ->assertJsonPath('data.category', 'Prestasi Sekolah');

        $a2 = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/achievements', [
                'title' => 'Prestasi Tahun 2026',
                'description' => 'Juara 1 lomba hafalan surat pendek tingkat kecamatan.',
                'achievementYear' => '2026',
                'sortOrder' => 1,
                'isActive' => true,
            ]);
        $a2->assertStatus(201);

        $a3 = $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->postJson('/api/admin/site-content/achievements', [
                'title' => 'Prestasi Nonaktif',
                'description' => 'Tidak boleh tampil di endpoint publik prestasi.',
                'achievementYear' => '2027',
                'isActive' => false,
            ]);
        $a3->assertStatus(201);

        $publicList = $this->getJson('/api/achievements');
        $publicList->assertStatus(200);
        $items = $publicList->json('data');
        $this->assertCount(2, $items);
        $this->assertSame('2026', $items[0]['achievementYear']);
        $this->assertSame('2025/2026', $items[1]['achievementYear']);

        // Update & delete + media cleanup
        $a1Id = $a1->json('data.id');
        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson("/api/admin/site-content/achievements/{$a1Id}", [])
            ->assertStatus(400);

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->putJson("/api/admin/site-content/achievements/{$a1Id}", [
                'title' => 'Prestasi Tahun Ajaran 2025/2026',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Prestasi Tahun Ajaran 2025/2026');

        $this->withHeader('Authorization', 'Bearer ' . $this->adminToken)
            ->deleteJson("/api/admin/site-content/achievements/{$a1Id}")
            ->assertStatus(200);

        $this->get($upAch['url'])->assertStatus(404);
    }
}
