{{-- With few articles everything may already be in the featured section. --}}
@if($latestPosts->isNotEmpty() || $featuredPosts->isEmpty())
<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-latest-title">
    <div class="cm-container">
        @include('public.templates.corporate-modern.partials.section-heading', ['id' => 'latest', 'accent' => true, 'url' => route('search', ['type' => 'articles'])])
        @if($latestPosts->isNotEmpty())
        <div class="cm-grid">
            @foreach($latestPosts->take(3) as $post)
                @php $image = $post->featured_image ?: $defaultImage; @endphp
                <article class="cm-card">
                    <a wire:navigate href="{{ route('post.show', $post->slug) }}" class="cm-card-media" tabindex="-1" aria-hidden="true"><span class="cm-card-badge">{{ $post->category?->name ?? ucfirst($post->content_type) }}</span>@if($image)<img {{ \App\Support\PublicImage::sources($image, '(max-width: 620px) 92vw, (max-width: 1000px) 46vw, 380px', 960) }} alt="" width="640" height="400" loading="lazy" decoding="async">@else<span class="cm-media-fallback">{{ \App\Models\Setting::valueFor('site_name', 'Besofton Insights') }}</span>@endif</a>
                    <div class="cm-card-body">
                        <p class="cm-meta">@include('public.shared.icon', ['icon' => 'calendar'])<span class="sr-only">{{ $post->category?->name }}, terbit</span><time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->locale('id')->translatedFormat('j F Y') }}</time></p>
                        <h3><a wire:navigate href="{{ route('post.show', $post->slug) }}">{{ $post->title }}</a></h3>
                        @if($post->excerpt)<p class="cm-card-excerpt">{{ $post->excerpt }}</p>@endif
                        <a wire:navigate href="{{ route('post.show', $post->slug) }}" class="cm-text-link" aria-label="Baca selengkapnya: {{ $post->title }}">Baca selengkapnya <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            @endforeach
        </div>
        @else<p class="cm-empty">Artikel terbaru sedang disiapkan.</p>@endif
    </div>
</section>
@endif
