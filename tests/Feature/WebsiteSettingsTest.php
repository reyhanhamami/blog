<?php

use App\Models\Page;
use App\Models\Permission;
use App\Models\Post;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Branding;
use App\Support\HeaderCta;
use App\Support\HomeSections;
use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use App\Support\SocialLinks;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

const WS_TEMPLATES = ['classic', 'corporate-modern'];

function saveWebsite(array $values)
{
    return test()->actingAs(User::factory()->create(['role' => 'superadmin']))->patch(route('admin.settings.update'), ['site_name' => 'Besofton Insights'] + $values);
}

function showTemplate(string $template): void
{
    PublicTemplate::activate($template, PublicTheme::defaults($template));
}

/** Everything between two markers of the rendered page. */
function pagePart(string $html, string $tag): string
{
    preg_match('~<'.$tag.' class="public-site-.*?</'.$tag.'>~s', $html, $match);

    return $match[0] ?? '';
}

test('social links persist, follow visibility and order, and render safely', function (string $template) {
    showTemplate($template);
    saveWebsite(['social' => [
        'tiktok' => ['url' => 'https://www.tiktok.com/@uji', 'visible' => '1', 'order' => '1'],
        'instagram' => ['url' => 'https://instagram.com/uji?a=1&b=2', 'visible' => '1', 'order' => '5'],
        'x' => ['url' => 'https://twitter.com/uji', 'visible' => '0', 'order' => '2'],
        'facebook' => ['url' => '', 'visible' => '1', 'order' => '3'],
    ]])->assertSessionHasNoErrors();
    expect(Setting::valueFor('tiktok_url'))->toBe('https://www.tiktok.com/@uji')->and(array_keys(SocialLinks::visible()))->toBe(['tiktok', 'instagram']);
    $footer = pagePart($this->get('/')->assertOk()->getContent(), 'footer');
    expect($footer)->toContain('href="https://www.tiktok.com/@uji" target="_blank" rel="noopener noreferrer"', 'https://instagram.com/uji?a=1&amp;b=2')->not->toContain('twitter.com', 'facebook.com');
    expect(strpos($footer, 'tiktok.com'))->toBeLessThan(strpos($footer, 'instagram.com'));
})->with(WS_TEMPLATES);

test('unsafe or mismatched social links are rejected', function (string $platform, string $url) {
    saveWebsite(['social' => [$platform => ['url' => $url, 'visible' => '1', 'order' => '1']]])->assertSessionHasErrors("social.$platform.url");
    expect(Setting::whereKey($platform.'_url')->exists())->toBeFalse();
})->with([
    ['instagram', 'javascript:alert(1)'], ['instagram', 'http://instagram.com/uji'], ['instagram', 'https://facebook.com/uji'], ['instagram', 'https://instagram.com.evil.test/uji'],
    ['instagram', 'https://user:pass@instagram.com/uji'], ['whatsapp', 'https://evil.test/wa.me'], ['telegram', 'tg://resolve?domain=uji'], ['x', '//x.com/uji'],
]);

test('unknown platforms are rejected and an older stored link does not block saving', function () {
    saveWebsite(['social' => ['myspace' => ['url' => 'https://myspace.com']]])->assertSessionHasErrors('social');
    Setting::putValue('github_url', 'http://git.example.test/uji');
    saveWebsite(['social' => ['github' => ['url' => 'http://git.example.test/uji', 'visible' => '1', 'order' => '1']]])->assertSessionHasNoErrors();
    saveWebsite(['social' => ['github' => ['url' => 'http://git.example.test/lain', 'visible' => '1', 'order' => '1']]])->assertSessionHasErrors('social.github.url');
});

