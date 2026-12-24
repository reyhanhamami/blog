<?php

use App\Livewire\NewsletterForm;
use App\Mail\ConfirmNewsletterUnsubscribe;
use App\Models\Category;
use App\Models\Course;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Models\Video;
use App\Support\Branding;
use App\Support\HomeHeroSettings;
use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use App\Support\SeoSettings;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;

function saveSite(array $values)
{
    return test()->actingAs(User::factory()->create(['role' => 'superadmin']))->patch(route('admin.settings.update'), $values + ['site_name' => Branding::siteName()]);
}

/** Real installation data, as created by the production seeder, plus one of each public page. */
function installSite(): void
{
    test()->seed(DatabaseSeeder::class);
    $category = Category::create(['name' => 'Kategori Uji', 'slug' => 'kategori-uji', 'is_active' => true]);
    foreach (range(1, 5) as $number) {
        Post::create(['title' => "Artikel $number", 'slug' => "artikel-$number", 'status' => 'published', 'published_at' => now()->subDays($number), 'is_featured' => $number === 1, 'category_id' => $category->id, 'content' => '<p>Isi artikel.</p>']);
    }
    Video::create(['title' => 'Video', 'slug' => 'video-uji', 'youtube_id' => 'abcdefghijk', 'status' => 'published', 'published_at' => now()->subHour()]);
    Course::create(['title' => 'Kelas', 'slug' => 'kelas-uji', 'status' => 'published']);
    Page::whereIn('slug', ['about', 'privacy-policy', 'editorial-policy'])->update(['title' => 'Halaman', 'content' => '<p>Isi halaman milik klien.</p>']);
}

const PUBLIC_URLS = ['/', '/artikel-1', '/kategori', '/kategori/kategori-uji', '/cari', '/topik', '/video', '/video/video-uji', '/belajar', '/kelas', '/kelas/kelas-uji', '/about', '/privacy-policy', '/login', '/register', '/forgot-password', '/newsletter/unsubscribe', '/tidak-ada', '/feed.xml'];

test('changing only the site name rebrands every public page', function (string $template) {
    installSite();
    PublicTemplate::activate($template, PublicTheme::defaults($template));
    saveSite(['site_name' => 'KGN Institute'])->assertSessionHasNoErrors();
    auth()->logout();
    foreach (PUBLIC_URLS as $url) {
        $html = $this->get($url)->getContent();
        // The analytics cookie name and the built CSS class are internal identifiers.
        $visible = str_replace(['besofton_visitor', 'prose-besofton'], '', $html);
        expect(stripos($visible, 'besofton'))->toBeFalse($url.': '.substr($visible, max(0, (int) stripos($visible, 'besofton') - 80), 160));
        expect($html)->toContain('KGN Institute');
        if ($url !== '/feed.xml') {
            expect($html)->toContain('<meta property="og:site_name" content="KGN Institute">', '"@type":"Organization","name":"KGN Institute"', '"@type":"WebSite","name":"KGN Institute"', 'neutral-favicon.svg');
            preg_match('~<title>(.*?)</title>~s', $html, $title);
            expect(substr_count($title[1], 'KGN Institute'))->toBe(1, $url);
        }
    }
    expect($this->get('/artikel-1')->getContent())->toContain('<title>Artikel 1 | KGN Institute</title>', '"publisher":{"@type":"Organization","name":"KGN Institute"}', '<meta name="twitter:title" content="Artikel 1">', '"name":"Tim KGN Institute"');
})->with(['classic', 'corporate-modern']);

