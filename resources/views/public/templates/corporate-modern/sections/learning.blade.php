@if($learningPaths->isNotEmpty())
<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-learning-title">
    <div class="cm-container">
        @include('public.templates.corporate-modern.partials.section-heading', ['id' => 'learning', 'url' => route('paths.index')])
        <div class="cm-grid">@foreach($learningPaths as $item)<article class="cm-card"><div class="cm-card-body"><p class="cm-meta"><span class="cm-badge">Jalur belajar</span><span>{{ $item->items_count }} materi</span></p><h3><a wire:navigate href="{{ route('path.show', $item) }}">{{ $item->title }}</a></h3>@if($item->description)<p class="cm-card-excerpt">{{ $item->description }}</p>@endif<a wire:navigate href="{{ route('path.show', $item) }}" class="cm-text-link" aria-label="Mulai belajar: {{ $item->title }}">Mulai belajar <span aria-hidden="true">→</span></a></div></article>@endforeach</div>
    </div>
</section>
@endif