test('header buttons are configured per template and leave login untouched', function () {
    saveWebsite(['header_cta' => ['corporate-modern' => [
        'primary' => ['visible' => '1', 'label' => 'Daftar <Kelas>', 'url' => '/kelas', 'icon' => 'book', 'new_tab' => '0', 'style' => 'solid'],
        'secondary' => ['visible' => '1', 'label' => 'WhatsApp', 'url' => 'https://wa.me/6281200001234', 'icon' => 'whatsapp', 'new_tab' => '1', 'style' => 'soft'],
    ]]])->assertSessionHasNoErrors();
    auth()->logout();
    $header = pagePart($this->get('/')->assertOk()->getContent(), 'header');
    expect($header)->not->toContain('has-header-cta', 'Daftar');

    showTemplate('corporate-modern');
    $header = pagePart($this->get('/')->assertOk()->getContent(), 'header');
    expect($header)->toContain('Daftar &lt;Kelas&gt;', 'href="/kelas" class="cm-button cm-header-cta is-solid"', 'href="https://wa.me/6281200001234" class="cm-button cm-header-cta is-soft"  target="_blank" rel="noopener noreferrer"', route('login'));
    // Desktop header and mobile menu.
    expect(substr_count($header, 'https://wa.me/6281200001234'))->toBe(2);
    expect(HeaderCta::values('classic')['primary']['visible'])->toBeFalse();
});

test('default header buttons match the earlier behaviour', function () {
    showTemplate('corporate-modern');
    expect(pagePart($this->get('/')->getContent(), 'header'))->not->toContain('cm-header-cta');
    Setting::putValue('contact_url', '/hubungi');
    expect(pagePart($this->get('/')->getContent(), 'header'))->toContain('href="/hubungi" class="cm-button cm-header-cta is-outline"', 'Hubungi Kami');
    showTemplate('classic');
    expect(pagePart($this->get('/')->getContent(), 'header'))->not->toContain('Hubungi Kami', 'has-header-cta');
    saveWebsite(['header_cta' => ['classic' => ['primary' => ['visible' => '1', 'label' => 'Konsultasi', 'url' => '', 'style' => 'outline']]]])->assertSessionHasNoErrors();
    expect(pagePart($this->get('/')->getContent(), 'header'))->toContain('has-header-cta', 'href="/hubungi" class="public-header-cta is-outline"', 'Konsultasi');
});

test('invalid header buttons are rejected', function (array $button, string $field) {
    saveWebsite(['header_cta' => ['classic' => ['primary' => $button + ['visible' => '1', 'label' => 'Uji', 'url' => '/kelas']]]])->assertSessionHasErrors("header_cta.classic.primary$field");
    expect(Setting::whereKey(HeaderCta::key('classic'))->exists())->toBeFalse();
})->with([
    [['url' => 'javascript:alert(1)'], '.url'], [['url' => '//evil.test'], '.url'], [['label' => ''], '.label'], [['label' => str_repeat('a', 31)], '.label'],
    [['icon' => '../x'], '.icon'], [['style' => 'evil'], '.style'], [['view' => 'x'], ''],
]);

test('unknown templates in header settings are rejected', function () {
    saveWebsite(['header_cta' => ['../x' => ['primary' => ['visible' => '1']]]])->assertSessionHasErrors('header_cta');
});

test('footer text, brand and visibility apply to both templates', function (string $template) {
    showTemplate($template);
    Setting::putValue('instagram_url', 'https://instagram.com/uji');
    Setting::putValue('contact_email', 'halo@example.test');
    Post::create(['title' => 'Artikel', 'slug' => 'artikel-uji', 'status' => 'published', 'published_at' => now()->subDay(), 'content' => '<p>Isi</p>']);
    $footer = pagePart($this->get('/')->getContent(), 'footer');
    expect($footer)->toContain('instagram.com/uji', 'halo@example.test', 'footer-newsletter-title');

    saveWebsite(['footer_description' => 'Deskripsi <uji>', 'footer_copyright' => '(c) {tahun} Uji', 'brand_name' => 'Merek Uji']
        + array_fill_keys(['footer_show_contact', 'footer_show_social', 'footer_show_newsletter', 'footer_show_navigation', 'footer_show_learning', 'footer_show_information'], '0'))->assertSessionHasNoErrors();
    $footer = pagePart($this->get('/')->assertOk()->getContent(), 'footer');
    expect($footer)->toContain('Deskripsi &lt;uji&gt;', '(c) '.date('Y').' Uji', 'Merek Uji')
        ->not->toContain('instagram.com/uji', 'halo@example.test', 'footer-newsletter-title', '<nav', 'BESOFTON', 'Besofton');
    // No link may point at the hidden newsletter.
    $this->get('/artikel-uji')->assertOk()->assertDontSee('#footer-newsletter-title', false);
})->with(WS_TEMPLATES);

