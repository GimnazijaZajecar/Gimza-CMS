<?php

namespace App\Http\Controllers\Site;

use App\Enums\ArticleType;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Gallery;
use App\Models\Page;
use App\Support\SearchEngines;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * robots.txt и мапа сајта (sitemap.xml) за претраживаче.
 */
class SearchEngineController extends Controller
{
    public function robots(Request $request): Response
    {
        $lines = SearchEngines::indexable($request)
            ? ['User-agent: *', 'Disallow: /admin', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home')],
            ['loc' => route('vesti.index')],
            ['loc' => route('dogadjaji.index')],
            ['loc' => route('galerija.index')],
            ['loc' => route('kolektiv')],
            ['loc' => route('raspored-provera')],
        ]);

        Page::query()->where('is_active', true)->with('parent')->get()
            ->each(fn (Page $page) => $urls->push(['loc' => url($page->path), 'lastmod' => $page->updated_at]));

        Article::query()->published()->where('type', '!=', ArticleType::Tekst)->latestFirst()
            ->get(['id', 'slug', 'type', 'updated_at'])
            ->each(fn (Article $article) => $urls->push(['loc' => $article->url, 'lastmod' => $article->updated_at]));

        Gallery::query()->where('is_active', true)->get(['slug', 'updated_at'])
            ->each(fn (Gallery $gallery) => $urls->push(['loc' => route('galerija.show', $gallery->slug), 'lastmod' => $gallery->updated_at]));

        return response()->view('site.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
