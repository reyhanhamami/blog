@php
    use App\Support\FooterSettings;
    use App\Support\HeaderCta;
    use App\Support\PublicTemplate;
    use App\Support\SocialLinks;

    $activeTemplate = PublicTemplate::active();
    $footerLogo = \App\Support\Branding::footerLogoUrl();
@endphp
<section class="card space-y-5" id="header-cta">
    <div><h2 class="text-xl font-semibold">Header & CTA</h2><p class="mt-1 text-sm text-slate-500">Dua tombol opsional di header, diatur per template. Tombol Masuk dan menu akun tidak terpengaruh.</p></div>
    @foreach(PublicTemplate::all() as $templateKey => $template)
        <details class="rounded-lg border border-slate-200 p-4" @if($templateKey === $activeTemplate || $errors->has("header_cta.$templateKey.*")) open @endif data-header-cta="{{ $templateKey }}">
            <summary class="cursor-pointer font-semibold">{{ $template['name'] }}@if($templateKey === $activeTemplate) (aktif)@endif</summary>
            <div class="mt-4 space-y-6">
                @foreach(HeaderCta::values($templateKey) as $button => $values)
                    @php $dot = "header_cta.$templateKey.$button"; $input = "header_cta[$templateKey][$button]"; $id = "cta-$templateKey-$button"; @endphp
                    <fieldset class="min-w-0 space-y-4"><legend class="text-sm font-semibold uppercase tracking-wide text-slate-600">{{ HeaderCta::BUTTONS[$button] }}</legend>
                        <div class="flex flex-wrap gap-6 text-sm font-semibold">
                            <label class="flex items-center gap-2"><input type="hidden" name="{{ $input }}[visible]" value="0"><input type="checkbox" name="{{ $input }}[visible]" value="1" @checked(old("$dot.visible", $values['visible']))> Tampilkan</label>
                            <label class="flex items-center gap-2"><input type="hidden" name="{{ $input }}[new_tab]" value="0"><input type="checkbox" name="{{ $input }}[new_tab]" value="1" @checked(old("$dot.new_tab", $values['new_tab']))> Buka di tab baru</label>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="min-w-0"><label class="form-label" for="{{ $id }}-label">Label</label><input class="form-input" id="{{ $id }}-label" name="{{ $input }}[label]" maxlength="30" value="{{ old("$dot.label", $values['label']) }}">@error("$dot.label")<p class="error" role="alert">{{ $message }}</p>@enderror</div>
                            <div class="min-w-0"><label class="form-label" for="{{ $id }}-url">URL tujuan</label><input class="form-input" id="{{ $id }}-url" name="{{ $input }}[url]" maxlength="2048" placeholder="/kelas atau https://..." value="{{ old("$dot.url", $values['url']) }}"><p class="mt-1 text-xs text-slate-500">Kosongkan untuk memakai alamat halaman kontak.</p>@error("$dot.url")<p class="error" role="alert">{{ $message }}</p>@enderror</div>
                            <div class="min-w-0"><label class="form-label" for="{{ $id }}-icon">Ikon</label><select class="form-input" id="{{ $id }}-icon" name="{{ $input }}[icon]">@foreach(HeaderCta::ICONS as $value => $label)<option value="{{ $value }}" @selected((string) old("$dot.icon", $values['icon']) === (string) $value)>{{ $label }}</option>@endforeach</select>@error("$dot.icon")<p class="error" role="alert">{{ $message }}</p>@enderror</div>
                            <div class="min-w-0"><label class="form-label" for="{{ $id }}-style">Gaya tombol</label><select class="form-input" id="{{ $id }}-style" name="{{ $input }}[style]">@foreach(HeaderCta::STYLES as $value => $label)<option value="{{ $value }}" @selected(old("$dot.style", $values['style']) === $value)>{{ $label }}</option>@endforeach</select>@error("$dot.style")<p class="error" role="alert">{{ $message }}</p>@enderror</div>
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </details>
    @endforeach
</section>

