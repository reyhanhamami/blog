{{-- One validated input of HomeSections::FIELDS or ITEMS. $name is the dotted input name. --}}
@php
    [$label, $maximum, $type] = $definition;
    $id = str_replace('.', '-', $name);
    $input = preg_replace('/\.([^.]+)/', '[$1]', $name);
    $current = old($name, $value);
@endphp
<div class="min-w-0">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    @if($type === 'textarea')<textarea class="form-input" id="{{ $id }}" name="{{ $input }}" rows="3" maxlength="{{ $maximum }}">{{ $current }}</textarea>
    @elseif(isset(\App\Support\HomeSections::OPTIONS[$type]))<select class="form-input" id="{{ $id }}" name="{{ $input }}">@foreach(\App\Support\HomeSections::OPTIONS[$type] as $option => $optionLabel)<option value="{{ $option }}" @selected($current === $option)>{{ $optionLabel }}</option>@endforeach</select>
    @elseif($type === 'image')
        <div class="article-image-field" data-home-hero-image data-alt-input="{{ $id }}_alt">
            <div class="article-image-card"><img @if($current) src="{{ $current }}" @endif alt="Pratinjau gambar" data-home-image-preview @if(! $current) hidden @endif><span data-home-image-empty @if($current) hidden @endif>Belum ada gambar.</span></div>
            <input type="hidden" id="{{ $id }}" name="{{ $input }}" value="{{ $current }}" data-home-image-value>
            <div class="mt-3 flex flex-wrap gap-2"><button type="button" class="btn-secondary" data-home-image-choose>{{ $current ? 'Ganti gambar' : 'Pilih gambar' }}</button><button type="button" class="btn-secondary" data-home-image-clear @if(! $current) hidden @endif>Hapus gambar</button></div>
        </div>
    @else<input class="form-input" id="{{ $id }}" name="{{ $input }}" type="{{ $type === 'date' ? 'date' : 'text' }}" value="{{ $current }}" @if($type !== 'date') maxlength="{{ $maximum }}" @endif @if($type === 'link') placeholder="/kelas atau https://..." @endif>@endif
    @error($name)<p class="error" role="alert">{{ $message }}</p>@enderror
</div>
