<?php

namespace App\Support;

use App\Models\Setting;

/** Footer content shared by every template. Empty values keep the text each template already shows. */
class FooterSettings
{
    /** key => [label, maximum length, help] */
    public const TEXTS = [
        'footer_description' => ['Deskripsi atau tagline', 300, 'Kosongkan untuk memakai teks bawaan template, atau sembunyikan di bawah.'],
        'footer_copyright' => ['Teks copyright', 200, 'Kosongkan untuk teks bawaan. {tahun} diganti tahun berjalan.'],
        'footer_bottom_text' => ['Teks bawah footer', 200, 'Kosongkan untuk menyembunyikan. Teks bawaan hanya tampil di Classic.'],
        'footer_credit' => ['Teks kredit', 200, 'Opsional, misalnya pembuat website. Kosong berarti tidak ditampilkan.'],
    ];

    /** Shown by Classic until an admin edits or clears the field. */
    public const BUNDLED_BOTTOM_TEXT = 'Dibuat untuk berbagi insight yang berguna.';

    /** Footer parts that can be hidden: [label, help]. All are visible by default. */
    public const PARTS = [
        'description' => ['Deskripsi perusahaan', ''],
        'contact' => ['Informasi kontak', ''],
        'social' => ['Media sosial', ''],
        'newsletter' => ['Newsletter', 'Berlaku untuk seluruh halaman.'],
        'navigation' => ['Grup navigasi utama', 'Classic: Eksplorasi. Corporate Modern: Navigasi.'],
        'learning' => ['Grup belajar', 'Hanya ada di Classic.'],
        'information' => ['Grup informasi', 'Berisi menu footer dari halaman Menu.'],
        'credit' => ['Teks kredit', ''],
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
        return self::shows('description') ? (Setting::valueFor('footer_description') ?: $default) : '';
    }

    public static function copyright(string $default): string
    {
        return str_replace('{tahun}', date('Y'), Setting::valueFor('footer_copyright') ?: $default);
    }

    /** Unlike other texts, an emptied bottom text stays hidden; the bundled one applies only while never saved. */
    public static function bottomText(string $default = ''): string
    {
        return Setting::valueFor('footer_bottom_text', $default);
    }

    public static function credit(): string
    {
        return self::shows('credit') ? Setting::valueFor('footer_credit') : '';
    }

    /** Value shown in the settings form. */
    public static function formValue(string $key): string
    {
        return Setting::valueFor($key, $key === 'footer_bottom_text' ? self::BUNDLED_BOTTOM_TEXT : '');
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
            // Saving the page with the bundled bottom text untouched must not pin it to every template.
            $untouched = $key === 'footer_bottom_text' && ($data[$key] ?? '') === self::BUNDLED_BOTTOM_TEXT && self::formValue($key) === self::BUNDLED_BOTTOM_TEXT;
            if (array_key_exists($key, $data) && ! $untouched) {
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
