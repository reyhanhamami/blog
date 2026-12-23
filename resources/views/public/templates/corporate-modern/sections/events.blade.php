<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-events-title">
    <div class="cm-container">
        @include('public.templates.corporate-modern.partials.section-heading', ['id' => 'events'])
        <div class="cm-events">
            @foreach($section['items'] as $event)
                <article class="cm-event">
                    <time class="cm-event-date" datetime="{{ $event['date'] }}"><strong>{{ $event['day']->format('d') }}</strong><span>{{ $event['day']->locale('id')->translatedFormat('M Y') }}</span></time>
                    <div class="cm-event-body">
                        @if($event['category'])<span class="cm-badge">{{ $event['category'] }}</span>@endif
                        <h3>{{ $event['title'] }}</h3>
                        @if($event['description'])<p>{{ $event['description'] }}</p>@endif
                        @if($event['location'] || $event['time'])<ul class="cm-event-meta">@if($event['location'])<li>@include('public.shared.icon', ['icon' => 'pin']){{ $event['location'] }}</li>@endif @if($event['time'])<li>@include('public.shared.icon', ['icon' => 'clock']){{ $event['time'] }}</li>@endif</ul>@endif
                        @if($event['cta_url'])@include('public.templates.corporate-modern.partials.link', ['label' => $event['cta_label'] ?: 'Lihat detail', 'url' => $event['cta_url'], 'class' => 'cm-text-link', 'arrow' => true])@endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
