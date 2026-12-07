<?php

namespace App\Http\Controllers\Site;

use App\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Део 7: Странице из CMS-а (О школи, Упис, Контакт...).
 *
 * Ова рута је последња у routes/web.php: свака адреса коју сајт не препозна
 * тражи се међу страницама по адреси (нпр. /istorija-gimnazije).
 */
class PageController extends SiteController
{
    public function __invoke(Request $request): View
    {
        $slug = trim($request->path(), '/');

        abort_if($slug === '' || str_contains($slug, '/'), 404);

        $page = Page::query()->where('slug', $slug)->with('parent')->firstOrFail();
        $canPreview = $this->canPreview($request);

        abort_unless($page->is_active || $canPreview, 404);

        // Чланци изабрани у формулару странице, редоследом из формулара.
        $articles = $page->articles()
            ->unless($canPreview, fn (Builder $query) => $query->published())
            ->with(['category', 'files' => fn ($query) => $query->where('is_active', true)])
            ->get();

        $children = $page->children()
            ->unless($canPreview, fn (Builder $query) => $query->where('is_active', true))
            ->get();

        // Мени одељка: надстраница и њене подстранице (нпр. О школи → Историја, Колектив...).
        $section = $page->parent ?? $page;

        return view('site.pages.show', [
            'page' => $page,
            'articles' => $articles,
            'children' => $children,
            'section' => $section,
            'sectionPages' => $section->children()->where('is_active', true)->get(),
        ]);
    }
}