test('an untouched installation keeps its exact metadata and wording', function () {
    installSite();
    $expected = [
        '/' => 'Besofton Insights | Ide, Panduan, dan Strategi Digital', '/artikel-1' => 'Artikel 1 | Besofton Insights', '/kategori' => 'Kategori Artikel | Besofton Insights',
        '/cari' => 'Cari Insight | Besofton Insights', '/kelas' => 'Kelas | Besofton Insights', '/login' => 'Masuk | Besofton Insights', '/tidak-ada' => 'Halaman tidak ditemukan | Besofton Insights',
    ];
    foreach ($expected as $url => $title) {
        expect($this->get($url)->getContent())->toContain("<title>$title</title>");
    }
    expect($this->get('/')->getContent())->toContain('<strong>BESOFTON</strong><small>MITRA PERTUMBUHAN DIGITAL CERDAS</small>', 'besofton-mark.webp', 'Jangan lewatkan<br><em>insight berikutnya.</em>', '<span>Dibuat untuk berbagi insight yang berguna.</span>', 'favicon.svg');
    expect($this->get('/feed.xml')->getContent())->toContain('<title>Besofton Insights</title>', '<description>Artikel dan tutorial teknologi Besofton</description>');

    // Saving the settings page unchanged must not alter anything.
    $before = $this->get('/kategori')->getContent();
    saveSite(['tagline' => 'Ide, Panduan, Insights.', 'default_description' => SeoSettings::BUNDLED_DESCRIPTION, 'seo_site_name' => '', 'seo_home_title' => '', 'seo_title_separator' => '|', 'seo_title_suffix' => '1', 'default_og_image' => '', 'footer_bottom_text' => 'Dibuat untuk berbagi insight yang berguna.', 'footer_credit' => '', 'newsletter_heading' => ''])->assertSessionHasNoErrors();
    auth()->logout();
    $this->get('/'); // Consume the success message.
    $clean = fn (string $html) => preg_replace(['~(content|value|data-csrf)="[A-Za-z0-9]{40}"~', '~wire:[a-z]+="[^"]*"~', '~"csrf":"[^"]*"~', '~data-visit-[a-z]+="[^"]*"~'], '', $html);
    expect($clean($this->get('/kategori')->getContent()))->toBe($clean($before));
});

test('article metadata written by an editor is never changed', function () {
    installSite();
    Post::where('slug', 'artikel-1')->update(['seo_title' => 'Judul Manual', 'seo_description' => 'Deskripsi manual.', 'og_title' => 'OG Manual', 'og_description' => 'OG deskripsi manual.']);
    saveSite(['site_name' => 'KGN Institute', 'seo_title_separator' => '-'])->assertSessionHasNoErrors();
    expect($this->get('/artikel-1')->getContent())->toContain('<title>Judul Manual</title>', '<meta name="description" content="Deskripsi manual.">', '<meta property="og:title" content="OG Manual">', '<meta name="twitter:description" content="OG deskripsi manual.">', '<link rel="canonical" href="'.url('/artikel-1').'">');
});

test('title options apply everywhere without a duplicate site name', function () {
    installSite();
    saveSite(['site_name' => 'KGN Institute', 'seo_site_name' => 'KGN', 'seo_title_separator' => '–', 'seo_home_title' => 'KGN: Kelas dan Pelatihan', 'default_og_image' => 'https://example.test/share.jpg', 'default_description' => 'Pelatihan praktis.'])->assertSessionHasNoErrors();
    expect(SeoSettings::title('Judul'))->toBe('Judul – KGN')->and(SeoSettings::title('Judul | KGN'))->toBe('Judul | KGN')->and(SeoSettings::title('KGN'))->toBe('KGN')->and(SeoSettings::title('Belajar KGN'))->toBe('Belajar KGN – KGN');
    expect($this->get('/')->getContent())->toContain('<title>KGN: Kelas dan Pelatihan</title>', '<meta property="og:site_name" content="KGN">');
    expect($this->get('/kategori')->getContent())->toContain('<title>Kategori Artikel – KGN</title>', '<meta property="og:image" content="https://example.test/share.jpg">');
    expect($this->get('/feed.xml')->getContent())->toContain('<title>KGN</title>', '<description>Pelatihan praktis.</description>');
    saveSite(['seo_title_suffix' => '0'])->assertSessionHasNoErrors();
    expect($this->get('/kategori')->getContent())->toContain('<title>Kategori Artikel</title>');
});

test('SEO, newsletter and footer input is validated and escaped', function () {
    foreach (['seo_title_separator' => '<b>', 'default_og_image' => 'javascript:alert(1)', 'seo_site_name' => str_repeat('a', 101), 'newsletter_button' => str_repeat('a', 25), 'footer_credit' => str_repeat('a', 201)] as $key => $value) {
        saveSite([$key => $value])->assertSessionHasErrors($key);
    }
    saveSite(['site_name' => '<script>alert(1)</script>', 'newsletter_heading' => '<i>x</i>', 'footer_credit' => '<u>k</u>'])->assertSessionHasNoErrors();
    auth()->logout();
    expect($this->get('/')->getContent())->not->toContain('<script>alert(1)', '<i>x</i>', '<u>k</u>');
    foreach (['editor', 'author', 'reader'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))->patch(route('admin.settings.update'), ['site_name' => 'Diubah'])->assertForbidden();
    }
});

