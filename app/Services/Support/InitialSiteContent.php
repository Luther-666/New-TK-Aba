<?php

namespace App\Services\Support;

final class InitialSiteContent
{
    public static function heroContent(): array
    {
        return [
            'heading' => 'Bisa, Hebat, Gembira, Siap Bersekolah',
            'subtitle' => 'Bustanul Athfal Aisyiyah Pacitan hadir sebagai Sekolah Ramah Anak yang mendampingi anak usia 4-6 tahun tumbuh berakhlak mulia, mencintai sains, dan belajar ceria 6 hari setiap pekan.',
            'primaryCtaLabel' => 'Daftar PPDB 2026/2027',
            'secondaryCtaLabel' => 'Kenali Sekolah Kami',
            'infoLine' => 'Sekolah Ramah Anak · Usia 4-6 tahun (Kelompok A & B)',
        ];
    }

    public static function hallwayInfo(): array
    {
        return [
            'title' => 'Lorong & Lingkungan Ruangan Kelas',
            'subtitle' => 'Suasana lorong yang bersih, terang, dan tertata rapi menyambut anak-anak setiap pagi menuju ruang belajar yang aman dan ramah anak.',
            'photoUrl' => null,
            'photoMediaId' => null,
            'photoAlt' => 'Foto lorong dan lingkungan sekolah Bustanul Athfal Aisyiyah Pacitan',
            'rooms' => [
                [
                    'name' => 'Ruang Kelas Kelompok A',
                    'tag' => 'Usia 4-5 Tahun',
                    'description' => 'Ruang belajar ceria dengan meja-kursi proporsional anak, area bermain balok, dan rak alat peraga yang mudah dijangkau.',
                ],
                [
                    'name' => 'Ruang Kelas Kelompok B',
                    'tag' => 'Usia 5-6 Tahun',
                    'description' => 'Ruang belajar aktif untuk penguatan pra-literasi, sains sederhana, proyek tematik, dan kesiapan memasuki Sekolah Dasar.',
                ],
                [
                    'name' => 'Mushola Mini',
                    'tag' => 'Program Religius',
                    'description' => 'Ruang ibadah berskala anak yang bersih dan tenang untuk pembiasaan wudhu, shalat dhuha, dan hafalan doa harian.',
                ],
                [
                    'name' => 'Pojok Baca & Literasi',
                    'tag' => 'Literasi Dini',
                    'description' => 'Sudut membaca yang hangat dengan koleksi buku cerita bergambar dan kisah keteladanan untuk menumbuhkan minat baca.',
                ],
                [
                    'name' => 'Area Bermain & Eksplorasi',
                    'tag' => 'Motorik & Sains',
                    'description' => 'Halaman dan sudut bermain teduh untuk senam pagi, aktivitas motorik kasar, serta percobaan sains sederhana.',
                ],
                [
                    'name' => 'Ruang Tata Usaha & Layanan Orang Tua',
                    'tag' => 'Layanan Sekolah',
                    'description' => 'Ruang penerimaan tamu, administrasi pendaftaran, dan konsultasi perkembangan anak bersama guru dan kepala sekolah.',
                ],
            ],
        ];
    }

    public static function principalGreeting(): array
    {
        return [
            'photoUrl' => null,
            'photoMediaId' => null,
            'photoAlt' => 'Foto Kepala Bustanul Athfal Aisyiyah Pacitan',
            'name' => 'Pimpinan Bustanul Athfal Aisyiyah Pacitan',
            'role' => 'Kepala Sekolah',
            'heading' => 'Tumbuh bersama dalam kebiasaan baik setiap hari',
            'salutation' => "Assalamu'alaikum warahmatullahi wabarakatuh,",
            'paragraphs' => [
                'Tahun-tahun pertama sekolah menjadi dasar bagi anak mengenal adab, doa harian, dan rasa senang saat belajar. Di Bustanul Athfal Aisyiyah Pacitan, para guru mendampingi setiap anak dengan sabar agar mereka nyaman beradaptasi sejak hari pertama.',
                'Kami mengajak orang tua berjalan beriringan bersama sekolah, saling berbagi kabar perkembangan anak, agar kebiasaan baik di kelas berlanjut hingga di rumah.',
            ],
        ];
    }

