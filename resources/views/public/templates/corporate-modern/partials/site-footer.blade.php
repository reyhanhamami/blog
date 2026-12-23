@php
    // Articles link to #footer-newsletter-title, so only the homepage may hide the newsletter.
    $showNewsletter = ! isset($sections) || isset($sections['newsletter']);
    $footerTagline = \App\Models\Setting::valueFor('tagline');
@endphp
<footer class="public-site-footer cm-footer">
    @if($showNewsletter)
    <section class="public-footer-newsletter cm-newsletter" aria-labelledby="footer-newsletter-title">
        <div class="cm-container cm-newsletter-inner">
            <div><h2 id="footer-newsletter-title">Dapatkan kabar terbaru</h2><p>Artikel, panduan, dan materi belajar baru langsung ke email Anda.</p></div>
            <div class="cm-newsletter-form"><livewire:newsletter-form /></div>
        </div>
    </section>
    @endif
    <div class="cm-container cm-footer-inner">
        <div class="cm-footer-intro">
            @include('public.templates.corporate-modern.partials.brand', ['loading' => 'lazy'])
            @if($footerTagline)<p>{{ $footerTagline }}</p>@endif
            @if($socialLinks->isNotEmpty())
                <div class="cm-social" aria-label="Media sosial {{ $siteName }}">@foreach($socialLinks as $label => $url)<a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}" title="{{ $label }}">@include('public.shared.icon', ['icon' => $label])</a>@endforeach</div>
            @endif
        </div>
        <nav aria-label="Navigasi footer"><strong>Navigasi</strong>
            @foreach($headerLinks as $link)<a href="{{ $link->url }}" @if(str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//')) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>{{ $link->label }}</a>@endforeach
        </nav>
        <nav aria-label="Informasi"><strong>Informasi</strong>
            @foreach($footerLinks as $link)<a href="{{ $link->url }}" @if(str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//')) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>{{ $link->label }}</a>@endforeach
            <a wire:navigate href="{{ route('categories.index') }}">Kategori</a>
            <a wire:navigate href="{{ route('search') }}">Cari artikel</a>
        </nav>
        @if($contactItems || $contactCompany || $contactUrl)
        <div class="cm-footer-contact"><strong>Kontak</strong>
            @if($contactCompany)<p>{{ $contactCompany }}</p>@endif
            @if($contactItems)@include('public.shared.contact-list')@endif
            @if($contactUrl)<a href="{{ $contactUrl }}" class="cm-text-link" @if(! $contactIsExternal) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>Hubungi Kami <span aria-hidden="true">→</span></a>@endif
        </div>
        @endif
    </div>
    <div class="cm-copyright"><p class="cm-container">© {{ date('Y') }} {{ $contactCompany ?: $siteName }}. Hak cipta dilindungi.</p></div>
</footer>
