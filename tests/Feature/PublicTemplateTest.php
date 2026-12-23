<?php

use App\Http\Middleware\ApplyTemplatePreview;
use App\Livewire\PublicThemeEditor;
use App\Models\Category;
use App\Models\Course;
use App\Models\LearningPath;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Post;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Video;
use App\Support\HomeSections;
use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

const CORPORATE = 'corporate-modern';

function superadmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

function activateCorporate(): void
{
    PublicTemplate::activate(CORPORATE, PublicTheme::defaults(CORPORATE));
}

function sectionsInput(array $layout = [], array $content = []): array
{
    return ['layout' => array_replace(['hero' => ['visible' => '1']], $layout), 'content' => $content];
}

test('Classic is the default without any stored template setting', function () {
    $category = Category::create(['name' => 'Kategori', 'slug' => 'kategori-uji', 'is_active' => true]);
    Post::create(['title' => 'Artikel', 'slug' => 'artikel-uji', 'status' => 'published', 'published_at' => now()->subDay(), 'category_id' => $category->id, 'content' => '<p>Isi</p>']);
    expect(PublicTemplate::active())->toBe('classic');
    $this->get('/')->assertOk()->assertSee('<body class="public-body public-app" style=', false)
        ->assertSee('class="home-hero"', false)->assertSee('Kategori Populer', false)->assertDontSee('cm-hero', false);
    expect(Setting::where('key', PublicTemplate::ACTIVE_KEY)->exists())->toBeFalse();
});

test('every registered template has its files, a valid palette, and known sections', function () {
    foreach (PublicTemplate::all() as $key => $template) {
        expect(view()->exists($template['views'].'.pages.home'))->toBeTrue()
            ->and(is_file(public_path($template['thumbnail'])))->toBeTrue()
            ->and(array_diff_key($template['palette'], PublicTheme::defaults()))->toBe([])
            ->and(array_diff_key($template['sections'], HomeSections::LABELS))->toBe([]);
        foreach ($template['assets'] as $asset) {
            expect(is_file(base_path($asset)))->toBeTrue();
        }
        foreach (PublicTheme::contrastChecks(PublicTheme::defaults($key)) as $check) {
            expect($check['critical'])->toBeFalse();
            if ($key !== 'classic') {
                expect(round($check['ratio'], 2))->toBeGreaterThanOrEqual($check['target'], $key.': '.$check['label']);
            }
        }
    }
});

test('Superadmin sees both templates while a settings manager only edits colors', function () {
    $this->actingAs(superadmin())->get(route('admin.settings.edit'))->assertOk()
        ->assertSeeInOrder(['Template Website', 'Besofton Classic', 'Corporate Modern', 'Tampilan Website']);

    $role = Role::create(['name' => 'manager', 'display_name' => 'Manager', 'is_system' => false]);
    $role->permissions()->sync(Permission::whereIn('name', ['cms.access', 'settings.view', 'settings.manage'])->pluck('id'));
    $this->actingAs(User::factory()->create(['role' => 'manager']));
    $this->get(route('admin.settings.edit'))->assertOk()->assertSee('data-theme-form', false)->assertDontSee('data-template-card', false);
    foreach ([['selectTemplate', CORPORATE], ['useColors', 'default'], ['activate'], ['rollback'], ['preview', CORPORATE]] as $call) {
        Livewire::test(PublicThemeEditor::class)->call(...$call)->assertForbidden();
    }
    $this->get(route('admin.settings.templates.sections', CORPORATE))->assertForbidden();
    $this->patch(route('admin.settings.templates.sections.update', CORPORATE), sectionsInput())->assertForbidden();
    $this->get(route('admin.settings.templates.preview'))->assertForbidden();
    expect(PublicTemplate::active())->toBe('classic');
});

test('editors, authors and readers cannot reach template routes', function ($role) {
    $this->actingAs(User::factory()->create(['role' => $role]));
    $this->get(route('admin.settings.templates.sections', 'classic'))->assertForbidden();
    $this->post(route('admin.settings.templates.preview.stop'))->assertForbidden();
})->with(['admin', 'editor', 'author', 'reader']);

