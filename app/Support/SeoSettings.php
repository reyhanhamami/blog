<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Validation\Rule;

/** Site-wide SEO text. Titles written by an editor are never changed here. */
class SeoSettings
{
    public const SEPARATORS = ['|', '-', '–', '—', '·', ':'];

    /** Seeded on new installations; replaced for another brand until an admin writes a description. */
    public const BUNDLED_DESCRIPTION = 'Artikel, tutorial, dan strategi digital dari Besofton.';

    public const BUNDLED_HOME_TITLE = 'Ide, Panduan, dan Strategi Digital';

    /** key => [label, maximum length, help] */
    public const FIELDS = [
        'seo_site_name' => ['Nama situs untuk SEO', 100, 'Kosongkan untuk memakai Nama website.'],
        'seo_home_title' => ['Judul SEO homepage', 120, 'Ditampilkan apa adanya. Kosongkan untuk memakai nama situs dan teks bawaan.'],
        'default_og_image' => ['Gambar berbagi default', 2048, 'Dipakai saat halaman atau artikel tidak punya gambar. Disarankan 1200×630 piksel.'],
    ];

    public static function siteName(): string
    {
        return Setting::valueFor('seo_site_name') ?: Branding::siteName();
    }

    public static function separator(): string
    {
        $separator = Setting::valueFor('seo_title_separator', '|');

        return in_array($separator, self::SEPARATORS, true) ? $separator : '|';
    }

    public static function usesSuffix(): bool
    {
        return Setting::valueFor('seo_title_suffix', '1') !== '0';
    }

    public static function suffix(): string
    {
        return self::usesSuffix() ? ' '.self::separator().' '.self::siteName() : '';
    }

    /** Page title with the site name, added once. Mirrored by brandedTitle() in seo-analyzer.js. */
    public static function title(string $title): string
    {
        $title = trim($title);
        $name = preg_quote(self::siteName(), '~');

        return $title === '' || preg_match('~(?:^|\s[|\-–—·:]\s)'.$name.'$~iu', $title) === 1 ? $title : $title.self::suffix();
    }

    public static function homeTitle(): string
    {
        return Setting::valueFor('seo_home_title') ?: self::siteName().' '.self::separator().' '.self::BUNDLED_HOME_TITLE;
    }

    /** Default description for pages without their own. */
    public static function description(): string
    {
        $stored = trim(Setting::valueFor('default_description'));
        if ($stored !== '' && ($stored !== self::BUNDLED_DESCRIPTION || Branding::isBundled())) {
            return $stored;
        }

        return 'Artikel dan tutorial teknologi dari '.self::siteName().'.';
    }

    public static function feedDescription(): string
    {
        $stored = trim(Setting::valueFor('default_description'));

        return $stored !== '' && $stored !== self::BUNDLED_DESCRIPTION ? $stored : 'Artikel dan tutorial teknologi '.Branding::name('Besofton');
    }

    public static function rules(): array
    {
        return [
            'seo_site_name' => ['sometimes', 'nullable', 'string', 'max:'.self::FIELDS['seo_site_name'][1]],
            'seo_home_title' => ['sometimes', 'nullable', 'string', 'max:'.self::FIELDS['seo_home_title'][1]],
            // Older values may be site-relative paths.
            'default_og_image' => ['sometimes', 'nullable', 'string', 'max:'.self::FIELDS['default_og_image'][1], 'regex:'.HomeSections::LINK_PATTERN],
            'seo_title_separator' => ['sometimes', 'required', Rule::in(self::SEPARATORS)],
            'seo_title_suffix' => ['sometimes', 'boolean'],
        ];
    }

    public static function messages(): array
    {
        return ['default_og_image.regex' => 'Gunakan URL gambar http atau https.'];
    }

    public static function toSettings(array $data): array
    {
        $settings = [];
        foreach ([...array_keys(self::FIELDS), 'seo_title_separator'] as $key) {
            if (array_key_exists($key, $data)) {
                $settings[$key] = $data[$key] ?? '';
            }
        }
        if (array_key_exists('seo_title_suffix', $data)) {
            $settings['seo_title_suffix'] = $data['seo_title_suffix'] ? '1' : '0';
        }

        return $settings;
    }
}
