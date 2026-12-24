<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Homepage sections. Content (about, events, ...) is global and shared by every template;
 * layout (visibility, order, listing headings) is stored per template.
 */
class HomeSections
{
    public const CONTENT_KEY = 'public_home_content';

    public const LABELS = [
        'hero' => 'Hero', 'benefits' => 'Benefit Highlights', 'featured' => 'Artikel Unggulan', 'latest' => 'Artikel Terbaru',
        'categories' => 'Kategori Populer', 'events' => 'Agenda Mendatang', 'about' => 'Tentang Organisasi', 'statistics' => 'Statistik',
        'learning' => 'Jalur Belajar', 'courses' => 'Kelas', 'videos' => 'Video', 'cta' => 'Call to Action', 'newsletter' => 'Newsletter',
    ];

    public const BACKGROUNDS = ['plain' => 'Polos', 'surface' => 'Abu lembut', 'soft' => 'Warna lembut'];

    public const ICONS = [
        'check' => 'Centang', 'shield' => 'Perisai', 'users' => 'Komunitas', 'chart' => 'Grafik', 'book' => 'Buku',
        'briefcase' => 'Bisnis', 'chat' => 'Percakapan', 'star' => 'Bintang', 'heart' => 'Hati', 'store' => 'Toko',
    ];

    public const FOCUS = ['center' => 'Tengah', 'top' => 'Atas', 'bottom' => 'Bawah', 'left' => 'Kiri', 'right' => 'Kanan'];

    public const FIT = ['cover' => 'Penuhi area (cover)', 'contain' => 'Tampilkan utuh (contain)'];

    /** Choices for select fields, by field type. */
    public const OPTIONS = ['icon' => self::ICONS, 'focus' => self::FOCUS, 'fit' => self::FIT];

    /** Shared content fields: [label, maximum length, type]. */
    public const FIELDS = [
        'hero' => [
            'cta_label' => ['Label CTA utama', 60, 'text'], 'cta_url' => ['URL CTA utama', 2048, 'link'],
            'cta2_label' => ['Label CTA kedua', 60, 'text'], 'cta2_url' => ['URL CTA kedua', 2048, 'link'],
            'image_fit' => ['Tampilan gambar hero', 20, 'fit'], 'image_focus' => ['Fokus gambar hero', 20, 'focus'],
        ],
        'about' => [
            'eyebrow' => ['Eyebrow', 80, 'text'], 'heading' => ['Judul', 160, 'text'], 'description' => ['Deskripsi', 1500, 'textarea'],
            'image' => ['Gambar', 2048, 'image'], 'image_alt' => ['Alt gambar', 255, 'text'],
            'cta_label' => ['Label CTA', 60, 'text'], 'cta_url' => ['URL CTA', 2048, 'link'],
        ],
        'cta' => [
            'icon' => ['Ikon', 20, 'icon'], 'heading' => ['Judul', 160, 'text'], 'description' => ['Deskripsi', 400, 'textarea'],
            'cta_label' => ['Label tombol', 60, 'text'], 'cta_url' => ['URL tujuan', 2048, 'link'],
        ],
    ];

    /** Repeating content: [maximum rows, first required field, fields]. */
    public const ITEMS = [
        'benefits' => [4, ['text'], ['icon' => ['Ikon', 20, 'icon'], 'text' => ['Judul', 80, 'text'], 'description' => ['Keterangan', 120, 'text']]],
        'statistics' => [4, ['value', 'label'], ['icon' => ['Ikon', 20, 'icon'], 'value' => ['Angka', 20, 'text'], 'label' => ['Label', 60, 'text'], 'description' => ['Keterangan', 120, 'text']]],
        'events' => [6, ['title', 'date'], [
            'date' => ['Tanggal', 10, 'date'], 'title' => ['Judul acara', 160, 'text'], 'category' => ['Kategori', 60, 'text'], 'time' => ['Waktu', 60, 'text'],
            'location' => ['Lokasi', 160, 'text'], 'description' => ['Deskripsi', 300, 'textarea'], 'cta_label' => ['Label CTA', 60, 'text'], 'cta_url' => ['URL detail', 2048, 'link'],
        ]],
    ];

