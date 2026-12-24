@php
    // The homepage section setting hides the newsletter there; the footer setting hides it everywhere.
    $showNewsletter = $footer::shows('newsletter') && (! isset($sections) || isset($sections['newsletter']));
    $footerTagline = $footer::description(\App\Models\Setting::valueFor('tagline'));
@endphp
<footer class="public-site-footer cm-footer">
    @if($showNewsletter)
    <section class="public-footer-newsletter cm-newsletter" aria-labelledby="footer-newsletter-title">
        <div class="cm-container cm-newsletter-inner">
            <div><h2 id="footer-newsletter-title">{{ \App\Support\NewsletterSettings::text('heading', 'Dapatkan kabar terbaru') }}</h2><p>{{ \App\Support\NewsletterSettings::text('description', 'Artikel, panduan, dan materi belajar baru langsung ke email Anda.') }}</p></div>
            <div class="cm-newsletter-form"><livewire:newsletter-form /></div>
        </div>
    </section>
    @endif
    <div class="cm-container cm-footer-inner">
        <div class="cm-footer-intro">
            @include('public.templates.corporate-modern.partials.brand', ['loading' => 'lazy', 'brandLogo' => $footerLogoUrl, 'brandIsImage' => $footerCustomLogo])
            @if($footerTagline)<p>{{ $footerTagline }}</p>@endif
            @if($socialLinks)
                <div class="cm-social" aria-label="Media sosial {{ $siteName }}">@foreach($socialLinks as $platform => $link)<a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}">@include('public.shared.icon', ['icon' => $platform])</a>@endforeach</div>
            @endif
        </div>
        @if($footer::shows('navigation'))<nav aria-label="Navigasi footer"><strong>Navigasi</strong>
            @foreach($headerLinks as $link)<a href="{{ $link->url }}" @if(str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//')) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>{{ $link->label }}</a>@endforeach
        </nav>@endif
        @if($footer::shows('information'))<nav aria-label="Informasi"><strong>Informasi</strong>
            @foreach($footerLinks as $link)<a href="{{ $link->url }}" @if(str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//')) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>{{ $link->label }}</a>@endforeach
            <a wire:navigate href="{{ route('categories.index') }}">Kategori</a>
            <a wire:navigate href="{{ route('search') }}">Cari artikel</a>
        </nav>@endif
        @if($showContact && ($contactItems || $contactCompany || $contactUrl))
        <div class="cm-footer-contact"><strong>Kontak</strong>
            @if($contactCompany)<p>{{ $contactCompany }}</p>@endif
            @if($contactItems)@include('public.shared.contact-list')@endif
            @if($contactUrl)<a href="{{ $contactUrl }}" class="cm-text-link" @if(! $contactIsExternal) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>Hubungi Kami <span aria-hidden="true">→</span></a>@endif
        </div>
        @endif
    </div>
    <div class="cm-copyright">@if($bottomText = $footer::bottomText())<p class="cm-container">{{ $bottomText }}</p>@endif<p class="cm-container">{{ $footer::copyright('© {tahun} '.($contactCompany ?: \App\Support\Branding::name($siteName)).'. Hak cipta dilindungi.') }}@if($credit = $footer::credit()) · {{ $credit }}@endif</p></div>
</footer>
