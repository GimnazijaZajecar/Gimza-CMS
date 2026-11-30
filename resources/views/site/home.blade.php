{{-- Део 2: Почетна страница. --}}
@extends('site.layout')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('create') }}">Нови чланак</a>
        @endpush
    @endadmin

    <h1 class="visually-hidden">{{ config('gimza.school.name') }}</h1>

    @if ($lead = $featured->first())
        <section class="hero grid-paper" aria-labelledby="izdvojeno">
            <div class="container hero-grid">
                <a class="hero-media" href="{{ $lead->url }}" tabindex="-1" aria-hidden="true">
                    @include('site.partials.article-visual', ['article' => $lead])
                </a>

                <div class="hero-text">
                    <p class="meta">
                        <span class="tag tag-{{ $lead->type->value }}">{{ $lead->type->getLabel() }}</span>
                        <time datetime="{{ $lead->published_at?->toDateString() }}">{{ $lead->published_at?->isoFormat('D. MMMM YYYY.') }}</time>
                    </p>
                    <h2 class="hero-title" id="izdvojeno"><a href="{{ $lead->url }}">{{ $lead->title }}</a></h2>
                    <p class="hero-excerpt">{{ $lead->excerpt }}</p>
                    <a class="button" href="{{ $lead->url }}">Прочитај цео текст</a>
                </div>
            </div>

            @if ($featured->count() > 1)
                <div class="container">
                    <ul class="hero-more">
                        @foreach ($featured->skip(1) as $article)
                            <li>
                                <a class="hero-more-item" href="{{ $article->url }}">
                                    <span class="hero-more-date">{{ $article->published_at?->format('d.m.') }}</span>
                                    <span class="hero-more-title">{{ $article->title }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    <div class="container home-columns">
        <section aria-labelledby="novosti">
            <div class="section-head">
                <h2 id="novosti">Новости</h2>
                <a href="{{ route('vesti.index') }}">Све вести</a>
            </div>

            @if ($news->isEmpty())
                <p class="empty">Још нема објављених вести.</p>
            @else
                @include('site.partials.ledger', ['articles' => $news])
            @endif
        </section>

        <div class="home-side">
            <section aria-labelledby="dogadjaji">
                <div class="section-head">
                    <h2 id="dogadjaji">Догађаји</h2>
                    <a href="{{ route('dogadjaji.index') }}">Сви догађаји</a>
                </div>

                @forelse ($events as $event)
                    @include('site.partials.event', ['event' => $event])
                @empty
                    <p class="empty">Тренутно нема најављених догађаја.</p>
                @endforelse
            </section>

            @if ($quickLinks->isNotEmpty())
                <section aria-labelledby="brzi-linkovi">
                    <h2 id="brzi-linkovi">Брзи линкови</h2>
                    <ul class="quick-links">
                        @foreach ($quickLinks as $item)
                            <li>@include('site.partials.menu-link', ['item' => $item, 'class' => 'quick-link'])</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>

    @if ($galleries->isNotEmpty())
        <section class="container home-gallery" aria-labelledby="galerija">
            <div class="section-head">
                <h2 id="galerija">Из галерије</h2>
                <a href="{{ route('galerija.index') }}">Цела галерија</a>
            </div>

            <ul class="gallery-grid">
                @foreach ($galleries as $gallery)
                    <li>@include('site.partials.gallery-card', ['gallery' => $gallery])</li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
