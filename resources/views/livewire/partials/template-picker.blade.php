<section id="public-template" class="mt-10 min-w-0" x-data="publicTemplatePicker($wire)" @public-template-activated.window="activated($event.detail.name)">
    <div class="mb-5"><h2 class="text-xl font-semibold">Template Website</h2><p class="mt-1 text-sm text-slate-500">Pilih susunan dan gaya website publik. Memilih atau melihat preview belum mengubah website; template aktif berubah setelah Simpan dan Aktifkan Template.</p></div>
    <div class="grid gap-6 md:grid-cols-2">
        @foreach($templates as $key => $item)
            <article class="card flex min-w-0 flex-col gap-4 {{ $key === $template ? 'ring-2 ring-indigo-500' : '' }}" wire:key="template-card-{{ $key }}" data-template-card="{{ $key }}">
                <img src="{{ asset($item['thumbnail']) }}" alt="Tampilan homepage {{ $item['name'] }}" width="960" height="600" loading="lazy" class="w-full rounded-lg border border-slate-200 bg-slate-50">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-semibold">{{ $item['name'] }}</h3>
                        <span class="text-xs text-slate-500">v{{ $item['version'] }}</span>
                        @if($key === $activeTemplate)<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Aktif</span>
                        @elseif($key === $template)<span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-800">Dipilih, belum aktif</span>@endif
                    </div>
                    <p class="mt-2 text-sm text-slate-600">{{ $item['description'] }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-secondary" @click="preview(@js($key))" :disabled="busy">Preview</button>
                    <button type="button" class="{{ $key === $template ? 'btn-secondary' : 'btn-primary' }}" @click="select(@js($key))" @disabled($key === $template) wire:loading.attr="disabled" wire:target="selectTemplate">{{ $key === $template ? 'Template dipilih' : 'Pilih Template' }}</button>
                    <a class="btn-secondary" href="{{ route('admin.settings.templates.sections', $key) }}">Section homepage</a>
                </div>
            </article>
        @endforeach
    </div>
    @if($template !== $activeTemplate)
        <p class="mt-4 text-sm text-slate-700" role="status"><strong>{{ $templates[$template]['name'] }}</strong> dipilih. Periksa warnanya di bawah, lalu klik Simpan dan Aktifkan Template.</p>
    @endif
    @if($previousTemplate)
        <button type="button" class="btn-secondary mt-4" @click="rollback(@js($templates[$previousTemplate]['name']))" wire:loading.attr="disabled">Kembali ke {{ $templates[$previousTemplate]['name'] }}</button>
    @endif
</section>
