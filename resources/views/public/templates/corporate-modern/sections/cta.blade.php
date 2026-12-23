<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-cta-title">
    <div class="cm-container"><div class="cm-cta">
        <span class="cm-cta-icon">@include('public.shared.icon', ['icon' => $section['icon']])</span>
        <div><h2 id="cm-cta-title">{{ $section['heading'] }}</h2>@if($section['description'])<p>{{ $section['description'] }}</p>@endif</div>
        @if($section['cta_label'])@include('public.templates.corporate-modern.partials.link', ['label' => $section['cta_label'], 'url' => $section['cta_url'], 'class' => 'cm-button', 'arrow' => true])@endif
    </div></div>
</section>
