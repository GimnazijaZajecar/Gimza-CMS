<?php

namespace App\Http\Controllers\Site;

use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Део 6: Галерија (галерије и фотографије са увећањем).
 */
class GalleryController extends SiteController
{
    public function index(): View
    {
        $galleries = Gallery::query()
            ->where('is_active', true)
            ->withCount('images')
            ->with(['images' => fn ($query) => $query->limit(1)])
            ->latest()
            ->paginate(12);

        return view('site.galleries.index', [
            'galleries' => $galleries,
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $gallery = Gallery::query()
            ->where('slug', $slug)
            ->with('images')
            ->firstOrFail();

        abort_unless($gallery->is_active || $this->canPreview($request), 404);

        return view('site.galleries.show', [
            'gallery' => $gallery,
        ]);
    }
}
