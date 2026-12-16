<?php

namespace Database\Seeders;

use App\Services\Support\InitialSiteContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedNewsArticles();
        $this->seedSiteContent();
        $this->seedInitialAdmin();
    }

    private function seedNewsArticles(): void
    {
        foreach (InitialSiteContent::articles() as $article) {
            DB::statement(
                'INSERT INTO news_articles (
                    slug, title, category, chip_class, excerpt, paragraphs,
                    image_url, image_alt, placeholder_label, is_featured, is_published,
                    published_date, author_name
                )
                VALUES (?, ?, ?, ?, ?, ?::text[], ?, ?, ?, ?, ?, ?::date, ?)
                ON CONFLICT (slug) DO NOTHING',
                [
                    $article['slug'],
                    $article['title'],
                    $article['category'],
                    $article['chipClass'],
                    $article['excerpt'],
                    $this->encodePgTextArray($article['paragraphs']),
                    $article['imageUrl'] !== '' ? $article['imageUrl'] : null,
                    $article['imageAlt'],
                    $article['placeholderLabel'],
                    $article['isFeatured'] ? 'true' : 'false',
                    $article['isPublished'] ? 'true' : 'false',
                    $article['publishedDate'],
                    $article['authorName'],
                ]
            );
        }
    }

    private function seedSiteContent(): void
    {
        $settings = [
            'hero_content' => InitialSiteContent::heroContent(),
            'principal_greeting' => InitialSiteContent::principalGreeting(),
            'hallway_info' => InitialSiteContent::hallwayInfo(),
            'about_school' => InitialSiteContent::aboutSchool(),
            'featured_programs' => InitialSiteContent::featuredPrograms(),
            'teachers_team' => InitialSiteContent::teachersTeam(),
        ];

        foreach ($settings as $key => $value) {
            DB::statement(
                'INSERT INTO site_settings (key, value)
                 VALUES (?, ?::jsonb)
                 ON CONFLICT (key) DO NOTHING',
                [$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
            );
        }

        if (DB::table('hero_slides')->count() === 0) {
            foreach (InitialSiteContent::heroSlides() as $slide) {
                DB::table('hero_slides')->insert([
                    'image_url' => $slide['imageUrl'],
                    'alt_text' => $slide['altText'],
                    'sort_order' => $slide['sortOrder'],
                    'is_active' => true,
                ]);
            }
        }

        if (DB::table('school_facilities')->count() === 0) {
            foreach (InitialSiteContent::facilities() as $item) {
                DB::table('school_facilities')->insert([
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'image_url' => $item['imageUrl'],
                    'image_alt' => $item['imageAlt'],
                    'placeholder_icon' => $item['placeholderIcon'],
                    'sort_order' => $item['sortOrder'],
                    'is_active' => true,
                ]);
            }
        }

        if (DB::table('gallery_items')->count() === 0) {
            foreach (InitialSiteContent::galleryItems() as $item) {
                DB::table('gallery_items')->insert([
                    'title' => $item['title'],
                    'short_description' => $item['shortDescription'],
                    'caption' => $item['caption'],
                    'category' => $item['category'],
                    'image_url' => $item['imageUrl'],
                    'image_alt' => $item['imageAlt'],
                    'show_on_home' => $item['showOnHome'],
                    'is_home_featured' => $item['isHomeFeatured'],
                    'home_badge' => $item['homeBadge'],
                    'sort_order' => $item['sortOrder'],
                    'is_active' => true,
                ]);
            }
        }
    }

    private function seedInitialAdmin(): void
    {
        $adminConfig = config('aba.admin_initial', []);
        $username = trim((string) ($adminConfig['username'] ?? ''));
        $email = trim((string) ($adminConfig['email'] ?? ''));
        $password = (string) ($adminConfig['password'] ?? '');
        $fullName = trim((string) ($adminConfig['name'] ?? 'Tata Usaha BA Aisyiyah Pacitan'));
        if ($fullName === '') {
            $fullName = 'Tata Usaha BA Aisyiyah Pacitan';
        }

        if ($username === '' || $email === '') {
            return;
        }

        $trimmedPassword = trim($password);
        if (mb_strlen($trimmedPassword) < 8 || preg_match('/^ganti_/i', $trimmedPassword)) {
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        DB::statement(
            "INSERT INTO admins (username, email, password_hash, full_name, role)
             VALUES (?, ?, ?, ?, 'admin')
             ON CONFLICT (username) DO UPDATE
             SET email = EXCLUDED.email,
                 password_hash = EXCLUDED.password_hash,
                 full_name = EXCLUDED.full_name,
                 updated_at = NOW()",
            [$username, $email, $passwordHash, $fullName]
        );
    }

    private function encodePgTextArray(array $items): string
    {
        $escaped = array_map(static function (string $item): string {
            $item = str_replace(['\\', '"'], ['\\\\', '\\"'], $item);

            return '"' . $item . '"';
        }, $items);

        return '{' . implode(',', $escaped) . '}';
    }
}
