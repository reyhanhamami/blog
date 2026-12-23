@if($popularCategories->isNotEmpty())
<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-categories-title">
    <div class="cm-container">
        @include('public.templates.corporate-modern.partials.section-heading', ['id' => 'categories', 'url' => route('categories.index')])
        <div class="cm-category-grid">@foreach($popularCategories as $category)<a wire:navigate href="{{ route('category.show', $category) }}"><strong>{{ $category->name }}</strong><span>{{ $category->published_posts_count }} artikel</span></a>@endforeach</div>
    </div>
</section>
@endif