test('a footer logo is separate from the site logo and can be removed', function (string $template) {
    showTemplate($template);
    $paths = [];
    try {
        saveWebsite(['footer_logo' => UploadedFile::fake()->image('footer.png', 200, 80)])->assertSessionHasNoErrors();
        $paths[] = $path = Setting::valueFor('footer_logo_path');
        expect($path)->toStartWith('uploads/branding/footer_logo-')->and(is_file(public_path($path)))->toBeTrue();
        $html = $this->get('/')->assertOk()->getContent();
        expect(pagePart($html, 'footer'))->toContain($path, 'public-brand-mark-custom')->and(pagePart($html, 'header'))->toContain('besofton-mark.webp')->not->toContain($path);

        saveWebsite(['footer_logo_remove' => '1'])->assertSessionHasNoErrors();
        expect(Branding::footerLogoUrl())->toBeNull()->and(is_file(public_path($path)))->toBeFalse();
        expect(pagePart($this->get('/')->getContent(), 'footer'))->toContain('besofton-mark.webp');
        saveWebsite(['footer_logo' => UploadedFile::fake()->create('footer.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('footer_logo');
    } finally {
        foreach ($paths as $path) {
            File::delete(public_path($path));
        }
    }
})->with(WS_TEMPLATES);

test('hero image mode defaults to cover and supports contain', function () {
    showTemplate('corporate-modern');
    Setting::putValue('home_hero_image', 'https://example.test/hero.jpg');
    $this->get('/')->assertOk()->assertDontSee('is-contain', false);
    $save = fn (string $fit) => $this->actingAs(User::factory()->create(['role' => 'superadmin']))->patch(route('admin.settings.templates.sections.update', 'corporate-modern'),
        ['layout' => ['hero' => ['visible' => '1']], 'content' => ['hero' => ['image_fit' => $fit, 'image_focus' => 'right']]]);
    $save('contain')->assertSessionHasNoErrors();
    $this->get('/')->assertOk()->assertSee('cm-hero-visual is-contain', false);
    $save('cover')->assertSessionHasNoErrors();
    $this->get('/')->assertOk()->assertDontSee('is-contain', false)->assertSee('object-position: right', false);
    $save('stretch')->assertSessionHasErrors('content.hero.image_fit');
    expect(HomeSections::content()['hero']['image_fit'])->toBe('cover');
});

test('website settings need the manage permission and older requests keep stored values', function () {
    $input = ['social' => ['instagram' => ['url' => 'https://instagram.com/uji']], 'footer_copyright' => 'Uji', 'header_cta' => ['classic' => ['primary' => ['visible' => '0']]]];
    $role = Role::create(['name' => 'viewer', 'display_name' => 'Viewer', 'is_system' => false]);
    $role->permissions()->sync(Permission::whereIn('name', ['cms.access', 'settings.view'])->pluck('id'));
    foreach (['viewer', 'editor', 'author', 'reader'] as $name) {
        $this->actingAs(User::factory()->create(['role' => $name]))->patch(route('admin.settings.update'), ['site_name' => 'x'] + $input)->assertForbidden();
    }
    expect(Setting::whereIn('key', ['instagram_url', 'footer_copyright'])->exists())->toBeFalse();
    $role->permissions()->sync(Permission::whereIn('name', ['cms.access', 'settings.view', 'settings.manage'])->pluck('id'));
    $this->actingAs(User::factory()->create(['role' => 'viewer']))->patch(route('admin.settings.update'), ['site_name' => 'x'] + $input)->assertSessionHasNoErrors();
    saveWebsite([])->assertSessionHasNoErrors();
    expect(Setting::valueFor('instagram_url'))->toBe('https://instagram.com/uji')->and(Setting::valueFor('footer_copyright'))->toBe('Uji');
});

test('settings page lists every new section', function () {
    Page::create(['title' => 'Kontak', 'slug' => 'contact', 'content' => '<p>Kontak</p>', 'is_published' => true]);
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->get(route('admin.settings.edit'))->assertOk()
        ->assertSeeInOrder(['id="contact"', 'id="header-cta"', 'id="social-media"', 'id="footer"', 'id="public-template"'], false);
});

test('engine check is read-only and skips other databases', function () {
    $this->artisan('database:check-engine', ['--strict' => true])->expectsOutputToContain('Tidak berlaku')->assertSuccessful();
})->skip(fn () => config('database.default') !== 'sqlite', 'SQLite only');
