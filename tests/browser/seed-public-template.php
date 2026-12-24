<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Support\HomeSections;
use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use App\Support\SocialLinks;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// The shared fixture guards the isolated SQLite filename before any writes.
require __DIR__.'/seed-public-theme.php';
Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

$base = rtrim(config('app.url'), '/');
$images = array_map(fn ($name) => $base.'/images/'.$name, ['grid-image/image-03.png', 'grid-image/image-02.png', 'cards/card-03.jpg', 'grid-image/image-05.png', 'cards/card-02.jpg', 'grid-image/image-04.png', 'grid-image/image-06.png', 'carousel/carousel-02.png']);
foreach (['Menyusun kalender konten yang realistis', 'Mengukur dampak artikel tanpa alat mahal', 'Cara tim kecil memulai otomasi', 'Membaca data pengunjung dengan sederhana', 'Merapikan struktur website perusahaan'] as $number => $title) {
    Post::updateOrCreate(['slug' => 'template-qa-'.$number], ['title' => $title, 'excerpt' => 'Ringkasan contoh untuk memeriksa susunan kartu artikel pada berbagai ukuran layar.', 'content' => '<h2>Pembuka</h2><p>Isi artikel QA.</p>', 'category_id' => Category::orderBy('id')->skip($number % 3)->value('id'), 'status' => 'published', 'published_at' => now()->subDay()]);
}
foreach (Post::orderBy('id')->get() as $index => $post) {
    $post->forceFill(['featured_image' => $images[$index % count($images)], 'status' => 'published', 'published_at' => now()->subDays($index + 1), 'is_featured' => $index < 3, 'noindex' => false])->saveQuietly();
}
Post::where('slug', 'theme-qa-article')->update(['title' => 'Panduan memulai strategi konten digital', 'excerpt' => 'Langkah awal menyusun konten yang konsisten dan mudah diukur.']);
Category::where('slug', 'theme-qa')->update(['name' => 'Strategi Digital']);
Page::firstOrCreate(['slug' => 'contact'], ['title' => 'Kontak QA', 'content' => '<p>Halaman kontak QA.</p>', 'is_published' => true]);

// Clear values saved by an earlier run so every run starts from the defaults.
Setting::where('key', 'like', 'template_header_cta_%')->orWhere('key', 'like', 'footer_%')->orWhere('key', 'like', 'brand_%')->orWhere('key', 'like', 'seo_%')->orWhere('key', 'like', 'newsletter_%')
    ->orWhereIn('key', [SocialLinks::LAYOUT_KEY, ...array_map(fn ($platform) => $platform.'_url', array_keys(SocialLinks::PLATFORMS))])->delete();
// Demo rows must not mention a brand, so remaining mentions come from the application itself.
foreach (['posts' => ['title', 'excerpt', 'content', 'content_plain'], 'authors' => ['name', 'short_bio', 'full_bio'], 'pages' => ['title', 'content'], 'videos' => ['title', 'description'], 'courses' => ['title', 'description'], 'categories' => ['name', 'description'], 'topics' => ['name', 'description']] as $table => $columns) {
    foreach ($columns as $column) {
        DB::table($table)->where($column, 'like', '%Besofton%')->update([$column => DB::raw("REPLACE($column, 'Besofton', 'QA')")]);
    }
}

foreach ([
    PublicTemplate::ACTIVE_KEY => 'classic', PublicTemplate::PREVIOUS_KEY => '', PublicTheme::templateKey('corporate-modern') => '',
    HomeSections::layoutKey('corporate-modern') => '', HomeSections::layoutKey('classic') => '', 'default_og_image' => '',
    'tagline' => 'Artikel, tutorial, dan strategi digital untuk membantu bisnis Anda tumbuh.',
    'home_hero_eyebrow' => 'Wawasan Digital', 'home_hero_heading_line_1' => 'Wawasan digital', 'home_hero_heading_line_2' => 'untuk bisnis yang', 'home_hero_heading_highlight' => 'terus bertumbuh',
    'home_hero_description' => 'Artikel, panduan, dan kelas praktis dari tim kami untuk membantu Anda mengambil langkah berikutnya.',
    'home_hero_image' => $images[0], 'home_hero_image_alt' => 'Pemandangan contoh untuk QA', 'instagram_url' => 'https://instagram.com/example', 'linkedin_url' => 'https://linkedin.com/company/example',
    'site_name' => 'Besofton Insights', 'default_description' => 'Artikel, tutorial, dan strategi digital dari Besofton.',
    'contact_url' => '/contact',
    // Reserved example values; no real organisation is represented.
    'contact_company' => 'Contoh Organisasi QA', 'contact_address' => "Jalan Contoh No. 1\nKota Contoh 00000", 'contact_phone' => '021 0000 0000', 'contact_whatsapp' => '0800 0000 0000',
    'contact_email' => 'halo@example.test', 'contact_hours' => 'Senin–Jumat, 09.00–17.00', 'contact_maps_url' => 'https://maps.google.com/?q=0,0',
] as $key => $value) {
    Setting::putValue($key, $value);
}
// QA content only: production starts with these sections empty and hidden.
Setting::putValue(HomeSections::CONTENT_KEY, json_encode([
    'benefits' => ['items' => [['icon' => 'book', 'text' => 'Materi praktis', 'description' => 'Panduan singkat yang bisa langsung dicoba'], ['icon' => 'users', 'text' => 'Untuk semua tim', 'description' => 'Bahasa sederhana tanpa istilah rumit'], ['icon' => 'chart', 'text' => 'Fokus pada hasil', 'description' => 'Setiap langkah punya ukuran yang jelas']]],
    'events' => ['items' => [
        ['date' => now()->addDays(9)->toDateString(), 'title' => 'Contoh acara: Kelas dasar AI untuk tim', 'category' => 'Kelas', 'time' => '09.00–12.00 WIB', 'location' => 'Daring', 'description' => 'Data QA untuk memeriksa susunan agenda.', 'cta_label' => 'Lihat detail', 'cta_url' => '/kelas'],
        ['date' => now()->addDays(23)->toDateString(), 'title' => 'Contoh acara: Diskusi strategi konten', 'category' => 'Diskusi', 'time' => '14.00 WIB', 'location' => 'Jakarta', 'description' => 'Data QA kedua.', 'cta_label' => '', 'cta_url' => '/topik'],
    ]],
    'about' => ['eyebrow' => 'Tentang kami', 'heading' => 'Mitra belajar untuk pertumbuhan digital', 'description' => 'Kami menulis dan mengajarkan hal yang kami praktikkan sendiri, dengan bahasa yang mudah diikuti.', 'image' => $images[1], 'image_alt' => 'Gambar contoh untuk QA', 'cta_label' => 'Tentang kami', 'cta_url' => '/about'],
    'statistics' => ['items' => [['icon' => 'users', 'value' => '12', 'label' => 'Contoh angka QA', 'description' => 'Keterangan contoh untuk statistik'], ['icon' => 'store', 'value' => '34', 'label' => 'Contoh angka kedua', 'description' => 'Keterangan contoh lainnya']]],
    'cta' => ['icon' => 'chat', 'heading' => 'Siap memulai langkah berikutnya?', 'description' => 'Ceritakan kebutuhan Anda dan kami bantu mencari arah yang tepat.', 'cta_label' => 'Hubungi Kami', 'cta_url' => '/contact'],
]));
echo "Public template fixture ready.\n";
