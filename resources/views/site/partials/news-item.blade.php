{{--
    Чланак у списку: слика лево, ознака и датум, наслов и почетак текста.
    Параметри: $article, $heading (h2 или h3, подразумевано h3).
--}}
@use('App\Support\Srpski')
@php($heading = $heading ?? 'h3')
<a href="{{ $article->url }}" class="news-item">
    @include('site.partials.article-media', ['article' => $article])
    <div>
        <div class="meta">
            <span class="chip">{{ $article->category?->name ?? $article->type->getLabel() }}</span>
            @if ($article->published_at)
                <time datetime="{{ $article->published_at->toDateString() }}">{{ Srpski::shortDate($article->published_at) }}</time>
            @else
                <span>{{ $article->status->getLabel() }}</span>
            @endif
        </div>
        <{{ $heading }}>{{ $article->title }}</{{ $heading }}>
        @if ($article->excerpt !== '')
            <p>{{ $article->excerpt }}</p>
        @endif
    </div>
</a>
