<div class="cm-section-heading">
    <div><h2 id="cm-{{ $id }}-title">{{ $section['heading'] }}</h2>@if($section['description'])<p>{{ $section['description'] }}</p>@endif</div>
    @isset($url)<a wire:navigate href="{{ $url }}" class="cm-text-link">{{ $section['cta_label'] }} <span aria-hidden="true">→</span></a>@endisset
</div>
