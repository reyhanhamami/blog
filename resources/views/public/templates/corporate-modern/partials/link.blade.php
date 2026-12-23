{{-- CMS link: internal paths use Livewire navigation, external URLs open in a new tab. --}}
<a href="{{ $url }}" class="{{ $class }}" @if(str_starts_with($url, '/')) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>{{ $label }}@if($arrow ?? false) <span aria-hidden="true">→</span>@endif</a>
