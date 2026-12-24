<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Branding;
use App\Support\ContactSettings;
use App\Support\FooterSettings;
use App\Support\HeaderCta;
use App\Support\HomeHeroSettings;
use App\Support\NewsletterSettings;
use App\Support\PublicImage;
use App\Support\SeoSettings;
use App\Support\SocialLinks;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public const FIELDS = ['site_name' => 'Nama website', 'tagline' => 'Tagline', 'logo_url' => 'URL logo', 'favicon_url' => 'URL favicon', 'default_description' => 'Deskripsi SEO default', 'google_verification' => 'Token verifikasi Google'];

    public function edit()
    {
        Gate::authorize('manage-system');
        $values = [];
        foreach (self::FIELDS as $key => $label) {
            $values[$key] = Setting::valueFor($key, $key === 'site_name' ? Branding::DEFAULT_SITE_NAME : '');
        }

        $heroValues = HomeHeroSettings::rawValues();
        $contactValues = ContactSettings::values();
        $logoUrl = Branding::logoUrl();
        $faviconUrl = Branding::faviconUrl();

        return view('admin.settings', compact('values', 'logoUrl', 'faviconUrl', 'heroValues', 'contactValues'));
    }

    public function update(Request $request)
    {
        Gate::authorize('manage-system');
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:191'], 'tagline' => ['nullable', 'string', 'max:191'],
            'logo_url' => ['nullable', 'url', 'max:2048'], 'favicon_url' => ['nullable', 'url', 'max:2048'],
            'default_description' => ['nullable', 'string', 'max:300'], 'google_verification' => ['nullable', 'string', 'max:191'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=100,max_width=4000,max_height=4000'],
            'favicon' => ['nullable', 'file', 'max:1024'],
            'home_hero_eyebrow' => ['sometimes', 'required', 'string', 'max:100'],
            'home_hero_heading_line_1' => ['sometimes', 'required', 'string', 'max:100'],
            'home_hero_heading_line_2' => ['sometimes', 'required', 'string', 'max:100'],
            'home_hero_heading_highlight' => ['sometimes', 'required', 'string', 'max:100'],
            'home_hero_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'home_hero_image' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'home_hero_image_alt' => ['sometimes', 'nullable', 'string', 'max:255'],
            'home_hero_gold_note' => ['sometimes', 'nullable', 'string', 'max:150'],
            'home_hero_black_label' => ['sometimes', 'nullable', 'string', 'max:150'],
            'home_hero_white_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'home_hero_search_placeholder' => ['sometimes', 'required', 'string', 'max:120'],
            'footer_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=100,max_width=4000,max_height=4000'],
            'brand_name' => ['sometimes', 'nullable', 'string', 'max:'.Branding::FIELDS['brand_name'][1]],
            'brand_tagline' => ['sometimes', 'nullable', 'string', 'max:'.Branding::FIELDS['brand_tagline'][1]],
        ] + ContactSettings::rules() + SocialLinks::rules() + HeaderCta::rules() + FooterSettings::rules() + SeoSettings::rules() + NewsletterSettings::rules(), ContactSettings::messages() + HeaderCta::messages() + SeoSettings::messages());
        if (array_key_exists('home_hero_white_notes', $data)) {
            $notes = HomeHeroSettings::lines($data['home_hero_white_notes'] ?? '');
            if (count($notes) > 4 || collect($notes)->contains(fn ($note) => mb_strlen($note) > 100)) {
                throw ValidationException::withMessages(['home_hero_white_notes' => 'Isi maksimal empat catatan, masing-masing paling panjang 100 karakter.']);
            }
            $data['home_hero_white_notes'] = implode("\n", $notes);
        }
        if (array_key_exists('home_hero_black_label', $data)) {
            $data['home_hero_black_label'] = implode("\n", HomeHeroSettings::lines($data['home_hero_black_label'] ?? ''));
        }
        foreach (['logo', 'favicon', 'footer_logo'] as $kind) {
            if (isset($data[$kind])) {
                $this->validateImage($data[$kind], $kind);
            }
        }

        $oldPaths = [];
        $newPaths = [];
        $removeFooterLogo = ($data['footer_logo_remove'] ?? false) && ! isset($data['footer_logo']);
        if ($removeFooterLogo) {
            $oldPaths['footer_logo'] = Branding::uploadedPath('footer_logo_path');
        }
        try {
            foreach (['logo', 'favicon', 'footer_logo'] as $kind) {
                if (! isset($data[$kind])) {
                    continue;
                }
                $oldPaths[$kind] = Branding::uploadedPath($kind.'_path');
                $extension = $kind === 'favicon' ? strtolower($data[$kind]->getClientOriginalExtension()) : $data[$kind]->guessExtension();
                $filename = $kind.'-'.Str::uuid().'.'.$extension;
                File::ensureDirectoryExists(public_path('uploads/branding'));
                $data[$kind]->move(public_path('uploads/branding'), $filename);
                $newPaths[$kind] = 'uploads/branding/'.$filename;
                if ($kind !== 'favicon') {
                    try {
                        app(PublicImage::class)->optimize(public_path($newPaths[$kind]));
                    } catch (\Throwable $exception) {
                        report($exception);
                    }
                }
            }
            DB::transaction(function () use ($data, $newPaths, $removeFooterLogo) {
                foreach (self::FIELDS as $key => $label) {
                    Setting::putValue($key, $data[$key] ?? '');
                }
                foreach ($newPaths as $kind => $path) {
                    Setting::putValue($kind.'_path', $path);
                }
                foreach ([...array_keys(HomeHeroSettings::DEFAULTS), ...array_keys(ContactSettings::FIELDS), ...array_keys(Branding::FIELDS)] as $key) {
                    if (array_key_exists($key, $data)) {
                        Setting::putValue($key, $data[$key] ?? '');
                    }
                }
                foreach (SocialLinks::toSettings($data) + HeaderCta::toSettings($data) + FooterSettings::toSettings($data) + SeoSettings::toSettings($data) + NewsletterSettings::toSettings($data) as $key => $value) {
                    Setting::putValue($key, $value);
                }
                if ($removeFooterLogo) {
                    Setting::putValue('footer_logo_path', '');
                }
            });
            // Drop values another request may have cached before the commit.
            Setting::forgetValues();
        } catch (\Throwable $exception) {
            foreach ($newPaths as $path) {
                File::delete(public_path($path));
            }
            throw $exception;
        }
        foreach ($oldPaths as $path) {
            Branding::deleteOldUpload($path);
        }

        $updatedHomepage = count(array_intersect(array_keys(HomeHeroSettings::DEFAULTS), array_keys($data))) > 0;

        return back()->with('success', $updatedHomepage ? 'Pengaturan homepage berhasil diperbarui.' : 'Pengaturan disimpan.');
    }

    private function validateImage(UploadedFile $file, string $kind): void
    {
        $name = $file->getClientOriginalName();
        if (preg_match('/(?:^|\.)(?:php|phtml|phar)(?:\.|$)/i', $name)) {
            throw ValidationException::withMessages([$kind => 'Nama file tidak diizinkan.']);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $dimensions = @getimagesize($file->getRealPath());
        if ($kind !== 'favicon') {
            if (! $dimensions || ! in_array($dimensions['mime'] ?? '', ['image/png', 'image/jpeg', 'image/webp'], true)) {
                throw ValidationException::withMessages([$kind => 'Logo harus berupa PNG, JPG, JPEG, atau WebP yang valid.']);
            }

            return;
        }

        $bytes = file_get_contents($file->getRealPath());
        $isPng = $extension === 'png' && ($dimensions['mime'] ?? '') === 'image/png' && ($dimensions[0] ?? 0) >= 32 && ($dimensions[1] ?? 0) >= 32;
        $isIco = false;
        if ($extension === 'ico' && strlen($bytes) >= 26 && substr($bytes, 0, 4) === "\x00\x00\x01\x00") {
            $count = unpack('v', substr($bytes, 4, 2))[1];
            $size = unpack('V', substr($bytes, 14, 4))[1];
            $offset = unpack('V', substr($bytes, 18, 4))[1];
            $imageHeader = substr($bytes, $offset, 8);
            $isIco = $count > 0 && $count <= 256 && $offset >= 6 + $count * 16 && $size >= 40 && $offset + $size <= strlen($bytes)
                && (str_starts_with($imageHeader, "\x89PNG\r\n\x1a\n") || in_array(unpack('V', substr($imageHeader, 0, 4))[1], [40, 108, 124], true));
        }
        if (! $isPng && ! $isIco) {
            throw ValidationException::withMessages([$kind => 'Favicon harus berupa PNG minimal 32×32 piksel atau ICO yang valid.']);
        }
    }
}
