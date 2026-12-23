@include('public.templates.corporate-modern.sections.hero')
@php $statisticsInAbout = isset($sections['about'], $sections['statistics']); @endphp
@foreach($sections as $sectionKey => $section)
    @continue(in_array($sectionKey, ['hero', 'benefits', 'newsletter'], true) || ($sectionKey === 'statistics' && $statisticsInAbout))
    @includeIf('public.templates.corporate-modern.sections.'.$sectionKey)
@endforeach
