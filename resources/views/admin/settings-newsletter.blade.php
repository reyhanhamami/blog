<section class="card space-y-5" id="newsletter">
    <div><h2 class="text-xl font-semibold">Newsletter</h2><p class="mt-1 text-sm text-slate-500">Teks form berlangganan di footer dan ajakan di artikel. Kosongkan untuk memakai teks bawaan. Bila disembunyikan, ajakan di artikel ikut hilang.</p></div>
    <label class="flex items-center gap-2 text-sm font-semibold"><input type="hidden" name="footer_show_newsletter" value="0"><input type="checkbox" name="footer_show_newsletter" value="1" @checked(old('footer_show_newsletter', \App\Support\FooterSettings::shows('newsletter')))> Tampilkan newsletter</label>
    <div class="grid gap-5 md:grid-cols-2">
        @foreach(\App\Support\NewsletterSettings::FIELDS as $key => [$label, $maximum])
            <div class="min-w-0 {{ $maximum > 150 ? 'md:col-span-2' : '' }}"><label class="form-label" for="{{ $key }}">{{ $label }}</label><input class="form-input" id="{{ $key }}" name="{{ $key }}" maxlength="{{ $maximum }}" value="{{ old($key, \App\Models\Setting::valueFor($key)) }}">@error($key)<p class="error" role="alert">{{ $message }}</p>@enderror</div>
        @endforeach
    </div>
</section>
