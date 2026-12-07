<?php

namespace App\Http\Controllers\Site;

use App\Enums\ArticleType;
use App\Enums\MenuLocation;
use App\Models\Article;
use App\Models\Gallery;
use App\Models\MenuItem;
use Illuminate\View\View;

/**
 * Део 2: Почетна страница.
 */
class HomeController extends SiteController
{
    public function __invoke(): View
    {
        // Чланци са укљученим пољем „Издвојено на почетној страни“, а ако их нема, најновија вест.
        $featured = Article::query()
            ->published()
            ->where('type', '!=', ArticleType::Tekst)
            ->where('is_featured', true)
            ->with('category')
            ->latestFirst()
            ->take(3)
            ->get();

        if ($featured->isEmpty()) {
            $featured = Article::query()->published()->news()->with('category')->latestFirst()->take(1)->get();
        }

        $news = Article::query()
            ->published()
            ->news()
            ->whereKeyNot($featured->modelKeys())
            ->with('category')
            ->latestFirst()
            ->take(5)
            ->get();

        $projects = Article::query()
            ->published()
            ->where('type', ArticleType::Projekat)
            ->with(['category', 'pages'])
            ->latestFirst()
            ->take(4)
            ->get();

        $events = Article::query()
            ->published()
            ->where('type', ArticleType::Dogadjaj)
            ->where('event_date', '>=', today())
            ->orderBy('event_date')
            ->take(4)
            ->get();

        $galleries = Gallery::query()
            ->where('is_active', true)
            ->withCount('images')
            ->with(['images' => fn ($query) => $query->limit(1)])
            ->latest()
            ->take(4)
            ->get();

        return view('site.home', [
            'featured' => $featured,
            'news' => $news,
            'events' => $events,
            'projects' => $projects,
            // Страница на којој су пројекти (Сајт → Странице), за линк „Сви пројекти“.
            'projectsUrl' => $projects->flatMap->pages->firstWhere('is_active', true)?->path,
            'quickLinks' => MenuItem::tree(MenuLocation::Brzi),
            'galleries' => $galleries,
            'home' => config('gimza.home'),
            'enrolUrl' => config('gimza.links.enrol'),
        ]);
    }
}
