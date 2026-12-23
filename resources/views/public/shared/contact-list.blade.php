<ul class="public-contact-list">
    @foreach($contactItems as $contact)
        <li>@include('public.shared.icon', ['icon' => $contact['icon']])<span class="sr-only">{{ $contact['label'] }}:</span>@if($contact['url'])<a href="{{ $contact['url'] }}" @if($contact['external']) target="_blank" rel="noopener noreferrer" @endif>{{ $contact['text'] }}</a>@else<span>{{ $contact['text'] }}</span>@endif</li>
    @endforeach
</ul>
