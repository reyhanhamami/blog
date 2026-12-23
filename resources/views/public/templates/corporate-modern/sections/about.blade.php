<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-about-title">
    <div class="cm-container cm-about {{ $section['image'] ? '' : 'has-no-image' }}">
        @if($section['image'])<div class="cm-about-media"><img {{ \App\Support\PublicImage::sources($section['image'], '(max-width: 900px) 92vw, 560px') }} alt="{{ $section['image_alt'] }}" {{ \App\Support\PublicImage::dimensions($section['image'], 1000, 800) }} loading="lazy" decoding="async"><span class="cm-dots" aria-hidden="true"></span><span class="cm-about-disc" aria-hidden="true"></span></div>@endif
        <div class="cm-about-copy">
            @if($section['eyebrow'])<p class="cm-eyebrow">{{ $section['eyebrow'] }}</p>@endif
            <h2 id="cm-about-title">{{ $section['heading'] }}</h2>
            @if($section['description'])<p class="cm-about-text">{{ $section['description'] }}</p>@endif
            @if($statisticsInAbout)@include('public.templates.corporate-modern.partials.statistics', ['items' => $sections['statistics']['items']])@endif
            @if($section['cta_label'])@include('public.templates.corporate-modern.partials.link', ['label' => $section['cta_label'], 'url' => $section['cta_url'], 'class' => 'cm-button'])@endif
        </div>
    </div>
</section>
