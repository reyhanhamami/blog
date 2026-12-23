@if($courses->isNotEmpty())
<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-courses-title">
    <div class="cm-container">
        @include('public.templates.corporate-modern.partials.section-heading', ['id' => 'courses', 'url' => route('courses.index')])
        <div class="cm-grid">@foreach($courses as $item)<article class="cm-card"><div class="cm-card-body"><p class="cm-meta"><span class="cm-badge">Kelas</span><span>{{ $item->modules_count }} modul</span></p><h3><a wire:navigate href="{{ route('course.show', $item) }}">{{ $item->title }}</a></h3>@if($item->description)<p class="cm-card-excerpt">{{ $item->description }}</p>@endif<a wire:navigate href="{{ route('course.show', $item) }}" class="cm-text-link" aria-label="Lihat kelas: {{ $item->title }}">Lihat kelas <span aria-hidden="true">→</span></a></div></article>@endforeach</div>
    </div>
</section>
@endif
