<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Support\HomeSections;
use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;

// The shared fixture guards the isolated SQLite filename before any writes.
require __DIR__.'/seed-public-theme.php';
Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

$base = rtrim(config('app.url'), '/');
$images = array_map(fn ($name) => $base.'/images/'.$name, ['carousel/carousel-01.png', 'carousel/carousel-02.png', 'carousel/carousel-03.png', 'carousel/carousel-04.png', 'cards/card-01.jpg', 'cards/card-02.jpg', 'cards/card-03.jpg']);
foreach (['Menyusun kalender konten yang realistis', 'Mengukur dampak artikel tanpa alat mahal', 'Cara tim kecil memulai otomasi', 'Membaca data pengunjung dengan sederhana', 'Merapikan struktur website perusahaan'] as $number => $title) {
    Post::updateOrCreate(['slug' => 'template-qa-'.$number], ['title' => $title, 'excerpt' => 'Ringkasan contoh untuk memeriksa susunan kartu artikel pada berbagai ukuran layar.', 'content' => '<h2>Pembuka</h2><p>Isi artikel QA.</p>', 'category_id' => Category::orderBy('id')->skip($number % 3)->value('id'), 'status' => 'published', 'published_at' => now()->subDay()]);
}
foreach (Post::orderBy('id')->get() as $index => $post) {
    $post->forceFill(['featured_image' => $images[$index % count($images)], 'status' => 'published', 'published_at' => now()->subDays($index + 1), 'is_featured' => $index < 3, 'noindex' => false])->saveQuietly();
}
Post::where('slug', 'theme-qa-article')->update(['title' => 'Panduan memulai strategi konten digital', 'excerpt' => 'Langkah awal menyusun konten yang konsisten dan mudah diukur.']);
Category::where('slug', 'theme-qa')->update(['name' => 'Strategi Digital']);
Page::firstOrCreate(['slug' => 'contact'], ['title' => 'Kontak QA', 'content' => '<p>Halaman kontak QA.</p>', 'is_published' => true]);

foreach ([
    PublicTemplate::ACTIVE_KEY => 'classic', PublicTemplate::PREVIOUS_KEY => '', PublicTheme::templateKey('corporate-modern') => '',
    HomeSections::layoutKey('corporate-modern') => '', HomeSections::layoutKey('classic') => '', 'default_og_image' => '',
    'tagline' => 'Artikel, tutorial, dan strategi digital untuk membantu bisnis Anda tumbuh.',
    'home_hero_eyebrow' => 'Besofton Insights', 'home_hero_heading_line_1' => 'Wawasan digital', 'home_hero_heading_line_2' => 'untuk bisnis yang', 'home_hero_heading_highlight' => 'terus bertumbuh',
    'home_hero_description' => 'Artikel, panduan, dan kelas praktis dari tim Besofton untuk membantu Anda mengambil langkah berikutnya.',
    'home_hero_image' => $images[0], 'home_hero_image_alt' => 'Pemandangan contoh untuk QA', 'instagram_url' => 'https://instagram.com/example', 'linkedin_url' => 'https://linkedin.com/company/example',
    'contact_url' => '/contact',
] as $key => $value) {
    Setting::putValue($key, $value);
}
// QA content only: production starts with these sections empty and hidden.
Setting::putValue(HomeSections::CONTENT_KEY, json_encode([
    'benefits' => ['items' => [['icon' => 'book', 'text' => 'Materi praktis'], ['icon' => 'users', 'text' => 'Untuk semua tim'], ['icon' => 'chart', 'text' => 'Fokus pada hasil']]],
    'events' => ['items' => [
        ['date' => now()->addDays(9)->toDateString(), 'title' => 'Contoh acara: Kelas dasar AI untuk tim', 'category' => 'Kelas', 'time' => '09.00–12.00 WIB', 'location' => 'Daring', 'description' => 'Data QA untuk memeriksa susunan agenda.', 'cta_label' => 'Lihat detail', 'cta_url' => '/kelas'],
        ['date' => now()->addDays(23)->toDateString(), 'title' => 'Contoh acara: Diskusi strategi konten', 'category' => 'Diskusi', 'time' => '14.00 WIB', 'location' => 'Jakarta', 'description' => 'Data QA kedua.', 'cta_label' => '', 'cta_url' => '/topik'],
    ]],
    'about' => ['eyebrow' => 'Tentang kami', 'heading' => 'Mitra belajar untuk pertumbuhan digital', 'description' => 'Kami menulis dan mengajarkan hal yang kami praktikkan sendiri, dengan bahasa yang mudah diikuti.', 'image' => $images[1], 'image_alt' => 'Gambar contoh untuk QA', 'cta_label' => 'Tentang Besofton', 'cta_url' => '/about'],
    'statistics' => ['items' => [['value' => '12', 'label' => 'Contoh angka QA'], ['value' => '34', 'label' => 'Contoh angka kedua']]],
    'cta' => ['icon' => 'chat', 'heading' => 'Siap memulai langkah berikutnya?', 'description' => 'Ceritakan kebutuhan Anda dan kami bantu mencari arah yang tepat.', 'cta_label' => 'Hubungi Kami', 'cta_url' => '/contact'],
]));
echo "Public template fixture ready.\n";
