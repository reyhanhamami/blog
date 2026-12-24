<?php

namespace App\Support;

use App\Models\Setting;

/** Footer social media. URLs keep the original {platform}_url settings; visibility and order live in one JSON setting. */
class SocialLinks
{
    public const LAYOUT_KEY = 'social_links_layout';

    /** platform => [label, accepted domains]; the list order is the default display order. */
    public const PLATFORMS = [
        'facebook' => ['Facebook', ['facebook.com', 'fb.com', 'fb.me']],
        'instagram' => ['Instagram', ['instagram.com']],
        'linkedin' => ['LinkedIn', ['linkedin.com']],
        'youtube' => ['YouTube', ['youtube.com', 'youtu.be']],
        'tiktok' => ['TikTok', ['tiktok.com']],
        'x' => ['X (Twitter)', ['x.com', 'twitter.com']],
        'whatsapp' => ['WhatsApp', ['wa.me', 'whatsapp.com']],
        'telegram' => ['Telegram', ['t.me', 'telegram.me']],
        'github' => ['GitHub', ['github.com']],
    ];

    /** Every platform with its stored values, in display order. */
    public static function all(): array
    {
        $layout = json_decode(Setting::valueFor(self::LAYOUT_KEY), true);
        $links = [];
        $position = 0;
        foreach (self::PLATFORMS as $platform => [$label]) {
            $stored = is_array($layout[$platform] ?? null) ? $layout[$platform] : [];
            $links[$platform] = [
                'label' => $label,
                'url' => trim(Setting::valueFor($platform.'_url')),
                'visible' => (bool) ($stored['visible'] ?? true),
                'order' => (int) ($stored['order'] ?? ++$position * 10),
            ];
        }
        uasort($links, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $links;
    }

    /** Links to render. Values stored before this form existed may use any http(s) address. */
    public static function visible(): array
    {
        return array_filter(self::all(), fn ($link) => $link['visible'] && preg_match('~\Ahttps?://[^\s<>"]+\z~i', $link['url']) === 1);
    }

    public static function validUrl(string $platform, string $url): bool
    {
        $parts = parse_url($url);
        if (preg_match('~\Ahttps://[^\s<>"\\\\]+\z~i', $url) !== 1 || ! is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        foreach (self::PLATFORMS[$platform][1] as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    public static function rules(): array
    {
        $rules = [
            'social' => ['sometimes', 'array:'.implode(',', array_keys(self::PLATFORMS))],
            'social.*' => ['array:url,visible,order'],
            'social.*.visible' => ['sometimes', 'boolean'],
            'social.*.order' => ['sometimes', 'required', 'integer', 'between:1,999'],
        ];
        foreach (self::PLATFORMS as $platform => [$label, $domains]) {
            $rules["social.$platform.url"] = ['nullable', 'string', 'max:2048', function (string $attribute, mixed $value, callable $fail) use ($platform, $label, $domains) {
                // An unchanged older value must not block saving the rest of the settings page.
                if (! is_string($value) || (! self::validUrl($platform, $value) && $value !== Setting::valueFor($platform.'_url'))) {
                    $fail("Gunakan alamat https $label, misalnya dari ".$domains[0].'.');
                }
            }];
        }

        return $rules;
    }

    /** Validated input as settings key => value. */
    public static function toSettings(array $data): array
    {
        if (! isset($data['social'])) {
            return [];
        }
        $settings = [];
        $layout = [];
        foreach (self::all() as $platform => $current) {
            $input = $data['social'][$platform] ?? [];
            if (array_key_exists('url', $input)) {
                $settings[$platform.'_url'] = $input['url'] ?? '';
            }
            $layout[$platform] = ['visible' => (bool) ($input['visible'] ?? $current['visible']), 'order' => (int) ($input['order'] ?? $current['order'])];
        }

        return $settings + [self::LAYOUT_KEY => json_encode($layout, JSON_THROW_ON_ERROR)];
    }
}