test('selecting is separate from activating, and rollback restores the earlier template', function () {
    $this->actingAs(superadmin());
    Setting::putValue(PublicTheme::key('primary'), '#123456');
    $editor = Livewire::test(PublicThemeEditor::class)->call('selectTemplate', CORPORATE)->assertSet('colors.primary', '#00795b');
    expect(PublicTemplate::active())->toBe('classic');

    $editor->set('colors.primary', '#0055AA')->call('activate')->assertHasNoErrors()->assertDispatched('public-template-activated');
    expect(PublicTemplate::active())->toBe(CORPORATE)->and(PublicTemplate::previous())->toBe('classic');
    $this->get('/')->assertOk()->assertSee('public-body public-app template-corporate-modern', false)->assertSee('--public-primary: #0055aa;', false);

    $editor->call('rollback')->assertSet('template', 'classic')->assertSet('colors.primary', '#123456');
    expect(PublicTemplate::active())->toBe('classic');
    $this->get('/')->assertOk()->assertSee('--public-primary: #123456;', false)->assertDontSee('template-corporate-modern', false);
    expect(PublicTheme::resolve(CORPORATE)['primary'])->toBe('#0055aa');
});

test('each template keeps its own colors and can load last, default or copied colors', function () {
    $this->actingAs(superadmin());
    PublicTheme::save(array_replace(PublicTheme::defaults(), ['primary' => '#111111']));
    PublicTheme::save(array_replace(PublicTheme::defaults(CORPORATE), ['primary' => '#222222']), CORPORATE);
    $editor = Livewire::test(PublicThemeEditor::class)->call('selectTemplate', CORPORATE)->assertSet('colors.primary', '#222222');
    $editor->call('useColors', 'default')->assertSet('colors.primary', '#00795b');
    $editor->call('useColors', 'active')->assertSet('colors.primary', '#111111');
    $editor->call('useColors', 'last')->assertSet('colors.primary', '#222222');
    // Loading a source stores nothing; saving resets only the selected template.
    expect(PublicTheme::resolve(CORPORATE)['primary'])->toBe('#222222');
    $editor->call('useColors', 'default')->call('save')->assertHasNoErrors();
    expect(PublicTheme::resolve(CORPORATE))->toBe(PublicTheme::defaults(CORPORATE))
        ->and(PublicTheme::resolve()['primary'])->toBe('#111111')
        ->and(PublicTemplate::active())->toBe('classic');
});

test('unknown templates and unsafe colors are rejected', function () {
    $this->actingAs(superadmin());
    foreach (['missing', '../classic', 'admin.settings', ''] as $key) {
        Livewire::test(PublicThemeEditor::class)->call('selectTemplate', $key)->assertStatus(422);
        Livewire::test(PublicThemeEditor::class)->call('preview', $key)->assertStatus(422);
        expect(fn () => PublicTemplate::activate($key, PublicTheme::defaults()))->toThrow(InvalidArgumentException::class);
    }
    Livewire::test(PublicThemeEditor::class)->call('selectTemplate', CORPORATE)->set('colors.primary', 'red;}')->call('activate')->assertHasErrors('colors.primary');
    $this->get('/admin/settings/templates/missing/sections')->assertNotFound();
    expect(PublicTemplate::active())->toBe('classic');
});

test('the edited template cannot be changed from the browser', function () {
    $this->actingAs(superadmin());
    Livewire::test(PublicThemeEditor::class)->set('template', CORPORATE);
})->throws(Exception::class);

test('a missing or disabled template falls back to Classic with one warning', function () {
    Setting::putValue(PublicTemplate::ACTIVE_KEY, 'removed-template');
    Log::spy();
    $this->get('/')->assertOk()->assertSee('class="home-hero"', false);
    $this->get('/')->assertOk();
    Log::shouldHaveReceived('warning')->once();

    Setting::putValue(PublicTemplate::ACTIVE_KEY, CORPORATE);
    config(['public_templates.templates.corporate-modern.enabled' => false]);
    $this->get('/')->assertOk()->assertDontSee('cm-hero', false);
});

