<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Validation\Rule;

/** Two optional header buttons per template. Login and the account menu are separate and not configurable here. */
class HeaderCta
{
    public const BUTTONS = ['primary' => 'Tombol utama', 'secondary' => 'Tombol kedua'];

    public const STYLES = ['solid' => 'Solid', 'outline' => 'Outline', 'soft' => 'Warna lembut'];

    public const ICONS = ['' => 'Tanpa ikon'] + HomeSections::ICONS + ['phone' => 'Telepon', 'whatsapp' => 'WhatsApp', 'mail' => 'Email', 'calendar' => 'Kalender', 'user' => 'Pengguna'];

    private const EMPTY = ['visible' => false, 'label' => '', 'url' => '', 'icon' => '', 'new_tab' => false, 'style' => 'solid'];

    public static function key(string $template): string
    {
        return 'template_header_cta_'.$template;
    }

    /** Stored buttons over the registry defaults of the template. */
    public static function values(string $template): array
    {
        $saved = json_decode(Setting::valueFor(self::key($template)), true);
        $defaults = PublicTemplate::get($template)['header_cta'] ?? [];
        $buttons = [];
        foreach (self::BUTTONS as $button => $label) {
            $stored = is_array($saved[$button] ?? null) ? array_intersect_key($saved[$button], self::EMPTY) : [];
            $buttons[$button] = array_replace(self::EMPTY, $defaults[$button] ?? [], $stored);
        }

        return $buttons;
    }

    /** Buttons to render. Without its own address a button uses the site contact address. */
    public static function visible(string $template, string $contactUrl): array
    {
        $buttons = [];
        foreach (self::values($template) as $name => $button) {
            $url = $button['url'] ?: $contactUrl;
            if (! $button['visible'] || $button['label'] === '' || preg_match(HomeSections::LINK_PATTERN, $url) !== 1) {
                continue;
            }
            $external = ! str_starts_with($url, '/');
            $buttons[$name] = [
                'label' => $button['label'],
                'url' => $url,
                'icon' => isset(self::ICONS[$button['icon']]) ? $button['icon'] : '',
                'style' => isset(self::STYLES[$button['style']]) ? $button['style'] : 'solid',
                'new_tab' => $button['new_tab'] || ($button['url'] === '' && $external),
                'navigate' => ! $external && ! str_starts_with($url, '/admin'),
            ];
        }

        return $buttons;
    }

    public static function rules(): array
    {
        return [
            'header_cta' => ['sometimes', 'array:'.implode(',', array_keys(PublicTemplate::all()))],
            'header_cta.*' => ['array:'.implode(',', array_keys(self::BUTTONS))],
            'header_cta.*.*' => ['array:'.implode(',', array_keys(self::EMPTY))],
            'header_cta.*.*.visible' => ['sometimes', 'boolean'],
            'header_cta.*.*.label' => ['nullable', 'required_if_accepted:header_cta.*.*.visible', 'string', 'max:30'],
            'header_cta.*.*.url' => ['nullable', 'string', 'max:2048', 'regex:'.HomeSections::LINK_PATTERN],
            'header_cta.*.*.icon' => ['nullable', Rule::in(array_keys(self::ICONS))],
            'header_cta.*.*.new_tab' => ['sometimes', 'boolean'],
            'header_cta.*.*.style' => ['sometimes', Rule::in(array_keys(self::STYLES))],
        ];
    }

    public static function messages(): array
    {
        return [
            'header_cta.*.*.label.required_if_accepted' => 'Isi label atau sembunyikan tombol ini.',
            'header_cta.*.*.url.regex' => 'Gunakan alamat internal seperti /kelas atau URL http/https.',
        ];
    }

    public static function toSettings(array $data): array
    {
        $settings = [];
        foreach ($data['header_cta'] ?? [] as $template => $buttons) {
            $values = self::values($template);
            foreach ($buttons as $name => $input) {
                foreach ($input as $field => $value) {
                    $values[$name][$field] = is_bool(self::EMPTY[$field]) ? (bool) $value : (string) $value;
                }
            }
            $settings[self::key($template)] = json_encode($values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        return $settings;
    }
}
