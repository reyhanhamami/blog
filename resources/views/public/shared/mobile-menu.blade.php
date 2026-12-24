<nav id="public-mobile-menu" class="public-mobile-menu" x-show="open" x-cloak aria-label="Navigasi seluler">
    @foreach($headerLinks as $link)
        @php $isInternal = str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//'); $active = \App\Support\PublicNavigation::isActive($link->url); @endphp
        <a href="{{ $link->url }}" @if($isInternal) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif @click="open = false" class="{{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>{{ $link->label }}</a>
    @endforeach
    <div class="public-mobile-divider" aria-hidden="true"></div>
    <a wire:navigate href="{{ route('search') }}" @click="open = false">Cari artikel</a>
    @foreach($headerCtas as $cta)<a href="{{ $cta['url'] }}" @if($cta['new_tab']) target="_blank" rel="noopener noreferrer" @elseif($cta['navigate']) wire:navigate @endif @click="open = false">{{ $cta['label'] }}</a>@endforeach
    @auth
        <a wire:navigate href="{{ route('reader.account') }}" @click="open = false">Akun</a>
        <a wire:navigate href="{{ route('reader.account') }}#bookmarks" @click="open = false">Bookmark</a>
        <a wire:navigate href="{{ route('reader.account') }}#learning" @click="open = false">Lanjutkan Belajar</a>
        @can('cms.access')<a href="{{ route('admin.dashboard') }}" @click="open = false">Masuk ke CMS</a>@endcan
        <form method="post" action="{{ route('reader.logout') }}">@csrf<button type="submit">Keluar</button></form>
    @else
        <a wire:navigate href="{{ route('login') }}" @click="open = false">Masuk</a>
    @endauth
</nav>
