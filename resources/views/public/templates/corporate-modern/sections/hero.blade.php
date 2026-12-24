@php
    $primary = $sections['hero']['cta_label'] ? [$sections['hero']['cta_label'], $sections['hero']['cta_url']] : ['Jelajahi Artikel', route('search', ['type' => 'articles'], false)];
    $secondary = $sections['hero']['cta2_label'] ? [$sections['hero']['cta2_label'], $sections['hero']['cta2_url']] : ['Jalur Belajar', route('paths.index', [], false)];
    $focus = isset(\App\Support\HomeSections::FOCUS[$sections['hero']['image_focus']]) ? $sections['hero']['image_focus'] : 'center';
    $fit = $sections['hero']['image_fit'] === 'contain' ? 'contain' : 'cover';
@endphp
<section class="cm-hero">
    <div class="cm-hero-copy">
        <p class="cm-badge">{{ $hero['eyebrow'] }}</p>
        <h1>{{ $hero['heading_line_1'] }} {{ $hero['heading_line_2'] }} <em>{{ $hero['heading_highlight'] }}</em></h1>
        @if($hero['description'])<p class="cm-hero-description">{{ $hero['description'] }}</p>@endif
        <div class="cm-actions">
            @include('public.templates.corporate-modern.partials.link', ['label' => $primary[0], 'url' => $primary[1], 'class' => 'cm-button'])
            @include('public.templates.corporate-modern.partials.link', ['label' => $secondary[0], 'url' => $secondary[1], 'class' => 'cm-button is-outline', 'arrow' => true])
        </div>
        @isset($sections['benefits'])
            <ul class="cm-benefits">@foreach($sections['benefits']['items'] as $benefit)<li>@include('public.shared.icon', ['icon' => $benefit['icon']])<div><strong>{{ $benefit['text'] }}</strong>@if($benefit['description'])<span>{{ $benefit['description'] }}</span>@endif</div></li>@endforeach</ul>
        @endisset
    </div>
    <div class="cm-hero-visual{{ $hero['image_url'] && $fit === 'contain' ? ' is-contain' : '' }}">
        <div class="cm-hero-frame">
            @if($hero['image_url'])
                <img {{ \App\Support\PublicImage::sources($hero['image_url'], '(max-width: 900px) 100vw, 50vw') }} alt="{{ $hero['image_alt'] }}" {{ \App\Support\PublicImage::dimensions($hero['image_url'], 1000, 800) }} style="object-position: {{ $focus }}" loading="eager" fetchpriority="high">
            @endif
            <span class="cm-hero-crescent" aria-hidden="true"></span><span class="cm-hero-ring" aria-hidden="true"></span><span class="cm-hero-band" aria-hidden="true"></span>
        </div>
        <span class="cm-hero-dot" aria-hidden="true"></span><span class="cm-dots" aria-hidden="true"></span>
    </div>
</section>
