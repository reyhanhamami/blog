@extends('admin.layout')
@section('title', 'Preview Template')
@section('content')
{{-- The page renders at the chosen device width and is scaled down to fit the CMS column. --}}
<div x-data="{ width: 1440, available: 1440, get scale() { return Math.min(1, this.available / this.width) } }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><h1 class="text-2xl font-bold">Preview {{ $template['name'] }}</h1><p class="mt-1 text-sm text-slate-500">Preview Mode: hanya sesi Anda yang melihat tampilan ini. Website publik belum berubah.</p></div>
        <form method="post" action="{{ route('admin.settings.templates.preview.stop') }}">@csrf<button class="btn-primary">Akhiri preview</button></form>
    </div>
    <div class="mt-5 flex flex-wrap items-center gap-2" role="group" aria-label="Ukuran layar">
        @foreach([1440 => 'Desktop', 768 => 'Tablet', 390 => 'Mobile'] as $width => $label)
            <button type="button" class="btn-secondary" @click="width = @js($width)" :aria-pressed="(width === @js($width)).toString()" :class="width === @js($width) && 'ring-2 ring-indigo-500'">{{ $label }}</button>
        @endforeach
        <a class="btn-secondary" href="{{ route('home') }}" target="_blank" rel="noopener">Buka halaman penuh ↗</a>
    </div>
    <nav class="mt-4 flex flex-wrap gap-4 text-sm text-indigo-700" aria-label="Halaman preview">
        @foreach(['home' => 'Homepage', 'search' => 'Artikel', 'categories.index' => 'Kategori', 'topics.index' => 'Topik', 'paths.index' => 'Belajar', 'courses.index' => 'Kelas', 'videos.index' => 'Video'] as $name => $label)
            <a href="{{ route($name) }}" target="template-preview" class="underline">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-200 p-3"><div class="overflow-hidden" style="height: 78vh" x-init="const observer = new ResizeObserver(([entry]) => available = entry.contentRect.width); observer.observe($el)">
        <iframe name="template-preview" src="{{ route('home') }}" title="Preview {{ $template['name'] }}" class="block max-w-none rounded-lg bg-white" style="width: 1440px; height: 78vh; border: 0; transform-origin: 0 0" :style="{ width: `${width}px`, height: `${78 / scale}vh`, transform: `translateX(${(available - width * scale) / 2}px) scale(${scale})` }"></iframe>
    </div></div>
</div>
@endsection