    public static function aboutSchool(): array
    {
        return [
            'heading' => 'Rumah belajar pertama yang hangat bagi buah hati Anda',
            'description' => "Sebagai bagian dari jaringan pendidikan anak usia dini 'Aisyiyah, Bustanul Athfal Aisyiyah Pacitan memadukan pembinaan nilai keislaman dan Kemuhammadiyahan dengan aktivitas bermain yang mendorong keberanian anak bertanya dan mencoba.",
            'primaryPhotoUrl' => 'assets/images/hero/about-1.jpg',
            'primaryPhotoAlt' => 'Guru membacakan buku cerita bergambar kepada anak-anak di kelas',
            'secondaryPhotoUrl' => 'assets/images/hero/about-2.jpg',
            'secondaryPhotoAlt' => 'Anak-anak Bustanul Athfal Aisyiyah Pacitan berdoa bersama sebelum memulai kegiatan',
            'highlights' => [
                [
                    'title' => 'Islami',
                    'description' => 'Pembiasaan doa harian, surat pendek, dan adab bersikap ditanamkan lewat contoh nyata guru.',
                ],
                [
                    'title' => 'Ceria',
                    'description' => 'Kegiatan belajar dirangkai melalui permainan edukatif, gerak, lagu, dan eksplorasi tanpa tekanan.',
                ],
                [
                    'title' => 'Mandiri',
                    'description' => 'Anak dilatih merapikan perlengkapan sendiri, berbagi dengan teman, dan berani bercerita.',
                ],
            ],
            'ctaLabel' => 'Baca profil Bustanul Athfal Aisyiyah Pacitan',
        ];
    }

    public static function featuredPrograms(): array
    {
        return [
            'heading' => 'Dua Program Unggulan Bustanul Athfal Aisyiyah Pacitan',
            'subtitle' => 'Memadukan eksplorasi sains yang menumbuhkan nalar kritis dengan pembiasaan nilai religius sejak usia dini.',
            'programs' => [
                [
                    'badge' => 'A. Program Sains',
                    'title' => 'Program Sains',
                    'tagline' => 'Eksplorasi, Percobaan Sederhana & Nalar Kritis',
                    'imageUrl' => 'assets/images/activities/berkebun.jpg',
                    'imageAlt' => 'Anak-anak mengikuti eksplorasi sains dan merawat tanaman pada Program Sains',
                    'points' => [
                        'Mengenalkan anak pada dunia sains melalui kegiatan eksplorasi alam dan percobaan sederhana yang aman serta menyenangkan.',
                        'Mengembangkan rasa ingin tahu, kreativitas, keberanian bertanya, dan kemampuan berpikir kritis anak sejak dini.',
                    ],
                    'footerTag' => 'Eksplorasi & Percobaan',
                    'theme' => 'sage',
                ],
                [
                    'badge' => 'B. Program Religius',
                    'title' => 'Program Religius',
                    'tagline' => 'Nilai Keagamaan, Akhlak Mulia & Kebiasaan Positif',
                    'imageUrl' => 'assets/images/hero/about-2.jpg',
                    'imageAlt' => 'Anak-anak berdoa bersama guru dalam pembiasaan Program Religius',
                    'points' => [
                        "Membiasakan anak mengenal dan menerapkan nilai-nilai keagamaan melalui doa harian, Dawamul Qur'an, praktik wudhu, dan shalat dhuha.",
                        'Menanamkan karakter islami, akhlak santun, kedisiplinan, dan kebiasaan positif sejak dini melalui teladan para guru.',
                    ],
                    'footerTag' => 'Karakter & Ibadah',
                    'theme' => 'peach',
                ],
            ],
        ];
    }

