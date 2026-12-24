<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;

/** Resolves the active public template from the code-reviewed registry. */
class PublicTemplate
{
    public const DEFAULT = 'classic';

    public const ACTIVE_KEY = 'active_public_template';

    public const PREVIOUS_KEY = 'previous_public_template';

    public const PREVIEW_SESSION = 'public_template_preview';

    public const PREVIEW_MINUTES = 60;

    /** Bundled so the site keeps rendering when a stale config cache lacks the registry. */
    public const CLASSIC = [
        'name' => 'Besofton Classic',
        'description' => 'Desain asli Besofton Insights dengan hero kolase, artikel unggulan, dan newsletter.',
        'version' => '1.0.0',
        'enabled' => true,
        'thumbnail' => 'images/templates/classic.webp',
        'views' => 'public.templates.classic',
        'body_class' => '',
        'font' => 'https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap',
        'assets' => ['resources/css/public.css', 'resources/js/public.js'],
        'shades' => 'audited',
        'palette' => [],
        'header_cta' => [],
        'sections' => [
            'hero' => ['visible' => true, 'locked' => true, 'content' => false],
            'categories' => ['visible' => true, 'heading' => 'Kategori Populer', 'cta_label' => 'Lihat semua kategori'],
            'featured' => ['visible' => true, 'heading' => 'Artikel Unggulan'],
            'latest' => ['visible' => true, 'heading' => 'Artikel Terbaru', 'cta_label' => 'Lihat semua artikel'],
        ],
        'pages' => ['home', 'article', 'listing', 'category', 'tag', 'topic', 'search', 'author', 'learning', 'course', 'video', 'quiz', 'page', 'account', 'auth', 'error'],
    ];

    /** @return array<string, array> Enabled, structurally valid templates. */
    public static function all(): array
    {
        $templates = [];
        foreach ((array) config('public_templates.templates') as $key => $template) {
            if (is_string($key) && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $key) === 1 && is_array($template)
                && ($template['enabled'] ?? false) === true && ($template['views'] ?? null) === 'public.templates.'.$key) {
                $templates[$key] = array_replace(self::CLASSIC, ['body_class' => 'template-'.$key], $template);
            }
        }

        return isset($templates[self::DEFAULT]) ? $templates : [self::DEFAULT => self::CLASSIC] + $templates;
    }

    public static function exists(mixed $key): bool
    {
        return is_string($key) && isset(self::all()[$key]);
    }

    public static function get(string $key): array
    {
        return self::all()[$key] ?? throw new InvalidArgumentException('Unknown public template.');
    }

    /** The template every visitor sees. */
    public static function active(): string
    {
        $key = Setting::valueFor(self::ACTIVE_KEY, self::DEFAULT);
        if (self::exists($key)) {
            return $key;
        }
        // One warning per hour for the same broken value, not one per page view.
        if (Cache::add('public:template-warning:'.md5($key), true, 3600)) {
            Log::warning('Active public template is unavailable; using Classic.', ['template' => mb_substr($key, 0, 60)]);
        }

        return self::DEFAULT;
    }

    /** The template to render for this request, including an authorized preview. */
    public static function current(): string
    {
        return self::previewing()['template'] ?? self::active();
    }

    public static function previous(): ?string
    {
        $key = Setting::valueFor(self::PREVIOUS_KEY);

        return self::exists($key) && $key !== self::active() ? $key : null;
    }

    /** Template view with a Classic fallback, so an incomplete template cannot cause a 500. */
    public static function view(string $name, ?string $template = null): string
    {
        $view = self::get($template ?? self::current())['views'].'.'.$name;

        return View::exists($view) ? $view : self::CLASSIC['views'].'.'.$name;
    }

    public static function colors(): array
    {
        return self::previewing()['colors'] ?? PublicTheme::resolve(self::current());
    }

    public static function activate(string $key, array $colors): void
    {
        self::get($key);
        $active = self::active();
        DB::transaction(function () use ($key, $colors, $active) {
            PublicTheme::save($colors, $key);
            if ($key !== $active) {
                Setting::putValue(self::PREVIOUS_KEY, $active);
                Setting::putValue(self::ACTIVE_KEY, $key);
            }
        });
        // Drop anything a concurrent request cached before the transaction committed.
        Setting::forgetValues();
    }

    /** Preview is scoped to one Superadmin session; the public setting is never touched. */
    public static function startPreview(string $key, array $colors): void
    {
        self::get($key);
        session([self::PREVIEW_SESSION => ['template' => $key, 'colors' => $colors, 'expires' => now()->addMinutes(self::PREVIEW_MINUTES)->timestamp]]);
    }

    public static function stopPreview(): void
    {
        session()->forget(self::PREVIEW_SESSION);
    }

    /** Validated preview from the session, or null. Access is checked on every request. */
    public static function sessionPreview(Request $request): ?array
    {
        if (! $request->hasSession() || ! is_array($preview = $request->session()->get(self::PREVIEW_SESSION))) {
            return null;
        }
        $defaults = PublicTheme::defaults();
        $colors = $preview['colors'] ?? null;
        if ($request->user()?->role !== 'superadmin' || ($preview['expires'] ?? 0) < now()->timestamp || ! self::exists($preview['template'] ?? null)
            || ! is_array($colors) || array_diff_key($defaults, array_filter($colors, PublicTheme::valid(...)))) {
            $request->session()->forget(self::PREVIEW_SESSION);

            return null;
        }

        return ['template' => $preview['template'], 'colors' => array_intersect_key($colors, $defaults)];
    }

    /** Set by ApplyTemplatePreview for the current request only. */
    public static function previewing(): ?array
    {
        return request()->attributes->get(self::PREVIEW_SESSION);
    }
}
