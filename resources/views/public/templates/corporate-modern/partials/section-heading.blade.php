<div class="cm-section-heading">
    <div><h2 id="cm-{{ $id }}-title">@if(($accent ?? false) && str_contains($section['heading'], ' ')){{ \Illuminate\Support\Str::beforeLast($section['heading'], ' ') }} <em>{{ \Illuminate\Support\Str::afterLast($section['heading'], ' ') }}</em>@else{{ $section['heading'] }}@endif</h2>@if($section['description'])<p>{{ $section['description'] }}</p>@endif</div>
    @isset($url)<a wire:navigate href="{{ $url }}" class="cm-text-link">{{ $section['cta_label'] }} <span aria-hidden="true">→</span></a>@endisset
</div>