    public static function teachersTeam(): array
    {
        return [
            'heading' => 'Tim Tenaga Pendidik',
            'subtitle' => 'Para guru pendamping yang sabar, komunikatif, dan berpengalaman dalam mendampingi tumbuh kembang anak usia 4-6 tahun di setiap kelompok belajar.',
            'teachers' => [
                [
                    'name' => 'Pendamping Kelas A1',
                    'role' => 'Wali Kelas Kelompok A1',
                    'description' => 'Pendampingan adaptasi dini, kemandirian, dan bermain sensori.',
                    'photoUrl' => null,
                    'photoAlt' => 'Foto Pendamping Kelas A1',
                ],
                [
                    'name' => 'Pendamping Kelas A2',
                    'role' => 'Wali Kelas Kelompok A2',
                    'description' => 'Pembiasaan doa harian, motorik halus, dan interaksi sosial.',
                    'photoUrl' => null,
                    'photoAlt' => 'Foto Pendamping Kelas A2',
                ],
                [
                    'name' => 'Pendamping Kelas B1',
                    'role' => 'Wali Kelas Kelompok B1',
                    'description' => 'Penguatan pra-literasi, pra-numerasi, dan kesiapan SD.',
                    'photoUrl' => null,
                    'photoAlt' => 'Foto Pendamping Kelas B1',
                ],
                [
                    'name' => 'Pembimbing Ibadah & Tahfidz',
                    'role' => 'Pendamping Tahfidz & Sentra',
                    'description' => "Bimbingan surat pendek Juz 'Amma dan praktik ibadah harian.",
                    'photoUrl' => null,
                    'photoAlt' => 'Foto Pembimbing Ibadah & Tahfidz',
                ],
            ],
        ];
    }

    public static function heroSlides(): array
    {
        return [
            [
                'imageUrl' => 'assets/images/hero/hero-main.jpg',
                'altText' => 'Guru mendampingi anak-anak Bustanul Athfal Aisyiyah Pacitan bermain balok kayu di kelas',
                'sortOrder' => 1,
            ],
            [
                'imageUrl' => 'assets/images/activities/manasik-haji.jpg',
                'altText' => 'Anak-anak Bustanul Athfal Aisyiyah Pacitan mengikuti kegiatan manasik haji cilik',
                'sortOrder' => 2,
            ],
            [
                'imageUrl' => 'assets/images/hero/about-1.jpg',
                'altText' => 'Guru membacakan buku cerita bergambar bersama siswa di ruang kelas',
                'sortOrder' => 3,
            ],
            [
                'imageUrl' => 'assets/images/activities/senam-pagi.jpg',
                'altText' => 'Anak-anak mengikuti senam pagi ceria bersama guru di halaman sekolah',
                'sortOrder' => 4,
            ],
        ];
    }

    public static function facilities(): array
    {
        return [
            [
                'title' => 'Ruang Kelas Nyaman',
                'description' => 'Ruangan terang dengan pencahayaan alami, furnitur ergonomis anak, dan rak alat peraga edukatif.',
                'imageUrl' => 'assets/images/facilities/ruang-kelas.jpg',
                'imageAlt' => 'Ruang kelas Bustanul Athfal Aisyiyah Pacitan dengan meja kayu rendah dan rak mainan edukatif',
                'placeholderIcon' => 'school',
                'sortOrder' => 1,
            ],
            [
                'title' => 'Area Bermain Luar Ruang',
                'description' => 'Halaman bermain teduh untuk aktivitas motorik kasar, keseimbangan, dan interaksi sosial anak.',
                'imageUrl' => null,
                'imageAlt' => 'Area bermain luar ruang Bustanul Athfal Aisyiyah Pacitan',
                'placeholderIcon' => 'trees',
                'sortOrder' => 2,
            ],
            [
                'title' => 'Pojok Baca & Literasi',
                'description' => 'Sudut tenang berisi buku cerita bergambar dan kisah keteladanan untuk menumbuhkan minat baca.',
                'imageUrl' => 'assets/images/facilities/pojok-baca.jpg',
                'imageAlt' => 'Pojok baca ramah anak dengan rak buku bergambar dan bantalan duduk',
                'placeholderIcon' => 'book-open',
                'sortOrder' => 3,
            ],
            [
                'title' => 'Mushola Mini',
                'description' => 'Ruang ibadah berskala anak untuk membiasakan praktik wudhu, shalat berjamaah, dan tadarus ceria.',
                'imageUrl' => 'assets/images/facilities/mushola.jpg',
                'imageAlt' => 'Mushola mini ramah anak dengan karpet bersih dan sajadah tertata',
                'placeholderIcon' => 'sparkles',
                'sortOrder' => 4,
            ],
        ];
    }

