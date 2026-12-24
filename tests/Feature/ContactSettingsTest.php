<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Branding;
use App\Support\ContactSettings;
use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use Illuminate\Support\Facades\Storage;

const CONTACT = [
    'contact_company' => 'Organisasi <Uji>', 'contact_address' => "Jalan Uji 1\nKota Uji", 'contact_phone' => '(021) 0000-1234', 'contact_whatsapp' => '0812 0000 1234',
    'contact_email' => 'halo@example.test', 'contact_hours' => 'Senin–Jumat', 'contact_maps_url' => 'https://maps.app.goo.gl/uji123', 'contact_url' => '/contact',
];

function saveContact(array $values)
{
    return test()->actingAs(User::factory()->create(['role' => 'superadmin']))->patch(route('admin.settings.update'), ['site_name' => 'Situs'] + $values);
}

test('contact settings persist and render safely in both footers', function (string $template) {
    PublicTemplate::activate($template, PublicTheme::defaults($template));
    saveContact(CONTACT)->assertSessionHasNoErrors()->assertRedirect();
    expect(ContactSettings::values())->toBe(CONTACT);
    $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Informasi Kontak')->assertSee('halo@example.test');
    foreach (['/', '/kategori'] as $url) {
        $this->get($url)->assertOk()->assertSee('Organisasi &lt;Uji&gt;', false)->assertSee('href="tel:02100001234"', false)->assertSee('href="https://wa.me/6281200001234"', false)
            ->assertSee('href="mailto:halo@example.test"', false)->assertSee('href="https://maps.app.goo.gl/uji123"', false)->assertSee('Senin–Jumat');
    }
})->with(['classic', 'corporate-modern']);

test('empty contact fields leave no trace in the footer', function (string $template) {
    PublicTemplate::activate($template, PublicTheme::defaults($template));
    $this->get('/')->assertOk()->assertDontSee('public-contact-list', false)->assertDontSee('public-footer-contact', false)->assertDontSee('tel:', false)->assertDontSee('wa.me', false)->assertDontSee('mailto:', false);
    Setting::putValue('contact_email', 'halo@example.test');
    $html = $this->get('/')->assertOk()->assertSee('mailto:halo@example.test', false)->getContent();
    expect(substr_count($html, '<span class="sr-only">Email:'))->toBe(1)->and($html)->not->toContain('Telepon:', 'WhatsApp:', 'Alamat:');
})->with(['classic', 'corporate-modern']);

test('invalid contact values are rejected', function (string $key, string $value) {
    saveContact([$key => $value])->assertSessionHasErrors($key);
    expect(Setting::whereKey($key)->exists())->toBeFalse();
})->with([
    ['contact_phone', 'telepon kami'], ['contact_phone', '12'], ['contact_phone', '021;ext=javascript'], ['contact_whatsapp', '812 0000 1234'], ['contact_whatsapp', '+0812'],
    ['contact_email', 'bukan-email'], ['contact_maps_url', 'javascript:alert(1)'], ['contact_maps_url', 'http://maps.google.com/x'], ['contact_maps_url', 'https://evil.test/maps'],
    ['contact_maps_url', 'https://google.com.evil.test/maps/'], ['contact_address', str_repeat('a', 501)],
]);

test('common WhatsApp and Google Maps formats are accepted', function () {
    foreach (['0812-0000-1234' => '6281200001234', '+62 812 0000 1234' => '6281200001234', '6281200001234' => '6281200001234', '+65 8000 0000' => '6580000000'] as $number => $expected) {
        saveContact(['contact_whatsapp' => (string) $number])->assertSessionHasNoErrors();
        expect(collect(ContactSettings::items())->firstWhere('icon', 'whatsapp')['url'])->toBe('https://wa.me/'.$expected);
    }
    foreach (['https://www.google.com/maps/place/Uji/@0,0,17z', 'https://www.google.co.id/maps?q=0,0', 'https://goo.gl/maps/abc', 'https://maps.google.com/?q=0,0'] as $url) {
        saveContact(['contact_maps_url' => $url])->assertSessionHasNoErrors();
    }
});

test('contact settings can be cleared and older forms without them keep saved values', function () {
    saveContact(CONTACT);
    saveContact([])->assertSessionHasNoErrors();
    expect(ContactSettings::values())->toBe(CONTACT);
    saveContact(array_fill_keys(array_keys(CONTACT), ''))->assertSessionHasNoErrors();
    expect(ContactSettings::items())->toBe([]);
});

test('contact settings follow the existing settings permission', function () {
    $role = Role::create(['name' => 'viewer', 'display_name' => 'Viewer', 'is_system' => false]);
    $role->permissions()->sync(Permission::whereIn('name', ['cms.access', 'settings.view'])->pluck('id'));
    $this->actingAs(User::factory()->create(['role' => 'viewer']));
    $this->patch(route('admin.settings.update'), ['site_name' => 'x'] + CONTACT)->assertForbidden();
    $this->get(route('admin.settings.edit'))->assertOk()->assertDontSee('name="contact_email"', false);
});

test('the bundled mark is used without a custom logo, even when storage has no logo file', function (string $template) {
    Storage::fake('public');
    PublicTemplate::activate($template, PublicTheme::defaults($template));
    expect(is_file(public_path('images/brand/besofton-mark.webp')))->toBeTrue()->and(Branding::logoUrl())->toBe(Branding::defaultMarkUrl());
    $html = $this->get('/')->assertOk()->getContent();
    expect(substr_count($html, 'images/brand/besofton-mark.webp'))->toBe(2)->and($html)->not->toContain('storage/logo.png');

    Setting::putValue('logo_url', 'https://example.test/logo.png');
    $html = $this->get('/')->assertOk()->getContent();
    expect(substr_count($html, 'src="https://example.test/logo.png"'))->toBe(2)->and(substr_count($html, 'public-brand-mark-custom'))->toBe(2)->and($html)->not->toContain('besofton-mark.webp');

    // An uploaded logo whose file is gone falls back instead of showing a broken image.
    Setting::putValue('logo_url', '');
    Setting::putValue('logo_path', 'uploads/branding/logo-00000000-0000.png');
    $this->get('/')->assertSee('besofton-mark.webp', false);
})->with(['classic', 'corporate-modern']);
