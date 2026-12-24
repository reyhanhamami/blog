@php use App\Support\SeoSettings; @endphp
<section class="card space-y-5" id="seo">
    <div><h2 class="text-xl font-semibold">SEO Global</h2><p class="mt-1 text-sm text-slate-500">Nilai default untuk seluruh website. Judul dan deskripsi SEO yang ditulis di artikel tetap dipakai apa adanya.</p></div>
    <p class="rounded-lg bg-slate-100 p-3 text-sm text-slate-700">Contoh judul halaman: <strong>{{ SeoSettings::title('Judul Artikel') }}</strong></p>
    <div class="grid gap-5 md:grid-cols-2">
        @foreach(['seo_site_name', 'seo_home_title'] as $key)
            @php [$label, $maximum, $help] = SeoSettings::FIELDS[$key]; @endphp
            <div class="min-w-0"><label class="form-label" for="{{ $key }}">{{ $label }}</label><input class="form-input" id="{{ $key }}" name="{{ $key }}" maxlength="{{ $maximum }}" placeholder="{{ $key === 'seo_site_name' ? \App\Support\Branding::siteName() : SeoSettings::homeTitle() }}" value="{{ old($key, \App\Models\Setting::valueFor($key)) }}"><p class="mt-1 text-xs text-slate-500">{{ $help }}</p>@error($key)<p class="error" role="alert">{{ $message }}</p>@enderror</div>
        @endforeach
        <div class="min-w-0"><label class="form-label" for="seo_title_separator">Pemisah judul</label><select class="form-input" id="seo_title_separator" name="seo_title_separator">@foreach(SeoSettings::SEPARATORS as $separator)<option value="{{ $separator }}" @selected(old('seo_title_separator', SeoSettings::separator()) === $separator)>Judul {{ $separator }} Nama situs</option>@endforeach</select>@error('seo_title_separator')<p class="error" role="alert">{{ $message }}</p>@enderror</div>
        <label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="seo_title_suffix" value="0"><input type="checkbox" name="seo_title_suffix" value="1" @checked(old('seo_title_suffix', SeoSettings::usesSuffix()))> Tambahkan nama situs di akhir judul</label>
    </div>
    @foreach(['default_description', 'google_verification'] as $key)
        <div><label class="form-label" for="{{ $key }}">{{ \App\Http\Controllers\Admin\SettingsController::FIELDS[$key] }}</label>
            @if($key === 'default_description')<textarea class="form-input" id="{{ $key }}" name="{{ $key }}" rows="3" maxlength="300">{{ old($key, $values[$key]) }}</textarea>
            @else<input class="form-input" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $values[$key]) }}">@endif
            @error($key)<p class="error" role="alert">{{ $message }}</p>@enderror</div>
    @endforeach
    @php $shareImage = old('default_og_image', \App\Models\Setting::valueFor('default_og_image')); @endphp
    <div><span class="form-label">{{ SeoSettings::FIELDS['default_og_image'][0] }}</span>
        <div class="article-image-field" data-home-hero-image data-alt-input="">
            <div class="article-image-card"><img @if($shareImage) src="{{ $shareImage }}" @endif alt="Pratinjau gambar berbagi" data-home-image-preview @if(! $shareImage) hidden @endif><span data-home-image-empty @if($shareImage) hidden @endif>Belum ada gambar.</span></div>
            <input type="hidden" name="default_og_image" value="{{ $shareImage }}" data-home-image-value>
            <div class="mt-3 flex flex-wrap gap-2"><button type="button" class="btn-secondary" data-home-image-choose>{{ $shareImage ? 'Ganti gambar' : 'Pilih gambar' }}</button><button type="button" class="btn-secondary" data-home-image-clear @if(! $shareImage) hidden @endif>Hapus gambar</button></div>
        </div>
        <p class="mt-1 text-xs text-slate-500">{{ SeoSettings::FIELDS['default_og_image'][2] }}</p>@error('default_og_image')<p class="error" role="alert">{{ $message }}</p>@enderror</div>
</section>
