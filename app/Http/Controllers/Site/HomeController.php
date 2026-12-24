<?php

namespace App\Http\Controllers\Site;

use App\Enums\ArticleType;
use App\Enums\MenuLocation;
use App\Models\Article;
use App\Models\Gallery;
use App\Models\MenuItem;
use App\Support\OldSite\OldUrls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Део 2: Почетна страница.
 */
class HomeController extends SiteController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        // Кратки линкови старог сајта (/?p=123, /?page_id=45) воде на пренету вест или страницу.
        if ($request->hasAny(['p', 'page_id']) && ($target = OldUrls::resolve($request->getRequestUri())) && $target !== '/') {
            return redirect($target, 301);
        }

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
            'home' => $this->homeTexts(),
            'enrolUrl' => config('gimza.links.enrol'),
        ]);
    }

    /**
     * Стални текстови почетне (config/gimza.php). Линкови и слике са старог сајта
     * воде на пренет садржај кад се покрене php artisan gimza:uvoz.
     *
     * @return array<string, mixed>
     */
    protected function homeTexts(): array
    {
        $home = (array) config('gimza.home');

        foreach ($home['podcast']['episodes'] ?? [] as $index => $episode) {
            $home['podcast']['episodes'][$index][2] = OldUrls::local($episode[2]);
        }

        foreach ($home['labels']['images'] ?? [] as $index => $image) {
            $home['labels']['images'][$index][0] = OldUrls::local($image[0]);
        }

        return $home;
    }
}
