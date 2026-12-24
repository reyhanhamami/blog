<footer class="public-site-footer">
    @if($footer::shows('newsletter'))
    <section class="public-footer-newsletter" aria-labelledby="footer-newsletter-title">
        <div class="public-footer-newsletter-inner">
            <div class="public-footer-newsletter-copy">
                <p class="public-kicker">{{ \App\Support\Branding::name('BESOFTON INSIGHTS') }}</p>
                <h2 id="footer-newsletter-title">@if($newsletterHeading = \App\Support\NewsletterSettings::text('heading')){{ $newsletterHeading }}@else{{ '' }}Jangan lewatkan<br><em>insight berikutnya.</em>@endif</h2>
                <p>{{ \App\Support\NewsletterSettings::text('description', 'Artikel, tutorial, dan materi belajar baru langsung dari '.$brandName.'.') }}</p>
            </div>
            <div class="public-footer-newsletter-form"><livewire:newsletter-form /></div>
            <svg class="public-footer-doodle" aria-hidden="true" viewBox="0 0 120 90" fill="none"><path d="M10 71C42 71 66 35 105 15m0 0-29 1m29-1-12 27" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
    </section>
    @endif
    <div class="public-footer-inner">
        <div class="public-footer-intro">
            <a wire:navigate href="{{ route('home') }}" class="public-brand public-footer-brand {{ $footerCustomLogo ? 'public-brand-custom' : '' }}" aria-label="{{ \App\Support\Branding::name('Besofton Insights') }}, beranda">@include('public.shared.brand-mark', ['markUrl' => $footerLogoUrl, 'markIsLogo' => $footerCustomLogo, 'markAlt' => $brandName, 'loading' => 'lazy'])@unless($footerCustomLogo)<span class="public-brand-text"><strong>{{ \App\Support\Branding::name('BESOFTON') }}</strong>@if($brandTagline = \App\Support\Branding::tagline('MITRA PERTUMBUHAN DIGITAL CERDAS'))<small>{{ $brandTagline }}</small>@endif</span>@endunless</a>
            @if($footerDescription = $footer::description('Ide, panduan, dan strategi digital untuk terus tumbuh.'))<p>{{ $footerDescription }}</p>@endif
            @if($socialLinks)
                <div class="public-footer-social" aria-label="Media sosial {{ $brandName }}">
                    @foreach($socialLinks as $platform => $link)<a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $link['label'] }} {{ $brandName }}" title="{{ $link['label'] }}">@include('public.shared.icon', ['icon' => $platform])</a>@endforeach
                </div>
            @endif
        </div>
        @if($footer::shows('navigation'))<nav class="public-footer-nav" aria-label="Eksplorasi"><strong>Eksplorasi</strong><a wire:navigate href="{{ route('home') }}">Insights</a><a wire:navigate href="{{ route('topics.index') }}">Topik</a><a wire:navigate href="{{ route('videos.index') }}">Video</a><a wire:navigate href="{{ route('categories.index') }}">Kategori</a></nav>@endif
        @if($footer::shows('learning'))<nav class="public-footer-nav" aria-label="Belajar"><strong>Belajar</strong><a wire:navigate href="{{ route('paths.index') }}">Jalur belajar</a><a wire:navigate href="{{ route('courses.index') }}">Kelas</a>@auth<a wire:navigate href="{{ route('reader.account') }}#learning">Lanjutkan belajar</a>@endauth</nav>@endif
        @if($footer::shows('information'))<nav class="public-footer-nav" aria-label="{{ $brandName }}"><strong>{{ $brandName }}</strong>
            @foreach($footerLinks as $link)<a href="{{ $link->url }}" @if(str_starts_with($link->url, '/') && ! str_starts_with($link->url, '//')) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>{{ $link->label }}</a>@endforeach
            @if($contactUrl && ! $footerLinks->contains('url', $contactUrl))<a href="{{ $contactUrl }}" @if(! $contactIsExternal) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif>Hubungi Kami</a>@endif
        </nav>@endif
        @if($showContact && ($contactItems || $contactCompany))<div class="public-footer-contact"><strong>{{ $contactCompany ?: 'Kontak' }}</strong>@include('public.shared.contact-list')</div>@endif
        <div class="public-footer-bottom"><span>{{ $footer::copyright('© {tahun} '.$brandName.'. Semua hak dilindungi.') }}</span>@if($bottomText = $footer::bottomText($footer::BUNDLED_BOTTOM_TEXT))<span>{{ $bottomText }}</span>@endif @if($credit = $footer::credit())<span>{{ $credit }}</span>@endif</div>
    </div>
</footer>
