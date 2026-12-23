@php
    $primary = $sections['hero']['cta_label'] ? [$sections['hero']['cta_label'], $sections['hero']['cta_url']] : ['Jelajahi Artikel', route('search', ['type' => 'articles'], false)];
    $secondary = $sections['hero']['cta2_label'] ? [$sections['hero']['cta2_label'], $sections['hero']['cta2_url']] : ['Jalur Belajar', route('paths.index', [], false)];
@endphp
<section class="cm-hero">
    <div class="cm-container cm-hero-grid">
        <div class="cm-hero-copy">
            <p class="cm-badge">{{ $hero['eyebrow'] }}</p>
            <h1>{{ $hero['heading_line_1'] }} {{ $hero['heading_line_2'] }} <em>{{ $hero['heading_highlight'] }}</em></h1>
            @if($hero['description'])<p class="cm-hero-description">{{ $hero['description'] }}</p>@endif
            <div class="cm-actions">
                @include('public.templates.corporate-modern.partials.link', ['label' => $primary[0], 'url' => $primary[1], 'class' => 'cm-button', 'arrow' => true])
                @include('public.templates.corporate-modern.partials.link', ['label' => $secondary[0], 'url' => $secondary[1], 'class' => 'cm-button is-outline'])
            </div>
            @isset($sections['benefits'])
                <ul class="cm-benefits">@foreach($sections['benefits']['items'] as $benefit)<li><span>@include('public.shared.icon', ['icon' => $benefit['icon']])</span>{{ $benefit['text'] }}</li>@endforeach</ul>
            @endisset
        </div>
        <div class="cm-hero-visual">
            <span class="cm-hero-disc" aria-hidden="true"></span><span class="cm-hero-ring" aria-hidden="true"></span><span class="cm-hero-dot" aria-hidden="true"></span>
            @if($hero['image_url'])
                <img {{ \App\Support\PublicImage::sources($hero['image_url'], '(max-width: 900px) 92vw, 560px') }} alt="{{ $hero['image_alt'] }}" {{ \App\Support\PublicImage::dimensions($hero['image_url'], 1000, 800) }} loading="eager" fetchpriority="high">
            @else
                <div class="cm-hero-fallback" aria-hidden="true">{{ $hero['heading_highlight'] }}</div>
            @endif
        </div>
    </div>
</section>