    public static function galleryItems(): array
    {
        return [
            [
                'title' => 'Manasik Haji Cilik',
                'shortDescription' => 'Pengenalan ibadah haji dengan suasana gembira dan tertib.',
                'caption' => 'Praktik rukun Islam kelima berkelompok di halaman sekolah untuk menanamkan kecintaan beribadah sejak dini.',
                'category' => 'keagamaan',
                'imageUrl' => 'assets/images/activities/manasik-haji.jpg',
                'imageAlt' => 'Anak-anak mengikuti praktik Manasik Haji Cilik',
                'showOnHome' => true,
                'isHomeFeatured' => true,
                'homeBadge' => 'Kegiatan Keagamaan',
                'sortOrder' => 1,
            ],
            [
                'title' => 'Pembiasaan Doa Harian',
                'shortDescription' => 'Menanamkan adab berdoa dan ketenangan diri sejak pagi.',
                'caption' => 'Anak-anak melantunkan doa harian dan surat pendek bersama guru di awal kegiatan pagi.',
                'category' => 'keagamaan',
                'imageUrl' => 'assets/images/hero/about-2.jpg',
                'imageAlt' => 'Anak-anak berdoa bersama guru di ruang kelas',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 2,
            ],
            [
                'title' => 'Bermain Balok Edukatif',
                'shortDescription' => 'Melatih koordinasi tangan, fokus, dan kerja sama.',
                'caption' => 'Melatih logika ruang, kerja sama, dan imajinasi anak melalui permainan konstruksi balok kayu.',
                'category' => 'belajar',
                'imageUrl' => 'assets/images/hero/hero-main.jpg',
                'imageAlt' => 'Guru mendampingi siswa menyusun balok kayu',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 3,
            ],
            [
                'title' => 'Sesi Bercerita Bersama',
                'shortDescription' => 'Mengasah imajinasi dan kemampuan menyimak anak.',
                'caption' => 'Sesi membacakan buku cerita bergambar untuk memperkaya kosakata dan daya simak anak.',
                'category' => 'belajar',
                'imageUrl' => 'assets/images/hero/about-1.jpg',
                'imageAlt' => 'Guru membacakan buku cerita di hadapan siswa',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 4,
            ],
            [
                'title' => 'Kriya & Kreativitas',
                'shortDescription' => 'Eksplorasi seni gunting-tempel dan warna di kelas.',
                'caption' => 'Anak membuat karya lipat dan kolase kertas guna melatih motorik halus dan rasa percaya diri.',
                'category' => 'kreativitas',
                'imageUrl' => 'assets/images/activities/kriya.jpg',
                'imageAlt' => 'Siswa berkarya kerajinan kertas di meja belajar',
                'showOnHome' => true,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 5,
            ],
            [
                'title' => 'Market Day Anak',
                'shortDescription' => 'Belajar berhitung sederhana sambil berinteraksi santun.',
                'caption' => 'Melatih jiwa kewirausahaan sederhana, sopan santun saat berinteraksi, dan pengenalan jajanan sehat.',
                'category' => 'kreativitas',
                'imageUrl' => 'assets/images/activities/market-day.jpg',
                'imageAlt' => 'Anak-anak berjualan buah dan camilan pada acara Market Day',
                'showOnHome' => true,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 6,
            ],
            [
                'title' => 'Berkebun & Cinta Alam',
                'shortDescription' => 'Menumbuhkan kepedulian terhadap tanaman dan lingkungan.',
                'caption' => 'Mengenalkan proses pertumbuhan tanaman melalui praktik langsung menyiram sayuran sekolah.',
                'category' => 'belajar',
                'imageUrl' => 'assets/images/activities/berkebun.jpg',
                'imageAlt' => 'Anak-anak menyiram tanaman sayur bersama guru',
                'showOnHome' => true,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 7,
            ],
            [
                'title' => 'Senam Pagi Ceria',
                'shortDescription' => 'Menjaga kebugaran dan keceriaan motorik kasar anak.',
                'caption' => 'Aktivitas kebugaran pagi di halaman teduh sebelum memasuki kegiatan kelas inti.',
                'category' => 'kreativitas',
                'imageUrl' => 'assets/images/activities/senam-pagi.jpg',
                'imageAlt' => 'Anak-anak melakukan senam pagi bersama guru',
                'showOnHome' => true,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 8,
            ],
            [
                'title' => 'Peringatan Hari Guru',
                'shortDescription' => 'Momen kehangatan antara peserta didik dan pendidik.',
                'caption' => 'Melatih rasa hormat dan terima kasih anak kepada pendidik dengan karya bunga buatan tangan.',
                'category' => 'belajar',
                'imageUrl' => 'assets/images/news/hari-guru.jpg',
                'imageAlt' => 'Anak-anak menyerahkan bunga kertas kepada guru',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 9,
            ],
            [
                'title' => 'Ruang Kelas Nyaman',
                'shortDescription' => 'Lingkungan belajar yang tenang dan terorganisasi rapi.',
                'caption' => 'Penataan meja rendah, rak alat permainan edukatif terbuka, dan jendela terang alami.',
                'category' => 'fasilitas',
                'imageUrl' => 'assets/images/facilities/ruang-kelas.jpg',
                'imageAlt' => 'Suasana ruang kelas bersih dengan cahaya matahari',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 10,
            ],
            [
                'title' => 'Pojok Baca & Literasi',
                'shortDescription' => 'Ruang baca hangat untuk membangun budaya literasi dini.',
                'caption' => 'Sudut nyaman dengan rak buku rendah agar anak mudah memilih bacaan kesukaannya sendiri.',
                'category' => 'fasilitas',
                'imageUrl' => 'assets/images/facilities/pojok-baca.jpg',
                'imageAlt' => 'Pojok baca ramah anak dengan bantal duduk',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 11,
            ],
            [
                'title' => 'Mushola Mini',
                'shortDescription' => 'Sarana pembiasaan ibadah harian yang bersih dan nyaman.',
                'caption' => 'Ruang ibadah bersih dengan karpet lembut dan sajadah kecil tertata rapi untuk latihan shalat.',
                'category' => 'keagamaan',
                'imageUrl' => 'assets/images/facilities/mushola.jpg',
                'imageAlt' => 'Interior mushola mini ramah anak',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 12,
            ],
            [
                'title' => 'Ruang Konsultasi Orang Tua',
                'shortDescription' => 'Fasilitas diskusi ramah antara wali murid dan pihak sekolah.',
                'caption' => 'Area penerimaan orang tua dan konsultasi perkembangan anak bersama kepala sekolah dan guru.',
                'category' => 'fasilitas',
                'imageUrl' => 'assets/images/news/ppdb-2027.jpg',
                'imageAlt' => 'Ruang konsultasi orang tua dan guru di sekolah',
                'showOnHome' => false,
                'isHomeFeatured' => false,
                'homeBadge' => '',
                'sortOrder' => 13,
            ],
        ];
    }

