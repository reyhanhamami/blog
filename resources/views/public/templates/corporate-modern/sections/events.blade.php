<section class="cm-section is-{{ $section['background'] }}" aria-labelledby="cm-events-title">
    <div class="cm-container">
        @include('public.templates.corporate-modern.partials.section-heading', ['id' => 'events'])
        <div class="cm-events">
            @foreach($section['items'] as $event)
                <article class="cm-event">
                    <time class="cm-event-date" datetime="{{ $event['date'] }}"><strong>{{ $event['day']->format('d') }}</strong><span>{{ $event['day']->locale('id')->translatedFormat('M') }}</span><span>{{ $event['day']->format('Y') }}</span></time>
                    <div class="cm-event-body">
                        @if($event['category'])<span class="cm-badge">{{ $event['category'] }}</span>@endif
                        <h3>{{ $event['title'] }}</h3>
                        @if($event['description'])<p>{{ $event['description'] }}</p>@endif
                    </div>
                    @if($event['location'] || $event['time'] || $event['cta_url'])
                    <div class="cm-event-aside">
                        @if($event['location'])<p>@include('public.shared.icon', ['icon' => 'pin']){{ $event['location'] }}</p>@endif
                        @if($event['time'])<p>@include('public.shared.icon', ['icon' => 'clock']){{ $event['time'] }}</p>@endif
                        @if($event['cta_url'])@include('public.templates.corporate-modern.partials.link', ['label' => $event['cta_label'] ?: 'Selengkapnya', 'url' => $event['cta_url'], 'class' => 'cm-button is-outline is-small'])@endif
                    </div>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