test('a stale config cache without the registry, or an arbitrary view path, still serves Classic', function () {
    config(['public_templates' => null]);
    $this->get('/')->assertOk()->assertSee('class="home-hero"', false);
    config(['public_templates.templates' => ['evil' => ['enabled' => true, 'views' => 'admin.settings']]]);
    expect(PublicTemplate::all())->toHaveKeys(['classic'])->not->toHaveKey('evil');
});

test('a template without its own view uses the Classic view', function () {
    config(['public_templates.templates.third' => ['name' => 'Third', 'enabled' => true, 'views' => 'public.templates.third']]);
    Setting::putValue(PublicTemplate::ACTIVE_KEY, 'third');
    $this->get('/')->assertOk()->assertSee('template-third', false)->assertSee('class="home-hero"', false);
    $this->get('/login')->assertOk();
});

test('preview is private to the Superadmin session, uncounted and not indexed', function () {
    config(['app.env' => 'production']);
    $this->actingAs(superadmin());
    Livewire::test(PublicThemeEditor::class)->call('selectTemplate', CORPORATE)->set('colors.primary', '#0055aa')
        ->call('preview', CORPORATE)->assertReturned(route('admin.settings.templates.preview'));
    $session = session(PublicTemplate::PREVIEW_SESSION);
    expect($session['template'])->toBe(CORPORATE);

    $preview = [PublicTemplate::PREVIEW_SESSION => $session];
    $this->withSession($preview)->get(route('admin.settings.templates.preview'))->assertOk()->assertSee('Preview Corporate Modern');
    $response = $this->withSession($preview)->withHeader('User-Agent', 'Mozilla/5.0 Test')->get('/')->assertOk()
        ->assertSee('Preview Mode')->assertSee('--public-primary: #0055aa;', false)
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false)->assertDontSee('data-visit-receipt', false);
    expect($response->headers->get('X-Robots-Tag'))->toContain('noindex')->and($response->headers->get('Cache-Control'))->toContain('no-store');
    expect(PublicTemplate::active())->toBe('classic');

    $this->post(route('admin.settings.templates.preview.stop'))->assertRedirect();
    $this->get('/')->assertOk()->assertDontSee('Preview Mode')->assertDontSee('cm-hero', false);
});

test('a preview session is ignored for other users, after expiry, and through query strings', function () {
    $preview = ['template' => CORPORATE, 'colors' => PublicTheme::defaults(CORPORATE), 'expires' => now()->addHour()->timestamp];
    $this->withSession([PublicTemplate::PREVIEW_SESSION => $preview])->get('/')->assertOk()->assertDontSee('cm-hero', false)->assertSessionMissing(PublicTemplate::PREVIEW_SESSION);
    $this->actingAs(User::factory()->create(['role' => 'reader']))->withSession([PublicTemplate::PREVIEW_SESSION => $preview])->get('/')->assertDontSee('cm-hero', false);
    $this->actingAs(superadmin())->withSession([PublicTemplate::PREVIEW_SESSION => ['expires' => now()->subMinute()->timestamp] + $preview])->get('/')->assertDontSee('cm-hero', false);
    $this->get('/?template=corporate-modern&public_template_preview=corporate-modern')->assertOk()->assertDontSee('cm-hero', false);
});

