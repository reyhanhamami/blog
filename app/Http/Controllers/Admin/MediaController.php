<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseLesson;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Support\PublicImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('manage-content');
        $media = Media::query()
            ->when($request->expectsJson(), fn ($query) => $query->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($match) => $match
                ->where('alt_text', 'like', '%'.$request->q.'%')
                ->orWhere('caption', 'like', '%'.$request->q.'%')
                ->orWhere('path', 'like', '%'.$request->q.'%')))
            ->latest()->paginate(24)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'items' => $media->getCollection()->map(fn (Media $item) => [
                    'id' => $item->id, 'url' => $item->url, 'alt' => $item->alt_text,
                    'caption' => $item->caption, 'width' => $item->width, 'height' => $item->height,
                ]),
                'current_page' => $media->currentPage(),
                'last_page' => $media->lastPage(),
            ]);
        }

        return view('admin.media.index', compact('media'));
    }

    public function store(Request $request)
    {
        Gate::authorize('manage-content');
        $data = $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'], 'alt_text' => ['required', 'string', 'max:191'], 'caption' => ['nullable', 'string', 'max:1000']]);
        $file = $data['file'];
        if (preg_match('/(?:^|\.)(?:php|phtml|phar)(?:\.|$)/i', $file->getClientOriginalName())) {
            throw ValidationException::withMessages(['file' => 'Nama file tidak diizinkan.']);
        }
        $dimensions = @getimagesize($file->getRealPath());
        if (! $dimensions || ! in_array($dimensions['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            throw ValidationException::withMessages(['file' => 'File harus berupa gambar raster yang valid.']);
        }
        $folder = 'uploads/'.now()->format('Y/m');
        File::ensureDirectoryExists(public_path($folder));
        $filename = Str::random(40).'.'.$file->guessExtension();
        $file->move(public_path($folder), $filename);
        $path = $folder.'/'.$filename;
        try {
            app(PublicImage::class)->optimize(public_path($path));
        } catch (\Throwable $exception) {
            report($exception); // Derivatives are optional; keep a successful original upload.
        }
        $dimensions = @getimagesize(public_path($path));
        $media = Media::create(['path' => $path, 'mime_type' => mime_content_type(public_path($path)), 'size' => filesize(public_path($path)), 'width' => $dimensions[0] ?? null, 'height' => $dimensions[1] ?? null, 'alt_text' => $data['alt_text'], 'caption' => $data['caption'] ?? null, 'uploaded_by' => $request->user()->id]);

        if ($request->expectsJson()) {
            return response()->json(['url' => $media->url, 'alt' => $media->alt_text, 'caption' => $media->caption, 'width' => $media->width, 'height' => $media->height], 201);
        }

        return back()->with('success', 'Gambar berhasil diunggah.');
    }

    public function update(Request $request, Media $media)
    {
        Gate::authorize('manage-content');
        $media->update($request->validate(['alt_text' => ['required', 'string', 'max:191'], 'caption' => ['nullable', 'string', 'max:1000']]));

        return back()->with('success', 'Metadata gambar diperbarui.');
    }

    public function destroy(Media $media)
    {
        Gate::authorize('manage-content');
        $match = '%'.$media->path.'%';
        if (Post::withTrashed()->where(fn ($query) => $query->where('featured_image', 'like', $match)->orWhere('og_image', 'like', $match)->orWhere('content', 'like', $match))->exists()) {
            return back()->with('error', 'Gambar masih digunakan artikel.');
        }
        // Hero, about, sharing image and other settings of every template, active or not.
        if (Setting::where('value', 'like', $match)->exists() || Page::where('content', 'like', $match)->exists() || CourseLesson::where('content', 'like', $match)->exists()) {
            return back()->with('error', 'Gambar masih digunakan pengaturan website, halaman, atau pelajaran.');
        }
        // Library entries may point at shared site assets; only uploaded files belong to this controller.
        // localPath() resolves the real path, so nothing outside public/uploads can be removed.
        if ($file = PublicImage::localPath('/'.$media->path)) {
            File::delete($file);
        }
        $media->delete();

        return back()->with('success', 'Gambar dihapus.');
    }
}
