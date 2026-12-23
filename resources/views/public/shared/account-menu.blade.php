@auth
    @php
        $headerUser = auth()->user();
        $headerPhoto = $headerUser->profile_photo_path;
        $hasHeaderPhoto = $headerPhoto && (
            \Illuminate\Support\Str::startsWith($headerPhoto, ['https://', 'http://'])
            || (\Illuminate\Support\Str::startsWith($headerPhoto, ['images/', 'storage/', '/images/', '/storage/']) && is_file(public_path(ltrim($headerPhoto, '/'))))
            || \Illuminate\Support\Facades\Storage::disk('public')->exists($headerPhoto)
        );
    @endphp
    <div class="public-user-menu" x-data="{ expanded: false }" @click.outside="expanded = false" @keydown.escape.window="expanded = false">
        <button type="button" class="public-account-link" @click="expanded = !expanded" :aria-expanded="expanded.toString()" aria-controls="public-account-menu">
            <span class="public-account-avatar" aria-hidden="true">@if($hasHeaderPhoto)<img src="{{ $headerUser->profile_photo_url }}" alt="" width="26" height="26">@else{{ mb_strtoupper(mb_substr($headerUser->display_name, 0, 1)) }}@endif</span>
            <span class="public-account-name">{{ \Illuminate\Support\Str::limit($headerUser->display_name, 18) }}</span><span class="public-account-caret" aria-hidden="true">&#8964;</span>
        </button>
        <div id="public-account-menu" class="public-account-dropdown" x-show="expanded" x-cloak>
            <a wire:navigate href="{{ route('reader.account') }}">Akun</a>
            <a wire:navigate href="{{ route('reader.account') }}#bookmarks">Bookmark</a>
            <a wire:navigate href="{{ route('reader.account') }}#learning">Lanjutkan Belajar</a>
            @can('cms.access')<a href="{{ route('admin.dashboard') }}">Masuk ke CMS</a>@endcan
            <form method="post" action="{{ route('reader.logout') }}">@csrf<button type="submit">Keluar</button></form>
        </div>
    </div>
@else
    <a wire:navigate href="{{ route('login') }}" class="public-account-link public-login-link">@includeWhen($loginIcon ?? false, 'public.shared.icon', ['icon' => 'user'])Masuk <span aria-hidden="true">&rarr;</span></a>
@endauth