test('newsletter wording is editable and hiding it removes every link to it', function (string $template) {
    installSite();
    PublicTemplate::activate($template, PublicTheme::defaults($template));
    saveSite(['site_name' => 'KGN Institute', 'newsletter_heading' => 'Kabar KGN', 'newsletter_description' => 'Info pelatihan.', 'newsletter_placeholder' => 'Email Anda', 'newsletter_button' => 'Daftar', 'newsletter_success' => 'Selamat bergabung!',
        'newsletter_article_heading' => 'Ikuti kabar kami', 'newsletter_article_text' => 'Setiap pekan.', 'newsletter_article_button' => 'Gabung'])->assertSessionHasNoErrors();
    $this->get('/artikel-1')->assertOk()->assertSee('Kabar KGN')->assertSee('Info pelatihan.')->assertSee('placeholder="Email Anda"', false)->assertSee('Daftar')->assertSee('Ikuti kabar kami')->assertSee('Setiap pekan.')->assertSee('Gabung →')->assertDontSee('Jangan lewatkan');
    Livewire::test(NewsletterForm::class)->set('email', 'a@example.test')->call('subscribe')->assertSet('notice', 'Selamat bergabung!');
    Livewire::test(NewsletterForm::class)->set('email', 'a@example.test')->call('subscribe')->assertSet('notice', 'Email Anda sudah terdaftar untuk KGN Institute.');
    saveSite(['footer_show_newsletter' => '0'])->assertSessionHasNoErrors();
    foreach (['/', '/artikel-1'] as $url) {
        $this->get($url)->assertOk()->assertDontSee('footer-newsletter-title', false)->assertDontSee('Kabar KGN')->assertDontSee('Ikuti kabar kami');
    }
})->with(['classic', 'corporate-modern']);

test('footer bottom and credit text can be edited, hidden, and never leave empty markup', function (string $template) {
    PublicTemplate::activate($template, PublicTheme::defaults($template));
    saveSite(['footer_bottom_text' => 'Teks bawah uji', 'footer_credit' => 'Dibuat oleh Uji'])->assertSessionHasNoErrors();
    $this->get('/')->assertSee('Teks bawah uji')->assertSee('Dibuat oleh Uji');
    saveSite(['footer_bottom_text' => '', 'footer_show_credit' => '0', 'footer_show_description' => '0'])->assertSessionHasNoErrors();
    preg_match('~<footer class="public-site-.*?</footer>~s', $this->get('/')->getContent(), $footer);
    expect($footer[0])->not->toContain('Teks bawah uji', 'Dibuat untuk berbagi', 'Dibuat oleh Uji', 'untuk terus tumbuh')->not->toMatch('~<(span|p)>\s*</\1>~');
})->with(['classic', 'corporate-modern']);

test('email, hero defaults and CMS chrome use the brand', function () {
    installSite();
    saveSite(['site_name' => 'KGN Institute'])->assertSessionHasNoErrors();
    $mail = new ConfirmNewsletterUnsubscribe('https://example.test/keluar');
    $mail->assertHasSubject('Konfirmasi berhenti berlangganan KGN Institute');
    $mail->assertSeeInText('berhenti berlangganan KGN Institute:');
    expect(HomeHeroSettings::content()['eyebrow'])->toBe('KGN Institute')->and(HomeHeroSettings::content()['black_label_lines'])->toBe(['KGN Institute']);
    $this->get(route('admin.settings.edit'))->assertOk()->assertSee('KGN Institute CMS')->assertSee('Belum ada logo')
        ->assertSeeInOrder(['id="branding"', 'id="homepage"', 'id="seo"', 'id="contact"', 'id="header-cta"', 'id="social-media"', 'id="footer"', 'id="newsletter"', 'id="public-template"', 'id="public-theme"'], false);
    $post = Post::firstWhere('slug', 'artikel-1');
    $this->get(route('admin.posts.edit', $post))->assertOk()->assertSee('data-title-suffix=" | KGN Institute"', false)->assertSee('data-site-name="KGN Institute"', false);
    // Text the admin wrote is kept even if it mentions the old brand.
    Setting::putValue('home_hero_eyebrow', 'Bersama Besofton');
    expect(HomeHeroSettings::content()['eyebrow'])->toBe('Bersama Besofton');
});
