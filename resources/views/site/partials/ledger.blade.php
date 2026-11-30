{{--
    Списак чланака „као у свесци“: датум лево од црвене линије маргине, текст десно.
    Параметри: $articles, $heading (h2 или h3, подразумевано h3).
--}}
@php($heading = $heading ?? 'h3')
<ol class="ledger">
    @foreach ($articles as $article)
        <li class="ledger-item">
            @if ($article->published_at)
                <time class="ledger-date" datetime="{{ $article->published_at->toDateString() }}">
                    <span class="ledger-day">{{ $article->published_at->format('d.m.') }}</span>
                    <span class="ledger-year">{{ $article->published_at->format('Y.') }}</span>
                </time>
            @else
                <span class="ledger-date"><span class="ledger-year">{{ $article->status->getLabel() }}</span></span>
            @endif

            <div class="ledger-body">
                <{{ $heading }} class="ledger-title">
                    <a href="{{ $article->url }}">{{ $article->title }}</a>
                </{{ $heading }}>

                @if ($article->excerpt !== '')
                    <p class="ledger-excerpt">{{ $article->excerpt }}</p>
                @endif

                <p class="meta">
                    <span class="tag tag-{{ $article->type->value }}">{{ $article->type->getLabel() }}</span>
                    @if ($article->category)
                        <a href="{{ route('vesti.index', ['kategorija' => $article->category->slug]) }}">{{ $article->category->name }}</a>
                    @endif
                </p>
            </div>
        </li>
    @endforeach
</ol>
