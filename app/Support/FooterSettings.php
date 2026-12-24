<?php

namespace App\Support;

use App\Models\Setting;

/** Footer content shared by every template. Empty values keep the text each template already shows. */
class FooterSettings
{
    /** key => [label, maximum length, help] */
    public const TEXTS = [
        'footer_description' => ['Deskripsi perusahaan', 300, 'Kosongkan untuk memakai teks bawaan template.'],
        'footer_copyright' => ['Teks copyright', 200, 'Kosongkan untuk teks bawaan. {tahun} diganti tahun berjalan.'],
    ];

    /** Footer parts that can be hidden: [label, help]. All are visible by default. */
    public const PARTS = [
        'contact' => ['Informasi kontak', ''],
        'social' => ['Media sosial', ''],
        'newsletter' => ['Newsletter', 'Berlaku untuk seluruh halaman.'],
        'navigation' => ['Grup navigasi utama', 'Classic: Eksplorasi. Corporate Modern: Navigasi.'],
        'learning' => ['Grup belajar', 'Hanya ada di Classic.'],
        'information' => ['Grup informasi', 'Berisi menu footer dari halaman Menu.'],
    ];

    public static function key(string $part): string
    {
        return 'footer_show_'.$part;
    }

    public static function shows(string $part): bool
    {
        return Setting::valueFor(self::key($part), '1') !== '0';
    }

    public static function description(string $default): string
    {
        return Setting::valueFor('footer_description') ?: $default;
    }

    public static function copyright(string $default): string
    {
        return str_replace('{tahun}', date('Y'), Setting::valueFor('footer_copyright') ?: $default);
    }

    public static function rules(): array
    {
        $rules = ['footer_logo_remove' => ['sometimes', 'boolean']];
        foreach (self::TEXTS as $key => [, $maximum]) {
            $rules[$key] = ['sometimes', 'nullable', 'string', 'max:'.$maximum];
        }
        foreach (array_keys(self::PARTS) as $part) {
            $rules[self::key($part)] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    public static function toSettings(array $data): array
    {
        $settings = [];
        foreach (array_keys(self::TEXTS) as $key) {
            if (array_key_exists($key, $data)) {
                $settings[$key] = $data[$key] ?? '';
            }
        }
        foreach (array_keys(self::PARTS) as $part) {
            if (array_key_exists(self::key($part), $data)) {
                $settings[self::key($part)] = $data[self::key($part)] ? '1' : '0';
            }
        }

        return $settings;
    }
}
