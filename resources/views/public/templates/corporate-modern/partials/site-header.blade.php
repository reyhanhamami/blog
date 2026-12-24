<header class="public-site-header cm-header" x-data="{ open: false }" @keydown.escape.window="open = false" x-effect="document.body.style.overflow = open ? 'hidden' : ''">
    <div class="cm-container cm-header-inner">
        @include('public.templates.corporate-modern.partials.brand', ['loading' => 'eager', 'brandLogo' => $logoUrl, 'brandIsImage' => $customLogo])
        <nav class="cm-nav" aria-label="Navigasi utama">
            @foreach($headerLinks as $link)
                @php $isInternal = str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//'); $active = \App\Support\PublicNavigation::isActive($link->url); @endphp
                <a href="{{ $link->url }}" @if($isInternal) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif class="{{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>{{ $link->label }}</a>
            @endforeach
        </nav>
        <div class="public-header-actions cm-header-actions">
            <a wire:navigate href="{{ route('search') }}" class="cm-search-link" aria-label="Cari artikel dan topik" @if(request()->routeIs('search')) aria-current="page" @endif><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg></a>
            @foreach($headerCtas as $cta)@include('public.shared.cta-link', ['cta' => $cta, 'class' => 'cm-button cm-header-cta is-'.$cta['style']])@endforeach
            @include('public.shared.account-menu', ['loginIcon' => true])
        </div>
        <button type="button" class="public-menu-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-controls="public-mobile-menu" :aria-label="open ? 'Tutup navigasi' : 'Buka navigasi'"><span></span><span></span><span></span></button>
    </div>
    @include('public.shared.mobile-menu')
</header>
