<header class="public-site-header{{ $headerCtas ? ' has-header-cta' : '' }}" x-data="{ open: false }" @keydown.escape.window="open = false" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div class="public-header-inner">
        <a wire:navigate href="{{ route('home') }}" class="public-brand{{ $customLogo ? ' public-brand-custom' : '' }}" aria-label="{{ \App\Support\Branding::name('Besofton Insights') }}, beranda">
            <span class="public-brand-mark {{ $customLogo ? 'public-brand-mark-custom' : 'public-brand-mark-default' }}"><img {{ \App\Support\PublicImage::sources($logoUrl, '120px', 320) }} alt="{{ $brandName }}" {{ \App\Support\PublicImage::dimensions($logoUrl) }}></span>
            @unless($customLogo)<span class="public-brand-text"><strong>{{ \App\Support\Branding::name('BESOFTON') }}</strong><small>{{ \App\Support\Branding::tagline('MITRA PERTUMBUHAN DIGITAL CERDAS') }}</small></span>@endunless
        </a>
        <nav class="public-desktop-nav" aria-label="Navigasi utama">
            @foreach($headerLinks as $link)
                @php $isInternal = str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//'); $active = \App\Support\PublicNavigation::isActive($link->url); @endphp
                <a href="{{ $link->url }}" @if($isInternal) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif class="{{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>{{ $link->label }}</a>
            @endforeach
        </nav>
        <div class="public-header-actions">
            <a wire:navigate href="{{ route('search') }}" class="public-search-link {{ request()->routeIs('search') ? 'is-active' : '' }}" aria-label="Cari artikel dan topik" @if(request()->routeIs('search')) aria-current="page" @endif>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg><span>Cari</span>
            </a>
            @foreach($headerCtas as $cta)@include('public.shared.cta-link', ['cta' => $cta, 'class' => 'public-header-cta is-'.$cta['style']])@endforeach
            @include('public.shared.account-menu')
        </div>
        <button type="button" class="public-menu-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-controls="public-mobile-menu" :aria-label="open ? 'Tutup navigasi' : 'Buka navigasi'"><span></span><span></span><span></span></button>
    </div>
    @include('public.shared.mobile-menu')
</header>
