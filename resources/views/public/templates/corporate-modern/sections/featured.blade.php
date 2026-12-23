@if($featuredPosts->isNotEmpty())
<section class="cm-section is-{{ $section['background'] }}" data-featured-carousel role="region" aria-roledescription="carousel" aria-labelledby="cm-featured-title">
    <div class="cm-container">
        <div class="cm-section-heading">
            <div><h2 id="cm-featured-title">{{ $section['heading'] }}</h2>@if($section['description'])<p>{{ $section['description'] }}</p>@endif</div>
            @if($featuredPosts->count() > 1)<div class="cm-carousel-controls"><button type="button" data-featured-toggle aria-label="Jeda pergantian artikel otomatis" aria-pressed="false" hidden><span aria-hidden="true">Ⅱ</span></button><button type="button" data-featured-prev aria-label="Artikel unggulan sebelumnya">←</button><button type="button" data-featured-next aria-label="Artikel unggulan berikutnya">→</button></div>@endif
        </div>
        <div class="featured-slider" data-featured-swiper>
            <div class="swiper-wrapper">
                @foreach($featuredPosts as $post)
                    @php $image = $post->featured_image ?: $defaultImage; @endphp
                    <div class="swiper-slide" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ $featuredPosts->count() }}">
                        <article class="cm-featured">
                            <div class="cm-featured-media">@if($image)<img {{ \App\Support\PublicImage::sources($image, '(max-width: 900px) 92vw, 620px') }} alt="{{ $post->featured_image_alt ?: $post->title }}" width="960" height="600" loading="lazy" decoding="async">@else<div class="cm-media-fallback" aria-hidden="true">{{ $post->category?->name ?? 'Artikel' }}</div>@endif</div>
                            <div class="cm-featured-copy">
                                <p class="cm-meta"><span class="cm-badge">{{ $post->category?->name ?? ucfirst($post->content_type) }}</span><time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->locale('id')->translatedFormat('j F Y') }}</time></p>
                                <h3><a wire:navigate href="{{ route('post.show', $post->slug) }}">{{ $post->title }}</a></h3>
                                @if($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
                                <a wire:navigate href="{{ route('post.show', $post->slug) }}" class="cm-button" aria-label="Baca selengkapnya: {{ $post->title }}">Baca selengkapnya</a>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif
