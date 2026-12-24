@php $brandLabel = \App\Support\Branding::name($siteName); @endphp
<a wire:navigate href="{{ route('home') }}" class="public-brand cm-brand{{ $brandIsImage ? ' public-brand-custom' : '' }}" aria-label="{{ $brandLabel }}, beranda">
    <span class="public-brand-mark {{ $brandIsImage ? 'public-brand-mark-custom' : 'public-brand-mark-default' }}"><img {{ \App\Support\PublicImage::sources($brandLogo, '120px', 320) }} alt="{{ $brandIsImage ? $brandLabel : '' }}" {{ \App\Support\PublicImage::dimensions($brandLogo) }} loading="{{ $loading }}"></span>
    @unless($brandIsImage)<strong class="cm-brand-name">{{ $brandLabel }}</strong>@endunless
</a>
