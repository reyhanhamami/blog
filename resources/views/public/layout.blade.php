@php
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;

$siteName = \App\Support\Branding::siteName();
$seoSiteName = \App\Support\SeoSettings::siteName();
$templateKey = \App\Support\PublicTemplate::current();
$template = \App\Support\PublicTemplate::get($templateKey);
$templatePreview = \App\Support\PublicTemplate::previewing();
$publicTheme = \App\Support\PublicTemplate::colors();
$customLogo = \App\Support\Branding::hasCustomLogo();
$logoUrl = $customLogo ? \App\Support\Branding::logoUrl() : \App\Support\Branding::defaultMarkUrl();
$contactCompany = Setting::valueFor('contact_company');
$showContact = \App\Support\FooterSettings::shows('contact');
$contactItems = \App\Support\ContactSettings::items();
$headerLinks = Menu::links('header')->filter(fn ($link) => $link->parent_id === null && $link->url !== '/cari')->values();
if ($headerLinks->isEmpty()) {
    $headerLinks = \App\Support\PublicNavigation::fallback();
}
$footerLinks = Menu::links('footer');
$contactUrl = Setting::valueFor('contact_url');
if (! $contactUrl && Page::where('slug', 'contact')->where('is_published', true)->exists()) {
    $contactUrl = route('page.contact');
}
$contactIsExternal = $contactUrl && preg_match('~^https?://~i', $contactUrl);
if ($contactUrl && ! $contactIsExternal && ! str_starts_with($contactUrl, '/')) {
    $contactUrl = '';
}
$footer = \App\Support\FooterSettings::class;
$socialLinks = $footer::shows('social') ? \App\Support\SocialLinks::visible() : [];
$headerCtas = \App\Support\HeaderCta::visible($templateKey, $contactUrl);
$footerCustomLogo = $customLogo || \App\Support\Branding::footerLogoUrl();
$footerLogoUrl = \App\Support\Branding::footerLogoUrl() ?? $logoUrl;
$brandName = \App\Support\Branding::name('Besofton');
$resolvedTitle = trim($__env->yieldContent('seo_title', $seoSiteName.' '.\App\Support\SeoSettings::separator().' Artikel dan tutorial teknologi'));
$resolvedDescription = trim($__env->yieldContent('seo_description', \App\Support\SeoSettings::description()));
$canonicalUrl = \App\Support\PublicSeo::canonical($__env->yieldContent('canonical', url()->current()));
$socialTitle = trim($__env->yieldContent('og_title')) ?: $resolvedTitle;
$socialDescription = trim($__env->yieldContent('og_description')) ?: $resolvedDescription;
$socialImage = \App\Support\PublicSeo::image(trim($__env->yieldContent('og_image')) ?: Setting::valueFor('default_og_image'));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="{{ $publicTheme['header-bg'] }}">
    <title>{{ $resolvedTitle }}</title>
    <meta name="description" content="{{ $resolvedDescription }}">
    <meta name="robots" content="{{ config('app.env') === 'production' && ! $templatePreview ? trim($__env->yieldContent('robots', 'index,follow')) : 'noindex,nofollow' }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $seoSiteName }}" href="{{ route('feed') }}">
    <link rel="icon" href="{{ \App\Support\Branding::faviconUrl() }}">
    @if(Setting::valueFor('google_verification'))<meta name="google-site-verification" content="{{ Setting::valueFor('google_verification') }}">@endif
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $socialTitle }}">
    <meta property="og:description" content="{{ $socialDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $seoSiteName }}">
    <meta name="twitter:card" content="{{ $socialImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $socialTitle }}">
    <meta name="twitter:description" content="{{ $socialDescription }}">
    @if($socialImage)<meta property="og:image" content="{{ $socialImage }}"><meta name="twitter:image" content="{{ $socialImage }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $template['font'] }}">
    @vite($template['assets'])
    @php $siteSchema = ['@context' => 'https://schema.org', '@graph' => [['@type' => 'Organization', 'name' => $seoSiteName, 'url' => route('home')], ['@type' => 'WebSite', 'name' => $seoSiteName, 'url' => route('home')]]]; @endphp
    <script type="application/ld+json">{!! json_encode($siteSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @livewireStyles
    @stack('head')
</head>
<body class="{{ trim('public-body public-app '.$template['body_class']) }}" style="{{ \App\Support\PublicTheme::style($publicTheme, $templateKey) }}">
    <div id="nav-progress" hidden aria-hidden="true"></div>
    @include(\App\Support\PublicTemplate::view('partials.site-header', $templateKey))
    <main class="public-main @yield('main_class')" wire:transition.navigate>
        @if(session('success'))<div data-toast hidden>{{ session('success') }}</div>@endif
        @yield('content')
    </main>
    @include(\App\Support\PublicTemplate::view('partials.site-footer', $templateKey))
    @includeWhen($templatePreview, 'public.shared.preview-banner')
    @livewireScripts
</body>
</html>
