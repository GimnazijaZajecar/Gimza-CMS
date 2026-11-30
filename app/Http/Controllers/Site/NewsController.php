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
 */
class NewsController extends SiteController
{
    public function index(Request $request): View
    {
        $search = $this->queryText($request, 'pretraga');

        $type = ArticleType::tryFrom($this->queryText($request, 'vrsta'));
        $type = in_array($type, [ArticleType::Vest, ArticleType::Uspeh], true) ? $type : null;

        $categorySlug = $this->queryText($request, 'kategorija');
        $category = $categorySlug !== '' ? Category::query()->where('slug', $categorySlug)->first() : null;

        $tagId = $this->queryId($request, 'oznaka');
        $tag = $tagId ? Tag::find($tagId) : null;

        $articles = Article::query()
            ->published()
            ->news()
            ->when($type, fn (Builder $query) => $query->where('type', $type))
            // Надкатегорија обухвата и своје поткатегорије.
            ->when($category, fn (Builder $query) => $query->whereIn('category_id', $category->children()->pluck('id')->push($category->id)))
            ->when($tag, fn (Builder $query) => $query->whereHas('tags', fn (Builder $query) => $query->whereKey($tag->id)))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $this->search($query, $search)))
            ->with('category')
            ->latestFirst()
            ->paginate(10)
            ->withQueryString();

        return view('site.news.index', [
            'articles' => $articles,
            'search' => $search,
            'type' => $type,
            'category' => $category,
            'tag' => $tag,
            'categories' => Category::query()->topLevel()->with('children')->orderBy('name')->get(),
            'tags' => Srpski::sort(Tag::query()->has('articles')->get(), fn (Tag $tag): string => $tag->name),
            'types' => [ArticleType::Vest, ArticleType::Uspeh],
        ]);
    }

    /**
     * SQLite разликује велика и мала ћирилична слова, па се тражи у неколико облика
     * (нпр. „изазов“, „Изазов“).
     */
    protected function search(Builder $query, string $term): void
    {
        $lower = mb_strtolower($term);
        $capitalized = mb_strtoupper(mb_substr($lower, 0, 1)).mb_substr($lower, 1);

        foreach (array_unique([$term, $lower, $capitalized]) as $variant) {
            $query->orWhere('title', 'like', "%{$variant}%")
                ->orWhere('description', 'like', "%{$variant}%");
        }
    }
}