test('both templates serve every public page with the same SEO metadata', function () {
    $category = Category::create(['name' => 'Kategori', 'slug' => 'kategori-uji', 'is_active' => true]);
    foreach (range(1, 5) as $number) {
        Post::create(['title' => "Artikel $number", 'slug' => "artikel-$number", 'excerpt' => 'Ringkasan', 'status' => 'published', 'published_at' => now()->subDays($number), 'is_featured' => $number < 3, 'category_id' => $category->id, 'content' => '<h2>Bagian</h2><p>Isi</p>']);
    }
    Video::create(['title' => 'Video', 'slug' => 'video-uji', 'youtube_id' => 'abcdefghijk', 'status' => 'published', 'published_at' => now()->subHour()]);
    LearningPath::create(['title' => 'Jalur', 'slug' => 'jalur-uji', 'status' => 'published']);
    Course::create(['title' => 'Kelas', 'slug' => 'kelas-uji', 'status' => 'published']);
    Page::create(['title' => 'Tentang', 'slug' => 'about', 'content' => '<p>Tentang</p>', 'is_published' => true]);
    $urls = ['/', '/artikel-1', '/kategori', '/kategori/kategori-uji', '/cari?q=Artikel', '/topik', '/video', '/video/video-uji', '/belajar', '/belajar/jalur-uji', '/kelas', '/kelas/kelas-uji', '/about', '/login', '/register', '/tidak-ada', '/tidak/ada'];
    // The URL slug and every head tag must not depend on the template.
    $seo = function (string $url) {
        $response = $this->withHeader('User-Agent', 'Mozilla/5.0 Test')->get($url);
        $html = $response->getContent();
        preg_match_all('~<title>.*?</title>|<link rel="canonical"[^>]*>|<meta (?:name="(?:description|robots|twitter:[a-z]+)"|property="og:[a-z_]+")[^>]*>|<script type="application/ld\+json">.*?</script>~s', $html, $tags);

        return ['status' => $response->status(), 'tags' => $tags[0], 'h1' => substr_count($html, '<h1'), 'receipts' => substr_count($html, 'data-visit-receipt='), 'corporate' => str_contains($html, 'cm-footer')];
    };
    $classic = array_map($seo, array_combine($urls, $urls));
    activateCorporate();
    foreach ($urls as $url) {
        $corporate = $seo($url);
        expect($corporate['corporate'])->toBeTrue($url)->and($classic[$url]['corporate'])->toBeFalse($url);
        expect(array_diff_key($corporate, ['corporate' => 1]))->toBe(array_diff_key($classic[$url], ['corporate' => 1]), $url);
        expect($corporate['h1'])->toBe(1, $url);
    }
    expect($classic['/artikel-1']['receipts'])->toBe(1);
});

test('Corporate Modern starts without invented content and never fabricates organisation data', function () {
    activateCorporate();
    $this->get('/')->assertOk()->assertSee('cm-hero', false)
        ->assertDontSee('cm-events-title', false)->assertDontSee('cm-about-title', false)->assertDontSee('cm-statistics', false)->assertDontSee('cm-cta-title', false)
        ->assertDontSee('APPSI')->assertSee('footer-newsletter-title', false);
});

test('section settings are per template while shared content survives switching', function () {
    $this->actingAs(superadmin());
    activateCorporate();
    $upcoming = now('Asia/Jakarta')->addDays(3)->toDateString();
    $this->patch(route('admin.settings.templates.sections.update', CORPORATE), sectionsInput(
        ['about' => ['visible' => '1', 'order' => '5', 'background' => 'soft'], 'events' => ['visible' => '1', 'order' => '90', 'heading' => 'Agenda Kami'], 'newsletter' => ['visible' => '0']],
        [
            'about' => ['heading' => 'Tentang <b>kami</b>', 'cta_label' => 'Profil', 'cta_url' => '/about'],
            'statistics' => ['items' => [['value' => '12', 'label' => 'Kota'], ['value' => null, 'label' => null]]],
            'events' => ['items' => [
                ['date' => $upcoming, 'title' => 'Acara mendatang'],
                ['date' => now()->subDays(3)->toDateString(), 'title' => 'Acara lampau'],
                ['date' => null, 'title' => null],
            ]],
        ],
    ))->assertSessionHasNoErrors()->assertRedirect();
    $this->get('/')->assertOk()->assertSeeInOrder(['cm-about-title', 'Agenda Kami'], false)
        ->assertSee('Tentang &lt;b&gt;kami&lt;/b&gt;', false)->assertSee('Acara mendatang')->assertDontSee('Acara lampau')
        ->assertSee('Kota')->assertDontSee('footer-newsletter-title', false);
    // Articles link to the newsletter, so it stays on other pages.
    $this->get('/kategori')->assertSee('footer-newsletter-title', false);

    $this->patch(route('admin.settings.templates.sections.update', 'classic'), sectionsInput(['categories' => ['visible' => '0'], 'latest' => ['visible' => '1', 'heading' => 'Tulisan Baru']]))->assertSessionHasNoErrors();
    PublicTemplate::activate('classic', PublicTheme::resolve());
    $this->get('/')->assertOk()->assertSee('Tulisan Baru')->assertDontSee('Tentang &lt;b&gt;', false);
    expect(HomeSections::content()['about']['heading'])->toBe('Tentang <b>kami</b>')
        ->and(HomeSections::layout(CORPORATE)['events']['heading'])->toBe('Agenda Kami')
        ->and(HomeSections::layout(CORPORATE)['latest']['heading'])->toBe('Berita Terkini');
});

