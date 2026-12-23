@if($videos->isNotEmpty())
<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-videos-title">
    <div class="cm-container">
        @include('public.templates.corporate-modern.partials.section-heading', ['id' => 'videos', 'url' => route('videos.index')])
        <div class="cm-grid">@foreach($videos as $item)<article class="cm-card"><div class="cm-card-media"><img src="https://i.ytimg.com/vi/{{ $item->youtube_id }}/hqdefault.jpg" alt="" width="640" height="400" loading="lazy" decoding="async"></div><div class="cm-card-body"><p class="cm-meta"><span class="cm-badge">Video</span><time datetime="{{ $item->published_at?->toDateString() }}">{{ $item->published_at?->locale('id')->translatedFormat('j F Y') }}</time></p><h3><a wire:navigate href="{{ route('video.show', $item) }}">{{ $item->title }}</a></h3>@if($item->description)<p class="cm-card-excerpt">{{ $item->description }}</p>@endif<a wire:navigate href="{{ route('video.show', $item) }}" class="cm-text-link" aria-label="Tonton video: {{ $item->title }}">Tonton video <span aria-hidden="true">→</span></a></div></article>@endforeach</div>
    </div>
</section>
@endif
