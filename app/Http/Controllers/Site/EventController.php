<?php

namespace App\Http\Controllers\Site;

use App\Enums\ArticleType;
use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Део 4: Догађаји (најављени и протекли).
 */
class EventController extends SiteController
{
    public function index(): View
    {
        $upcoming = Article::query()
            ->published()
            ->where('type', ArticleType::Dogadjaj)
            ->where('event_date', '>=', today())
            ->orderBy('event_date')
            ->get();

        $past = Article::query()
            ->published()
            ->where('type', ArticleType::Dogadjaj)
            ->where(fn (Builder $query) => $query->where('event_date', '<', today())->orWhereNull('event_date'))
            ->orderByDesc('event_date')
            ->paginate(10);

        return view('site.events.index', [
            'upcoming' => $upcoming,
            'past' => $past,
        ]);
    }
}
