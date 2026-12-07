<?php

namespace App\Http\Controllers\Site;

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Support\Srpski;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Део 3: Вести и успеси (списак са претрагом и филтерима).
 *
 * Филтери у адреси: ?pretraga=…&vrsta=uspeh&kategorija=…&podkategorija=…&tag=…
 * Поткатегорија зависи од категорије: нуде се само поткатегорије изабране категорије.
 */
class NewsController extends SiteController
{
    public function index(Request $request): View
    {
        $search = $this->queryText($request, 'pretraga');

        $type = ArticleType::tryFrom($this->queryText($request, 'vrsta'));
        $type = in_array($type, [ArticleType::Vest, ArticleType::Uspeh], true) ? $type : null;

        [$category, $subcategory] = $this->categories($request);

        // Стари линкови (?oznaka=…) и даље раде.
        $tagId = $this->queryId($request, 'tag') ?? $this->queryId($request, 'oznaka');
        $tag = $tagId ? Tag::find($tagId) : null;

        $articles = Article::query()
            ->published()
            ->news()
            ->when($type, fn (Builder $query) => $query->where('type', $type))
            ->when(
                $subcategory,
                fn (Builder $query) => $query->where('category_id', $subcategory->id),
                // Категорија обухвата и своје поткатегорије.
                fn (Builder $query) => $query->when($category, fn (Builder $query) => $query->whereIn('category_id', $category->children->pluck('id')->push($category->id))),
            )
            ->when($tag, fn (Builder $query) => $query->whereHas('tags', fn (Builder $query) => $query->whereKey($tag->id)))
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->with('category')
            ->latestFirst()
            ->paginate(10)
            ->withQueryString();

        return view('site.news.index', [
            'articles' => $articles,
            'search' => $search,
            'type' => $type,
            'category' => $category,
            'subcategory' => $subcategory,
            'categories' => Srpski::sort(Category::query()->topLevel()->with('children')->get(), fn (Category $category): string => $category->name),
            'tags' => Srpski::sort(Tag::query()->has('articles')->get(), fn (Tag $tag): string => $tag->name),
            'tag' => $tag,
            'types' => [ArticleType::Vest, ArticleType::Uspeh],
        ]);
    }

    /**
     * Изабрана категорија и поткатегорија. Поткатегорија важи само ако припада
     * изабраној категорији; стари линкови са поткатегоријом у ?kategorija= такође раде.
     *
     * @return array{0: ?Category, 1: ?Category}
     */
    protected function categories(Request $request): array
    {
        $slug = $this->queryText($request, 'kategorija');
        $category = $slug !== '' ? Category::query()->where('slug', $slug)->with('children', 'parent.children')->first() : null;

        if ($category?->parent) {
            return [$category->parent, $category];
        }

        $subSlug = $this->queryText($request, 'podkategorija');
        $subcategory = $category && $subSlug !== '' ? $category->children->firstWhere('slug', $subSlug) : null;

        return [$category, $subcategory];
    }
}
