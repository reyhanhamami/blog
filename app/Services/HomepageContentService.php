<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Course;
use App\Models\LearningPath;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Video;
use App\Support\HomeHeroSettings;
use App\Support\HomeSections;
use App\Support\PublicTemplate;

class HomepageContentService
{
    public function content(): array
    {
        $publicPosts = fn () => Post::published()->where('noindex', false)
            ->with('category');

        $featuredPosts = $publicPosts()->where('is_featured', true)
            ->orderByDesc('published_at')->limit(3)->get();

        if ($featuredPosts->isEmpty()) {
            $featuredPosts = $publicPosts()->orderByDesc('published_at')->limit(1)->get();
        }

        $primaryPost = $featuredPosts->first();
        $latestPosts = $publicPosts()
            ->when($featuredPosts->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $featuredPosts->modelKeys()))
            ->orderByDesc('published_at')->limit(4)->get();

        $popularCategories = Category::query()->where('is_active', true)
            ->whereHas('posts', fn ($query) => $query->published()->where('noindex', false))
            ->withCount(['posts as published_posts_count' => fn ($query) => $query->published()->where('noindex', false)])
            ->orderByDesc('published_posts_count')->orderBy('sort_order')->limit(6)->get();

        $heroTagline = Setting::valueFor('tagline', 'Artikel, tutorial, dan strategi digital untuk membantu bisnis Anda tumbuh lebih cepat.');
        $defaultImage = Setting::valueFor('default_og_image');
        $hero = HomeHeroSettings::content();

        // Learning content is queried only when the active template shows that section.
        $sections = HomeSections::forPage(PublicTemplate::current());
        $learningPaths = isset($sections['learning']) ? LearningPath::where('status', 'published')->withCount('items')->latest()->limit(3)->get() : collect();
        $courses = isset($sections['courses']) ? Course::where('status', 'published')->withCount('modules')->latest()->limit(3)->get() : collect();
        $videos = isset($sections['videos']) ? Video::published()->latest('published_at')->limit(3)->get() : collect();

        return compact('featuredPosts', 'primaryPost', 'latestPosts', 'popularCategories', 'heroTagline', 'defaultImage', 'hero', 'sections', 'learningPaths', 'courses', 'videos');
    }
}
