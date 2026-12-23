<a wire:navigate href="{{ route('home') }}" class="public-brand cm-brand{{ $customLogo ? ' public-brand-custom' : '' }}" aria-label="{{ $siteName }}, beranda">
    <span class="public-brand-mark {{ $customLogo ? 'public-brand-mark-custom' : 'public-brand-mark-default' }}"><img {{ \App\Support\PublicImage::sources($logoUrl, '120px', 320) }} alt="{{ $customLogo ? $siteName : '' }}" {{ \App\Support\PublicImage::dimensions($logoUrl) }} loading="{{ $loading }}"></span>
    @unless($customLogo)<strong class="cm-brand-name">{{ $siteName }}</strong>@endunless
</a>