    public const LINK_PATTERN = '~\A(?:/(?![/\\\\])[^\s<>"\\\\]*|https?://[^\s<>"\\\\]+)\z~i';

    public static function layoutKey(string $template): string
    {
        return 'template_sections_'.$template;
    }

    /** Whether a section shows a configurable listing heading (rather than shared content). */
    public static function isListing(string $template, string $section): bool
    {
        return isset(PublicTemplate::get($template)['sections'][$section]['heading']);
    }

    /** Every section the template supports, in display order. Stored keys it does not support are ignored. */
    public static function layout(string $template): array
    {
        $saved = self::decode(self::layoutKey($template));
        $sections = [];
        $position = 0;
        foreach (PublicTemplate::get($template)['sections'] as $key => $default) {
            if (! isset(self::LABELS[$key])) {
                continue;
            }
            $default += ['visible' => true, 'locked' => false, 'locked_order' => $default['locked'] ?? false, 'order' => ++$position * 10];
            $stored = is_array($saved[$key] ?? null) ? $saved[$key] : [];
            $section = $default;
            if (! $default['locked']) {
                $section['visible'] = (bool) ($stored['visible'] ?? $default['visible']);
            }
            if (! $default['locked_order']) {
                $section['order'] = (int) ($stored['order'] ?? $default['order']);
            }
            foreach (['heading', 'description', 'cta_label'] as $field) {
                $section[$field] = (string) ($stored[$field] ?? '') ?: ($default[$field] ?? '');
            }
            if (isset($default['background']) && isset(self::BACKGROUNDS[$stored['background'] ?? ''])) {
                $section['background'] = $stored['background'];
            }
            $sections[$key] = $section;
        }
        // Templates place locked sections themselves (hero first, newsletter in the footer).
        uasort($sections, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $sections;
    }

    /** Shared content with every expected field present. */
    public static function content(): array
    {
        $saved = self::decode(self::CONTENT_KEY);
        $content = [];
        foreach (self::FIELDS as $section => $fields) {
            foreach ($fields as $field => $definition) {
                $content[$section][$field] = (string) ($saved[$section][$field] ?? '');
            }
        }
        foreach (self::ITEMS as $section => [$limit, , $fields]) {
            $rows = array_slice(array_values(array_filter((array) ($saved[$section]['items'] ?? []), 'is_array')), 0, $limit);
            $content[$section]['items'] = array_map(fn ($row) => array_map(fn ($field) => (string) ($row[$field] ?? ''), array_combine(array_keys($fields), array_keys($fields))), $rows);
        }

        return $content;
    }

    /** Visible sections with their content, ready to render. Sections without content are omitted. */
    public static function forPage(string $template): array
    {
        $content = self::content();
        $today = now('Asia/Jakarta')->toDateString();
        $content['events']['items'] = collect($content['events']['items'])
            ->filter(fn ($event) => $event['date'] >= $today && $event['title'] !== '')
            ->sortBy('date')->map(fn ($event) => $event + ['day' => Carbon::parse($event['date'])])->values()->all();
        $sections = array_filter(self::layout($template), fn ($section) => $section['visible']);
        foreach ($sections as $key => $section) {
            $sections[$key] = array_replace($section, $content[$key] ?? []);
            $empty = match ($key) {
                'benefits', 'statistics', 'events' => $content[$key]['items'] === [],
                'about', 'cta' => $content[$key]['heading'] === '',
                default => false,
            };
            if ($empty) {
                unset($sections[$key]);
            }
        }

        return $sections;
    }

    /** Supported sections whose shared content is edited on the section page. */
    public static function editableContent(string $template): array
    {
        $sections = array_filter(PublicTemplate::get($template)['sections'], fn ($section) => $section['content'] ?? true);

        return array_values(array_intersect(array_keys($sections), array_keys(self::FIELDS + self::ITEMS)));
    }

    public static function rules(string $template): array
    {
        $supported = array_keys(self::layout($template));
        $editable = self::editableContent($template);
        $rules = [
            'layout' => ['required', 'array:'.implode(',', $supported)],
            'layout.*' => ['array:visible,order,heading,description,cta_label,background'],
            'layout.*.visible' => ['sometimes', 'boolean'],
            'layout.*.order' => ['sometimes', 'required', 'integer', 'between:1,999'],
            'layout.*.heading' => ['nullable', 'string', 'max:120'],
            'layout.*.description' => ['nullable', 'string', 'max:300'],
            'layout.*.cta_label' => ['nullable', 'string', 'max:60'],
            'layout.*.background' => ['sometimes', Rule::in(array_keys(self::BACKGROUNDS))],
        ];
        $rules['content'] = ['sometimes', $editable ? 'array:'.implode(',', $editable) : 'prohibited'];
        foreach ($editable as $section) {
            if (isset(self::FIELDS[$section])) {
                $rules['content.'.$section] = ['array:'.implode(',', array_keys(self::FIELDS[$section]))];
                foreach (self::FIELDS[$section] as $field => $definition) {
                    $rules["content.$section.$field"] = self::fieldRules($definition);
                }
                foreach (['cta', 'cta2'] as $button) {
                    if (isset(self::FIELDS[$section][$button.'_label'])) {
                        $rules["content.$section.{$button}_label"][] = "required_with:content.$section.{$button}_url";
                        $rules["content.$section.{$button}_url"][] = "required_with:content.$section.{$button}_label";
                    }
                }

                continue;
            }
            [$limit, $required, $fields] = self::ITEMS[$section];
            $rules['content.'.$section] = ['array:items'];
            $rules["content.$section.items"] = ['array', 'max:'.$limit];
            $rules["content.$section.items.*"] = ['array:'.implode(',', array_keys($fields))];
            foreach ($fields as $field => $definition) {
                $rules["content.$section.items.*.$field"] = self::fieldRules($definition);
                if (in_array($field, $required, true)) {
                    // An untouched row stays empty; the icon select alone does not make a row.
                    $others = array_diff(array_keys($fields), [$field, 'icon']);
                    if ($others) {
                        $rules["content.$section.items.*.$field"][] = 'required_with:'.implode(',', array_map(fn ($other) => "content.$section.items.*.$other", $others));
                    }
                }
            }
        }

        return $rules;
    }

    private static function fieldRules(array $definition): array
    {
        [, $maximum, $type] = $definition;

        return match ($type) {
            'link' => ['nullable', 'string', 'max:'.$maximum, 'regex:'.self::LINK_PATTERN],
            'image' => ['nullable', 'url:http,https', 'max:'.$maximum],
            'icon', 'focus', 'fit' => ['nullable', Rule::in(array_keys(self::OPTIONS[$type]))],
            'date' => ['nullable', 'date_format:Y-m-d'],
            default => ['nullable', 'string', 'max:'.$maximum],
        };
    }

    public static function messages(): array
    {
        return [
            'regex' => 'Gunakan alamat internal seperti /kelas atau URL http/https.',
            'url' => 'Gunakan URL gambar http atau https.',
            'date_format' => 'Tanggal tidak valid.',
            'required_with' => 'Lengkapi isian ini atau kosongkan pasangannya.',
        ];
    }

    public static function save(string $template, array $data): void
    {
        $layout = self::decode(self::layoutKey($template));
        foreach ($data['layout'] as $key => $values) {
            $layout[$key] = array_filter(array_replace((array) ($layout[$key] ?? []), $values), fn ($value) => $value !== null);
        }
        // Content for sections this template does not support is kept for other templates.
        $content = self::decode(self::CONTENT_KEY);
        foreach ($data['content'] ?? [] as $key => $values) {
            if (isset(self::ITEMS[$key])) {
                $required = self::ITEMS[$key][1][0];
                $values = ['items' => array_values(array_filter($values['items'] ?? [], fn ($row) => filled($row[$required] ?? null)))];
            }
            $content[$key] = $values;
        }
        DB::transaction(function () use ($template, $layout, $content) {
            Setting::putValue(self::layoutKey($template), self::encode($layout));
            Setting::putValue(self::CONTENT_KEY, self::encode($content));
        });
        Setting::forgetValues();
    }

    private static function decode(string $key): array
    {
        $value = json_decode(Setting::valueFor($key), true);

        return is_array($value) ? $value : [];
    }

    private static function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