    public static function articles(): array
    {
        return [
            [
                'slug' => 'peringatan-hari-guru-nasional-2026',
                'title' => 'Peringatan Hari Guru Nasional 2026',
                'category' => 'Kegiatan',
                'chipClass' => 'chip-sage',
                'publishedDate' => '2026-11-25',
                'authorName' => 'Tim Publikasi Bustanul Athfal Aisyiyah Pacitan',
                'imageUrl' => 'assets/images/news/hari-guru.jpg',
                'imageAlt' => 'Anak-anak menyerahkan bunga karya tangan kepada guru dalam peringatan Hari Guru Nasional',
                'placeholderLabel' => null,
                'isFeatured' => true,
                'isPublished' => true,
                'excerpt' => 'Anak-anak merayakan Hari Guru dengan membuat bunga kertas sederhana dan mengucapkan terima kasih kepada para pendidik yang membimbing setiap hari.',
                'paragraphs' => [
                    'Suasana hangat menyelimuti ruang kelas Bustanul Athfal Aisyiyah Pacitan dalam rangka memperingati Hari Guru Nasional 2026. Sejak pagi, anak-anak Kelompok A dan B mengikuti kegiatan membuat bunga kertas warna-warni serta kartu ucapan sederhana bersama pendamping.',
                    'Melalui kegiatan ini, para guru membiasakan anak mengenal arti bersyukur, menghormati orang tua serta pendidik, dan berani menyampaikan terima kasih dengan sopan.',
                    'Setelah kegiatan kriya selesai, perwakilan peserta didik menyerahkan rangkaian bunga kertas tersebut kepada para ustadzah di kelas masing-masing, dilanjutkan dengan doa bersama dan permainan kelompok yang ceria.',
                ],
            ],
            [
                'slug' => 'ppdb-tahun-ajaran-2027-2028-segera-dibuka',
                'title' => 'PPDB Tahun Ajaran 2027/2028 Segera Dibuka',
                'category' => 'Pengumuman',
                'chipClass' => 'chip-sun',
                'publishedDate' => '2026-11-18',
                'authorName' => 'Panitia PPDB Bustanul Athfal Aisyiyah Pacitan',
                'imageUrl' => 'assets/images/news/ppdb-2027.jpg',
                'imageAlt' => 'Orang tua dan calon siswa berkonsultasi pendaftaran peserta didik baru bersama guru',
                'placeholderLabel' => null,
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Informasi awal jadwal penerimaan murid baru untuk Kelompok A dan Kelompok B beserta dokumen persiapan orang tua.',
                'paragraphs' => [
                    'Bustanul Athfal Aisyiyah Pacitan bersiap membuka Penerimaan Peserta Didik Baru (PPDB) Tahun Ajaran 2027/2028 untuk Kelompok A (usia 4–5 tahun) dan Kelompok B (usia 5–6 tahun).',
                    'Orang tua dapat mulai menyiapkan kelengkapan berkas dasar seperti salinan Akta Kelahiran dan Kartu Keluarga (KK). Sesuai prinsip pembelajaran ramah anak, penerimaan siswa baru tidak memberlakukan tes membaca, menulis, maupun berhitung.',
                    'Rincian komponen biaya pendidikan, pilihan metode pembayaran, dan formulir pendaftaran awal kini dapat diakses langsung melalui halaman PPDB website ini atau berkonsultasi via WhatsApp sekolah.',
                ],
            ],
            [
                'slug' => 'parenting-class-mendampingi-anak-belajar-di-rumah',
                'title' => 'Parenting Class: Mendampingi Anak Belajar di Rumah',
                'category' => 'Parenting',
                'chipClass' => 'chip-peach',
                'publishedDate' => '2026-11-10',
                'authorName' => 'Tim Kurikulum & Konseling',
                'imageUrl' => '',
                'imageAlt' => 'Dokumentasi kegiatan Parenting Class wali murid',
                'placeholderLabel' => 'Foto Parenting Class',
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Sesi berbagi antara wali murid dan pendidik tentang membangun rutinitas membaca dan pembiasaan doa di rumah.',
                'paragraphs' => [
                    'Sinergi antara rumah dan sekolah menjadi kunci utama keberhasilan pendidikan anak usia dini. Melalui kegiatan Parenting Class bulanan, wali murid berdiskusi mengenai cara mendampingi anak membangun kebiasaan baik tanpa paksaan.',
                    'Materi yang diangkat mencakup penyusunan rutinitas tidur dan bermain gawai yang sehat, teknik membacakan buku cerita sebelum tidur selama 10 menit, serta cara mengajak anak menghafal doa harian lewat kegiatan nyata.',
                    'Sesi ditutup dengan tanya jawab seputar tantangan keseharian orang tua dalam menghadapi emosi anak usia 4–6 tahun dengan pendekatan komunikasi yang tenang dan tegas penuh kasih.',
                ],
            ],
            [
                'slug' => 'praktik-manasik-haji-cilik-pacitan',
                'title' => 'Praktik Manasik Haji Cilik Kenalkan Rukun Islam Sejak Dini',
                'category' => 'Kegiatan',
                'chipClass' => 'chip-sage',
                'publishedDate' => '2026-11-02',
                'authorName' => 'Tim Keagamaan Sekolah',
                'imageUrl' => 'assets/images/activities/manasik-haji.jpg',
                'imageAlt' => 'Anak-anak berpakaian ihram putih mengikuti kegiatan manasik haji cilik',
                'placeholderLabel' => null,
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Mengenakan busana putih ihram, peserta didik mengikuti praktik thawaf dan sa’i dengan penuh semangat dan tertib.',
                'paragraphs' => [
                    'Halaman Bustanul Athfal Aisyiyah Pacitan tampak semarak ketika anak-anak mengikuti kegiatan Manasik Haji Cilik. Dengan bimbingan para guru, siswa diajak mengenal tahapan ibadah haji secara sederhana melalui pengalaman langsung.',
                    "Anak-anak berlatih membaca talbiyah bersama, berjalan teratur mengelilingi replika Ka'bah, dan mempraktikkan sikap sabar mengantre dalam kelompoknya masing-masing.",
                    'Kegiatan ini diharapkan menumbuhkan kesan indah tentang ibadah sekaligus melatih kedisiplinan dan kebersamaan antarteman.',
                ],
            ],
            [
                'slug' => 'market-day-melatih-kemandirian-dan-kejujuran',
                'title' => 'Market Day Anak: Belajar Jujur, Berhitung, dan Santun',
                'category' => 'Kegiatan',
                'chipClass' => 'chip-sage',
                'publishedDate' => '2026-10-24',
                'authorName' => 'Tim Pembelajaran Proyek',
                'imageUrl' => 'assets/images/activities/market-day.jpg',
                'imageAlt' => 'Anak-anak mengenakan celemek di stan Market Day menjajakan makanan sehat',
                'placeholderLabel' => null,
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Melalui proyek Market Day, siswa berlatih menawarkan makanan sehat buatan keluarga serta mempraktikkan adab jual beli.',
                'paragraphs' => [
                    'Sebagai puncak tema proyek kewirausahaan ramah anak, siswa Kelompok B dan A menggelar Market Day sederhana di area selasar sekolah.',
                    'Anak-anak belajar mengucapkan salam ketika pembeli datang, menyebutkan harga jajanan sehat yang dibawa, serta mengembalikan uang kembalian sederhana dengan didampingi guru.',
                    'Aktivitas menyenangkan ini mengintegrasikan kemampuan berhitung, keberanian berkomunikasi, serta nilai kejujuran dalam bermuamalah.',
                ],
            ],
            [
                'slug' => 'kebun-mini-sekolah-ajak-anak-cinta-alam',
                'title' => 'Panen Sayuran di Kebun Mini Sekolah Bersama Siswa',
                'category' => 'Prestasi',
                'chipClass' => 'chip-sun',
                'publishedDate' => '2026-10-14',
                'authorName' => 'Tim Sains & Alam',
                'imageUrl' => 'assets/images/activities/berkebun.jpg',
                'imageAlt' => 'Anak-anak menyiram tanaman sayur pada bedeng kayu kebun sekolah',
                'placeholderLabel' => null,
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Tanaman sawi dan bayam yang dirawat bersama selama beberapa pekan akhirnya siap dipanen sebagai wujud belajar tanggung jawab.',
                'paragraphs' => [
                    'Setiap pagi sebelum masuk kelas, anak-anak bergiliran menyiram bedeng tanaman sayur di pojok kebun sekolah. Mereka mengamati sendiri bagaimana biji kecil bertunas hingga berdaun lebar.',
                    'Saat masa panen tiba, anak-anak sangat gembira melihat hasil perawatan rutin yang dilakukan bersama teman sekelas. Pengalaman ini menanamkan rasa syukur atas nikmat alam dan kebiasaan makan sayuran.',
                    'Pendekatan sains berbasis alam akan terus menjadi agenda rutin pembelajaran Kurikulum Merdeka di Bustanul Athfal Aisyiyah Pacitan.',
                ],
            ],
            [
                'slug' => 'pojok-baca-baru-perkaya-literasi-anak',
                'title' => 'Penataan Pojok Baca Nyaman untuk Menumbuhkan Minat Baca',
                'category' => 'Pengumuman',
                'chipClass' => 'chip-sun',
                'publishedDate' => '2026-10-03',
                'authorName' => 'Tim Sarana Sekolah',
                'imageUrl' => 'assets/images/facilities/pojok-baca.jpg',
                'imageAlt' => 'Pojok baca baru dengan rak buku rendah dan bantal duduk yang nyaman',
                'placeholderLabel' => null,
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Rak buku rendah setinggi anak dan bantal duduk empuk kini melengkapi sudut literasi di lingkungan ruang kelas.',
                'paragraphs' => [
                    'Sebagai upaya meningkatkan minat literasi sejak dini, sekolah memperbarui penataan Pojok Baca dengan rak kayu rendah yang mudah dijangkau anak serta pencahayaan alami yang terang.',
                    'Koleksi buku terdiri dari cerita bergambar, buku pengenalan alam, kisah keteladanan nabi untuk anak, serta kartu kosakata bergambar.',
                    'Anak-anak diberi waktu rutin untuk memilih buku favorit mereka sebelum maupun sesudah aktivitas sentra.',
                ],
            ],
            [
                'slug' => 'senam-pagi-ceria-rutin-hari-jumat',
                'title' => 'Senam Pagi Ceria Bangun Kebugaran dan Semangat Anak',
                'category' => 'Kegiatan',
                'chipClass' => 'chip-sage',
                'publishedDate' => '2026-09-25',
                'authorName' => 'Tim Kesiswaan',
                'imageUrl' => 'assets/images/activities/senam-pagi.jpg',
                'imageAlt' => 'Siswa mengikuti senam pagi bersama guru di halaman sekolah',
                'placeholderLabel' => null,
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Gerak irama bersama di halaman terbuka melatih keseimbangan tubuh sekaligus mencairkan suasana di awal pagi.',
                'paragraphs' => [
                    'Kegiatan senam pagi bersama dilaksanakan secara rutin di halaman sekolah yang teduh. Anak-anak mengikuti gerakan peregangan dan senam ceria yang dipandu guru.',
                    'Selain melatih koordinasi otot besar dan kelincahan motorik kasar, senam bersama mempererat keakraban antara siswa Kelompok A dan Kelompok B.',
                    'Setelah senam, anak-anak beristirahat sejenak menikmati air minum dan buah bekal sebelum melanjutkan aktivitas belajar di kelas.',
                ],
            ],
            [
                'slug' => 'karya-kriya-kertas-melatih-motorik-halus',
                'title' => 'Pameran Karya Kriya Siswa: Mengasah Ketelitian Jari',
                'category' => 'Prestasi',
                'chipClass' => 'chip-sun',
                'publishedDate' => '2026-09-12',
                'authorName' => 'Tim Seni & Kreativitas',
                'imageUrl' => 'assets/images/activities/kriya.jpg',
                'imageAlt' => 'Siswa membuat kerajinan kertas lipat dan kolase warna bersama guru',
                'placeholderLabel' => null,
                'isFeatured' => false,
                'isPublished' => true,
                'excerpt' => 'Berbagai hasil lipatan origami, kolase biji-bijian, dan lukisan tangan siswa dipajang di dinding kelas untuk diapresiasi orang tua.',
                'paragraphs' => [
                    'Setiap karya anak memiliki cerita dan keunikannya masing-masing. Selama satu bulan terakhir, anak-anak bereksperimen dengan kertas lipat, gunting aman anak, dan lem untuk membentuk aneka karya bertema alam.',
                    'Memajang hasil karya di dinding kelas membuat anak merasa dihargai usahanya sekaligus membantu orang tua melihat perkembangan koordinasi motorik halus putra-putri mereka.',
                    'Guru selalu menekankan proses berkarya dengan gembira tanpa membandingkan hasil antar anak.',
                ],
            ],
        ];
    }
}
