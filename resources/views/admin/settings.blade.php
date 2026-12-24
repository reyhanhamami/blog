@extends('admin.layout')
@section('title', 'Pengaturan')
@section('content')
<h1 class="text-3xl font-bold">Pengaturan</h1>
<p class="mt-2 text-sm text-slate-500">Identitas, tampilan, dan metadata website {{ \App\Support\Branding::name() }}.</p>
<nav class="mt-4 flex flex-wrap gap-4 text-sm text-indigo-700" aria-label="Bagian pengaturan"><a href="#branding">Identitas Website</a><a href="#homepage">Homepage</a><a href="#seo">SEO Global</a><a href="#contact">Informasi Kontak</a><a href="#header-cta">Header & CTA</a><a href="#social-media">Media Sosial</a><a href="#footer">Footer</a><a href="#newsletter">Newsletter</a>@can('settings.manage')@if(auth()->user()->role === 'superadmin')<a href="#public-template">Template Website</a>@endif<a href="#public-theme">Warna</a>@endcan</nav>

@can('settings.manage')
<form action="{{ route('admin.settings.update') }}" method="post" enctype="multipart/form-data" class="mt-6 max-w-4xl space-y-6">
    @csrf @method('PATCH')
    <section class="card space-y-5" id="branding">
        <div><h2 class="text-xl font-semibold">Identitas Website</h2><p class="mt-1 text-sm text-slate-500">Nama website dipakai di judul halaman, metadata, RSS, dan email. Gambar baru langsung tampil sebagai pratinjau sebelum disimpan.</p></div>
        <div class="grid gap-5 md:grid-cols-2">
            @foreach(['site_name', 'tagline'] as $key)
                <div class="min-w-0"><label class="form-label" for="{{ $key }}">{{ \App\Http\Controllers\Admin\SettingsController::FIELDS[$key] }}</label><input class="form-input" id="{{ $key }}" name="{{ $key }}" maxlength="191" value="{{ old($key, $values[$key]) }}" @required($key === 'site_name')>@error($key)<p class="error" role="alert">{{ $message }}</p>@enderror</div>
            @endforeach
            <div class="min-w-0 space-y-3">
                <label class="form-label" for="logo">Logo</label>
                <div class="flex h-36 max-w-80 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <img @if($logoUrl) src="{{ $logoUrl }}" @endif data-branding-preview="logo" data-current-src="{{ $logoUrl }}" alt="Pratinjau logo saat ini" class="h-full w-full object-contain">
                </div>
                <p class="text-xs text-slate-500">{{ \App\Support\Branding::uploadedPath('logo_path') ? 'Logo khusus aktif' : ($values['logo_url'] ? 'Logo dari URL' : ($logoUrl ? 'Logo default' : 'Belum ada logo; inisial brand yang ditampilkan')) }}</p>
                <input class="form-input" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" data-branding-upload="logo" aria-describedby="logo-help">
                <p id="logo-help" class="text-xs text-slate-500" data-branding-selected="logo">PNG, JPG, JPEG, atau WebP · maks. 4 MB · lebar min. 100 piksel.</p>
                @error('logo')<p class="error" role="alert">{{ $message }}</p>@enderror
                <label class="form-label" for="logo_url">URL logo lama (fallback)</label>
                <input class="form-input" id="logo_url" name="logo_url" type="url" value="{{ old('logo_url', $values['logo_url']) }}">
                @error('logo_url')<p class="error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="min-w-0 space-y-3">
                <label class="form-label" for="favicon">Favicon</label>
                <div class="flex h-36 max-w-80 items-center justify-center gap-6 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <img src="{{ $faviconUrl }}" data-branding-preview="favicon" data-current-src="{{ $faviconUrl }}" alt="Pratinjau favicon 32 piksel" class="h-8 w-8 object-contain">
                    <img src="{{ $faviconUrl }}" data-branding-preview-large="favicon" alt="Pratinjau favicon 64 piksel" class="h-16 w-16 object-contain">
                </div>
                <p class="text-xs text-slate-500">{{ \App\Support\Branding::uploadedPath('favicon_path') ? 'Favicon khusus aktif' : ($values['favicon_url'] ? 'Favicon dari URL' : 'Favicon default') }}</p>
                <input class="form-input" id="favicon" name="favicon" type="file" accept="image/png,image/x-icon,image/vnd.microsoft.icon,.ico" data-branding-upload="favicon" aria-describedby="favicon-help">
                <p id="favicon-help" class="text-xs text-slate-500" data-branding-selected="favicon">PNG minimal 32×32 atau ICO · maks. 1 MB.</p>
                @error('favicon')<p class="error" role="alert">{{ $message }}</p>@enderror
                <label class="form-label" for="favicon_url">URL favicon lama (fallback)</label>
                <input class="form-input" id="favicon_url" name="favicon_url" type="url" value="{{ old('favicon_url', $values['favicon_url']) }}">
                @error('favicon_url')<p class="error" role="alert">{{ $message }}</p>@enderror
            </div>
            @foreach(\App\Support\Branding::FIELDS as $key => [$label, $maximum, $help])
                <div class="min-w-0"><label class="form-label" for="{{ $key }}">{{ $label }}</label><input class="form-input" id="{{ $key }}" name="{{ $key }}" maxlength="{{ $maximum }}" value="{{ old($key, \App\Models\Setting::valueFor($key)) }}"><p class="mt-1 text-xs text-slate-500">{{ $help }}</p>@error($key)<p class="error" role="alert">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
    </section>

    @include('admin.settings-homepage')

    @include('admin.settings-seo')

    <section class="card space-y-5" id="contact">
        <div><h2 class="text-xl font-semibold">Informasi Kontak</h2><p class="mt-1 text-sm text-slate-500">Tampil di footer website. Semua isian opsional; yang kosong tidak ditampilkan.</p></div>
        <div class="grid gap-5 md:grid-cols-2">
            @foreach(\App\Support\ContactSettings::FIELDS as $key => [$label, $maximum, $help])
                <div class="min-w-0 {{ in_array($key, ['contact_address', 'contact_maps_url', 'contact_url'], true) ? 'md:col-span-2' : '' }}"><label class="form-label" for="{{ $key }}">{{ $label }}</label>
                    @if($key === 'contact_address')<textarea class="form-input" id="{{ $key }}" name="{{ $key }}" rows="3" maxlength="{{ $maximum }}">{{ old($key, $contactValues[$key]) }}</textarea>
                    @else<input class="form-input" id="{{ $key }}" name="{{ $key }}" type="{{ ['contact_phone' => 'tel', 'contact_whatsapp' => 'tel', 'contact_email' => 'email', 'contact_maps_url' => 'url'][$key] ?? 'text' }}" maxlength="{{ $maximum }}" value="{{ old($key, $contactValues[$key]) }}" @if($help) aria-describedby="{{ $key }}-help" @endif>@endif
                    @if($help)<p class="mt-1 text-xs text-slate-500" id="{{ $key }}-help">{{ $help }}</p>@endif
                    @error($key)<p class="error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </section>

    @include('admin.settings-site')

    @include('admin.settings-newsletter')
    <button class="btn-primary">Simpan pengaturan</button>
</form>
@include('admin.settings-homepage-picker')
<livewire:public-theme-editor />
@else
<div class="card mt-6 max-w-3xl space-y-4">
    <div><strong class="text-sm">Logo</strong><img @if($logoUrl) src="{{ $logoUrl }}" @endif alt="Logo saat ini" class="mt-2 h-24 max-w-full object-contain"></div>
    <div><strong class="text-sm">Favicon</strong><img src="{{ $faviconUrl }}" alt="Favicon saat ini" class="mt-2 h-16 w-16 object-contain"></div>
    @foreach(\App\Http\Controllers\Admin\SettingsController::FIELDS as $key => $label)<div><strong class="text-sm">{{ $label }}</strong><p class="text-sm text-slate-600">{{ $values[$key] ?: '—' }}</p></div>@endforeach
    @foreach(\App\Support\ContactSettings::FIELDS as $key => [$label])<div><strong class="text-sm">{{ $label }}</strong><p class="whitespace-pre-line text-sm text-slate-600">{{ $contactValues[$key] ?: '—' }}</p></div>@endforeach
</div>
@endcan
@endsection
