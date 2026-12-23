@extends('public.layout')
@section('main_class', 'insights-home')
@section('seo_title', 'Besofton Insights | Ide, Panduan, dan Strategi Digital')
@section('seo_description', $heroTagline)
@section('canonical', route('home'))
@if($primaryPost && ($primaryPost->featured_image || $defaultImage))@section('og_image', $primaryPost->featured_image ?: $defaultImage)@endif
@if($featuredPosts->count() > 1 && isset($sections['featured']))
@push('head')
    @vite('resources/js/public-home.js')
@endpush
@endif
@section('content')
@include(\App\Support\PublicTemplate::view('pages.home'))
@endsection
