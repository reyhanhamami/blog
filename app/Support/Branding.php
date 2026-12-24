<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class Branding
{
    /** Optional brand text: key => [label, maximum length, help] */
    public const FIELDS = [
        'brand_name' => ['Nama brand', 60, 'Teks di samping logo bawaan dan di footer. Kosongkan untuk memakai teks bawaan.'],
        'brand_tagline' => ['Tagline brand', 80, 'Teks kecil di bawah nama brand pada template Classic.'],
    ];

    public static function logoUrl(): string
    {
        // storage/app/public is not versioned, so a fresh server may not have logo.png.
        $default = Storage::disk('public')->exists('logo.png') ? Storage::disk('public')->url('logo.png') : self::defaultMarkUrl();

        return self::url('logo_path', 'logo_url', $default);
    }

    /** Bundled symbol shown beside the brand text while no custom logo is set. */
    public static function defaultMarkUrl(): string
    {
        return asset('images/brand/besofton-mark.webp');
    }

    public static function hasCustomLogo(): bool
    {
        return self::uploadedPath('logo_path') !== null || Setting::valueFor('logo_url') !== '';
    }

    /** Text brand used where a template has no logo image. Empty until an admin sets it. */
    public static function name(string $default): string
    {
        return Setting::valueFor('brand_name') ?: $default;
    }

    public static function tagline(string $default): string
    {
        return Setting::valueFor('brand_tagline') ?: $default;
    }

    /** Separate footer logo, or null to reuse the site logo. */
    public static function footerLogoUrl(): ?string
    {
        return ($path = self::uploadedPath('footer_logo_path')) ? asset($path) : null;
    }

    public static function faviconUrl(): string
    {
        return self::url('favicon_path', 'favicon_url', asset('favicon.svg'));
    }

    public static function uploadedPath(string $key): ?string
    {
        $path = Setting::valueFor($key);

        return preg_match('~^uploads/branding/(?:logo|favicon|footer_logo)-[a-f0-9-]+\.(?:png|jpe?g|webp|ico)$~', $path) && File::exists(public_path($path)) ? $path : null;
    }

    public static function deleteOldUpload(?string $path): void
    {
        if ($path && preg_match('~^uploads/branding/(?:logo|favicon|footer_logo)-[a-f0-9-]+\.(?:png|jpe?g|webp|ico)$~', $path)) {
            File::delete(public_path($path));
        }
    }

    private static function url(string $pathKey, string $urlKey, string $default): string
    {
        if ($path = self::uploadedPath($pathKey)) {
            return asset($path);
        }

        return Setting::valueFor($urlKey) ?: $default;
    }
}
