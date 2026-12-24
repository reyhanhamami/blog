<?php

namespace App\Support;

use App\Models\Setting;

/** Newsletter wording. Visibility is footer_show_newsletter; subscribing itself is unchanged. */
class NewsletterSettings
{
    /** key => [label, maximum length] */
    public const FIELDS = [
        'newsletter_heading' => ['Judul', 120],
        'newsletter_description' => ['Deskripsi', 300],
        'newsletter_placeholder' => ['Placeholder email', 60],
        'newsletter_button' => ['Label tombol berlangganan', 24],
        'newsletter_success' => ['Pesan berhasil', 200],
        'newsletter_article_heading' => ['Ajakan di artikel: judul', 120],
        'newsletter_article_text' => ['Ajakan di artikel: teks', 300],
        'newsletter_article_button' => ['Ajakan di artikel: label tombol', 40],
    ];

    /** Stored text of one field, or the given default. */
    public static function text(string $field, string $default = ''): string
    {
        return Setting::valueFor('newsletter_'.$field) ?: $default;
    }

    public static function rules(): array
    {
        return array_map(fn ($field) => ['sometimes', 'nullable', 'string', 'max:'.$field[1]], self::FIELDS);
    }

    public static function toSettings(array $data): array
    {
        return array_map(fn ($value) => $value ?? '', array_intersect_key($data, self::FIELDS));
    }
}
