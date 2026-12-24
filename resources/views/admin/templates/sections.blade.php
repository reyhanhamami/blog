@extends('admin.layout')
@section('title', 'Section Homepage')
@php
    use App\Support\HomeSections;

    $editable = HomeSections::editableContent($templateKey);
    $notes = [
        'hero' => 'Teks dan gambar hero diatur di Pengaturan > Homepage. Tombol di sini opsional; bila kosong dipakai Jelajahi Artikel dan Jalur Belajar. Mode cover memenuhi area hero dan mengikuti fokus gambar; mode contain menampilkan seluruh gambar.',
        'benefits' => 'Tampil di bawah tombol hero. Kosongkan semua baris untuk menyembunyikan.',
        'events' => 'Hanya acara hari ini dan mendatang yang tampil. Tanpa acara, section tidak ditampilkan.',
        'about' => 'Tampil setelah judul diisi.',
        'statistics' => 'Isi dengan angka yang sebenarnya. Menyatu dengan section Tentang bila section itu tampil.',
        'cta' => 'Tampil setelah judul diisi.',
        'newsletter' => 'Mengatur newsletter di homepage. Halaman lain tetap menampilkannya di footer.',
        'featured' => 'Artikel berasal dari penanda unggulan pada artikel.',
    ];
@endphp
@section('content')
<p class="text-sm"><a class="text-indigo-700 underline" href="{{ route('admin.settings.edit') }}#public-template">← Template Website</a></p>
<h1 class="mt-2 text-3xl font-bold">Section Homepage</h1>
<p class="mt-2 max-w-3xl text-sm text-slate-500">Template {{ $template['name'] }}. Tampil, urutan, dan judul daftar berlaku untuk template ini saja. Isi seperti agenda, tentang, statistik, dan CTA dipakai bersama oleh semua template.</p>
@if($errors->any())<p class="error mt-4" role="alert">Ada isian yang perlu diperbaiki. Perubahan belum disimpan.</p>@endif
<form action="{{ route('admin.settings.templates.sections.update', $templateKey) }}" method="post" class="mt-6 max-w-4xl space-y-6">
    @csrf @method('PATCH')
    <input type="hidden" name="layout[hero][visible]" value="1">
    @foreach($layout as $key => $section)
        @php $hasContent = in_array($key, $editable, true); @endphp
        @continue($section['locked'] && ! $hasContent)
        <fieldset class="card min-w-0 space-y-5" data-section="{{ $key }}"><legend class="px-2 text-base font-semibold">{{ HomeSections::LABELS[$key] }}</legend>
            @isset($notes[$key])<p class="text-xs text-slate-500">{{ $notes[$key] }}</p>@endisset
            @unless($section['locked'])
                <div class="flex flex-wrap items-end gap-5">
                    <label class="flex items-center gap-2 py-3 text-sm font-semibold"><input type="hidden" name="layout[{{ $key }}][visible]" value="0"><input type="checkbox" name="layout[{{ $key }}][visible]" value="1" @checked(old("layout.$key.visible", $section['visible']))> Tampilkan</label>
                    @unless($section['locked_order'])<div><label class="form-label" for="order-{{ $key }}">Urutan</label><input class="form-input" style="width: 110px" id="order-{{ $key }}" name="layout[{{ $key }}][order]" type="number" min="1" max="999" required value="{{ old("layout.$key.order", $section['order']) }}">@error("layout.$key.order")<p class="error" role="alert">{{ $message }}</p>@enderror</div>@endunless
                    @isset($section['background'])<div><label class="form-label" for="background-{{ $key }}">Latar</label><select class="form-input" id="background-{{ $key }}" name="layout[{{ $key }}][background]">@foreach(HomeSections::BACKGROUNDS as $value => $label)<option value="{{ $value }}" @selected(old("layout.$key.background", $section['background']) === $value)>{{ $label }}</option>@endforeach</select></div>@endisset
                </div>
            @endunless
            @if(HomeSections::isListing($templateKey, $key))
                @include('admin.templates.field', ['name' => "layout.$key.heading", 'definition' => ['Judul section', 120, 'text'], 'value' => $section['heading']])
                @if(isset($template['sections'][$key]['description']))@include('admin.templates.field', ['name' => "layout.$key.description", 'definition' => ['Deskripsi (opsional)', 300, 'textarea'], 'value' => $section['description']])@endif
                @if(isset($template['sections'][$key]['cta_label']))@include('admin.templates.field', ['name' => "layout.$key.cta_label", 'definition' => ['Label tautan', 60, 'text'], 'value' => $section['cta_label']])@endif
            @endif
            @if($hasContent && isset(HomeSections::FIELDS[$key]))
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach(HomeSections::FIELDS[$key] as $field => $definition)
                        <div class="min-w-0 {{ in_array($definition[2], ['textarea', 'image'], true) ? 'md:col-span-2' : '' }}">@include('admin.templates.field', ['name' => "content.$key.$field", 'value' => $content[$key][$field]])</div>
                    @endforeach
                </div>
            @elseif($hasContent)
                @php [$limit, , $fields] = HomeSections::ITEMS[$key]; @endphp
                @for($row = 0; $row < $limit; $row++)
                    @php $filled = isset($content[$key]['items'][$row]) || $errors->has("content.$key.items.$row.*"); @endphp
                    <details class="rounded-lg border border-slate-200 p-4" @if($filled) open @endif><summary class="cursor-pointer text-sm font-semibold">Item {{ $row + 1 }}@unless($filled) (kosong)@endunless</summary>
                        <div class="mt-4 grid gap-5 md:grid-cols-2">@foreach($fields as $field => $definition)@include('admin.templates.field', ['name' => "content.$key.items.$row.$field", 'value' => $content[$key]['items'][$row][$field] ?? ''])@endforeach</div>
                    </details>
                @endfor
            @endif
        </fieldset>
    @endforeach
    <button class="btn-primary">Simpan section</button>
</form>
@include('admin.settings-homepage-picker', ['pickerTitle' => 'Pilih gambar'])
@endsection