<section class="card space-y-5" id="social-media">
    <div><h2 class="text-xl font-semibold">Media Sosial</h2><p class="mt-1 text-sm text-slate-500">Tampil di footer kedua template. Platform tanpa URL tidak ditampilkan. Urutan kecil tampil lebih dulu.</p></div>
    <div class="space-y-3">
        @foreach(SocialLinks::all() as $platform => $link)
            <div class="grid items-end gap-3 border-t border-slate-200 pt-3 md:grid-cols-6" data-social="{{ $platform }}">
                <div class="min-w-0 md:col-span-4"><label class="form-label" for="social-{{ $platform }}">{{ $link['label'] }}</label><input class="form-input" id="social-{{ $platform }}" name="social[{{ $platform }}][url]" type="url" maxlength="2048" placeholder="https://" value="{{ old("social.$platform.url", $link['url']) }}"></div>
                <div class="min-w-0"><label class="form-label" for="social-{{ $platform }}-order">Urutan</label><input class="form-input" id="social-{{ $platform }}-order" name="social[{{ $platform }}][order]" type="number" min="1" max="999" required value="{{ old("social.$platform.order", $link['order']) }}"></div>
                <label class="flex items-center gap-2 py-3 text-sm font-semibold"><input type="hidden" name="social[{{ $platform }}][visible]" value="0"><input type="checkbox" name="social[{{ $platform }}][visible]" value="1" @checked(old("social.$platform.visible", $link['visible'])) aria-label="Tampilkan {{ $link['label'] }}"> Tampil</label>
                @error("social.$platform.url")<p class="error md:col-span-6" role="alert">{{ $message }}</p>@enderror
                @error("social.$platform.order")<p class="error md:col-span-6" role="alert">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
</section>

<section class="card space-y-5" id="footer">
    <div><h2 class="text-xl font-semibold">Footer</h2><p class="mt-1 text-sm text-slate-500">Dipakai oleh kedua template dengan susunan masing-masing. Tautan menu diatur di <a class="text-indigo-700 underline" href="{{ route('admin.menus.index') }}">Menu</a>.</p></div>
    <div class="min-w-0 space-y-3">
        <label class="form-label" for="footer_logo">Logo footer</label>
        <div class="flex h-36 max-w-80 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-4"><img @if($footerLogo ?? $logoUrl) src="{{ $footerLogo ?? $logoUrl }}" @endif data-branding-preview="footer_logo" data-current-src="{{ $footerLogo ?? $logoUrl }}" alt="Pratinjau logo footer" class="h-full w-full object-contain"></div>
        <p class="text-xs text-slate-500">{{ $footerLogo ? 'Logo footer khusus aktif' : 'Mengikuti logo utama' }}</p>
        <input class="form-input" id="footer_logo" name="footer_logo" type="file" accept="image/png,image/jpeg,image/webp" data-branding-upload="footer_logo" aria-describedby="footer-logo-help">
        <p id="footer-logo-help" class="text-xs text-slate-500" data-branding-selected="footer_logo">PNG, JPG, JPEG, atau WebP · maks. 4 MB · lebar min. 100 piksel.</p>
        @error('footer_logo')<p class="error" role="alert">{{ $message }}</p>@enderror
        @if($footerLogo)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="footer_logo_remove" value="1"> Hapus dan pakai logo utama</label>@endif
    </div>
    @foreach(FooterSettings::TEXTS as $key => [$label, $maximum, $help])
        <div><label class="form-label" for="{{ $key }}">{{ $label }}</label>
            @if($key === 'footer_description')<textarea class="form-input" id="{{ $key }}" name="{{ $key }}" rows="3" maxlength="{{ $maximum }}">{{ old($key, FooterSettings::formValue($key)) }}</textarea>
            @else<input class="form-input" id="{{ $key }}" name="{{ $key }}" maxlength="{{ $maximum }}" value="{{ old($key, FooterSettings::formValue($key)) }}">@endif
            <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>@error($key)<p class="error" role="alert">{{ $message }}</p>@enderror</div>
    @endforeach
    <fieldset class="min-w-0"><legend class="form-label">Bagian yang ditampilkan</legend>
        <div class="grid gap-3 md:grid-cols-2">
            @foreach(FooterSettings::PARTS as $part => [$label, $help])
                @continue($part === 'newsletter'){{-- Set in the Newsletter section. --}}
                <label class="flex items-start gap-2 text-sm"><input type="hidden" name="{{ FooterSettings::key($part) }}" value="0"><input class="mt-1" type="checkbox" name="{{ FooterSettings::key($part) }}" value="1" @checked(old(FooterSettings::key($part), FooterSettings::shows($part)))><span><strong>{{ $label }}</strong>@if($help)<span class="block text-xs text-slate-500">{{ $help }}</span>@endif</span></label>
            @endforeach
        </div>
    </fieldset>
</section>
