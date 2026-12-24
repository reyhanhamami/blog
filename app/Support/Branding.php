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
        if (! self::hasCustomLogo() && ! self::isBundled()) {
            return '';
        }
        // storage/app/public is not versioned, so a fresh server may not have logo.png.
        $default = Storage::disk('public')->exists('logo.png') ? Storage::disk('public')->url('logo.png') : self::defaultMarkUrl();

        return self::url('logo_path', 'logo_url', $default);
    }

    /** Bundled symbol shown beside the brand text while no custom logo is set; none for another brand. */
    public static function defaultMarkUrl(): string
    {
        if (! self::isBundled()) {
            return '';
        }

        return asset('images/brand/besofton-mark.webp');
    }

    public static function hasCustomLogo(): bool
    {
        return self::uploadedPath('logo_path') !== null || Setting::valueFor('logo_url') !== '';
    }

    /** Name of a new installation; its bundled artwork and slogans belong to this brand only. */
    public const DEFAULT_SITE_NAME = 'Besofton Insights';

    public static function siteName(): string
    {
        return Setting::valueFor('site_name') ?: self::DEFAULT_SITE_NAME;
    }

    /**
     * Brand shown to visitors: the brand name, else a customised site name.
     * The default keeps the exact bundled wording (for example "BESOFTON") of an untouched installation.
     */
    public static function name(string $default = self::DEFAULT_SITE_NAME): string
    {
        return Setting::valueFor('brand_name') ?: (self::siteName() !== self::DEFAULT_SITE_NAME ? self::siteName() : $default);
    }

    /** False once the site represents another brand, so Besofton artwork and slogans must not appear. */
    public static function isBundled(): bool
    {
        return stripos(self::name(), 'besofton') !== false;
    }

    /** A stored value that is still the bundled text counts as "not set" for another brand. */
    public static function replaceBundled(string $value, string $bundled, string $replacement): string
    {
        return $value === $bundled && ! self::isBundled() ? $replacement : $value;
    }

    public static function tagline(string $default): string
    {
        return Setting::valueFor('brand_tagline') ?: (self::isBundled() ? $default : '');
    }

    /** Separate footer logo, or null to reuse the site logo. */
    public static function footerLogoUrl(): ?string
    {
        return ($path = self::uploadedPath('footer_logo_path')) ? asset($path) : null;
    }

    public static function faviconUrl(): string
    {
        return self::url('favicon_path', 'favicon_url', asset(self::isBundled() ? 'favicon.svg' : 'images/brand/neutral-favicon.svg'));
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
