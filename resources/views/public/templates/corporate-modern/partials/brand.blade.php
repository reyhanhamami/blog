@php $brandLabel = \App\Support\Branding::name($siteName); @endphp
<a wire:navigate href="{{ route('home') }}" class="public-brand cm-brand{{ $brandIsImage ? ' public-brand-custom' : '' }}" aria-label="{{ $brandLabel }}, beranda">
    @include('public.shared.brand-mark', ['markUrl' => $brandLogo, 'markIsLogo' => $brandIsImage, 'markAlt' => $brandIsImage ? $brandLabel : '', 'loading' => $loading])
    @unless($brandIsImage)<strong class="cm-brand-name">{{ $brandLabel }}</strong>@endunless
</a>
