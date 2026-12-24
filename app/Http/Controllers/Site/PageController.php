<?php

namespace App\Http\Controllers\Site;

use App\Models\Page;
use App\Support\OldSite\OldUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Део 7: Странице из CMS-а (О школи, Упис, Контакт...).
 *
 * Ова рута је последња у routes/web.php: свака адреса коју сајт не препозна
 * тражи се међу страницама по адреси (нпр. /istorija-gimnazije). Адреса са
 * старог сајта (нпр. /информатор-о-раду/) преусмерава на пренет садржај.
 */
class PageController extends SiteController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $slug = trim($request->path(), '/');

        abort_if($slug === '', 404);

        $page = str_contains($slug, '/') ? null : Page::query()->where('slug', $slug)->with('parent')->first();

        if ($page === null) {
            $target = OldUrls::resolve($request->getRequestUri());

            abort_if($target === null || $target === '/' || $target === '/'.$slug, 404);

            return redirect($target, 301);
        }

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