test('section input is validated', function (array $layout, array $content, string $error) {
    $this->actingAs(superadmin())->patch(route('admin.settings.templates.sections.update', CORPORATE), sectionsInput($layout, $content))->assertSessionHasErrors($error);
    expect(Setting::where('key', HomeSections::CONTENT_KEY)->exists())->toBeFalse();
})->with([
    'unknown section' => [['unknown' => ['visible' => '1']], [], 'layout'],
    'unknown field' => [['latest' => ['view' => 'admin.settings']], [], 'layout.latest'],
    'order' => [['latest' => ['order' => '-1']], [], 'layout.latest.order'],
    'background' => [['latest' => ['background' => 'url(x)']], [], 'layout.latest.background'],
    'visibility' => [['latest' => ['visible' => 'yes please']], [], 'layout.latest.visible'],
    'script link' => [[], ['cta' => ['cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)']], 'content.cta.cta_url'],
    'protocol-relative link' => [[], ['cta' => ['cta_label' => 'Klik', 'cta_url' => '//evil.test']], 'content.cta.cta_url'],
    'label without link' => [[], ['cta' => ['cta_label' => 'Klik']], 'content.cta.cta_url'],
    'image' => [[], ['about' => ['image' => 'data:image/svg+xml,x']], 'content.about.image'],
    'icon' => [[], ['cta' => ['icon' => '../x']], 'content.cta.icon'],
    'event without a date' => [[], ['events' => ['items' => [['title' => 'Acara']]]], 'content.events.items.0.date'],
    'too many rows' => [[], ['statistics' => ['items' => array_fill(0, 5, ['value' => '1', 'label' => 'x'])]], 'content.statistics.items'],
]);

test('stored sections from an unsupported or corrupt configuration do not break the homepage', function () {
    activateCorporate();
    Setting::putValue(HomeSections::layoutKey(CORPORATE), json_encode(['retired' => ['visible' => true], 'latest' => 'broken']));
    Setting::putValue(HomeSections::CONTENT_KEY, '{not json');
    Setting::putValue(PublicTheme::templateKey(CORPORATE), json_encode(['primary' => 'red;', 'unknown' => '#ffffff']));
    $this->get('/')->assertOk()->assertSee('--public-primary: #00795b;', false);
});

test('learning content is queried only when its section is visible', function () {
    Video::create(['title' => 'Video Beranda', 'slug' => 'video-beranda', 'youtube_id' => 'abcdefghijk', 'status' => 'published', 'published_at' => now()->subHour()]);
    activateCorporate();
    DB::enableQueryLog();
    $this->get('/')->assertOk()->assertDontSee('Video Beranda');
    expect(collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], '"videos"')))->toBeEmpty();
    $this->actingAs(superadmin())->patch(route('admin.settings.templates.sections.update', CORPORATE), sectionsInput(['videos' => ['visible' => '1']]))->assertSessionHasNoErrors();
    $this->get('/')->assertOk()->assertSee('Video Beranda');
});

test('activation keeps content, branding and homepage settings', function () {
    foreach (['site_name' => 'Nama Situs', 'home_hero_heading_line_1' => 'JUDUL', 'logo_url' => 'https://example.test/logo.png'] as $key => $value) {
        Setting::putValue($key, $value);
    }
    $before = Setting::pluck('value', 'key')->all();
    activateCorporate();
    expect(array_intersect_key(Setting::pluck('value', 'key')->all(), $before))->toEqual($before);
    $this->get('/')->assertSee('JUDUL')->assertSee('https://example.test/logo.png', false);
});

test('preview middleware runs for web requests', function () {
    expect(app('router')->getMiddlewareGroups()['web'])->toContain(ApplyTemplatePreview::class);
});
