<?php

namespace App\Http\Controllers\Site;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Делови 3, 4 и 6: страница једне вести, догађаја или пројекта.
 */
class ArticleController extends SiteController
{
    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $article = Article::query()
            ->where('slug', $slug)
            ->with(['category.parent', 'tags', 'pages', 'files' => fn ($query) => $query->where('is_active', true)])
            ->firstOrFail();

        // Посетиоци виде само објављене чланке.
        abort_unless($article->isPublished() || $this->canPreview($request), 404);

        // Ако је уредник променио врсту чланка, стара адреса води на нову
        // (нпр. /vesti/... на /dogadjaji/...). Текст за страницу води на своју страницу.
        if ($request->route()->getName() !== $article->routeName()) {
            abort_if($article->url === null, 404);

            return redirect()->to($article->url);
        }

        $related = Article::query()
            ->published()
            ->where('type', $article->type)
            ->whereKeyNot($article->getKey())
            ->with('category')
            ->latestFirst()
            ->take(3)
            ->get();

        return view('site.articles.show', [
            'article' => $article,
            'related' => $related,
        ]);
    }
}
