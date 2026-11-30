{{-- Делови 3, 4 и 6: страница једне вести, догађаја или пројекта. --}}
@extends('site.layout')

@use('App\Enums\ArticleType')

@section('title', $article->title)
@section('description', $article->excerpt)

@php
    // Одељак сајта коме чланак припада (за путању на врху странице).
    [$sectionLabel, $sectionUrl, $relatedLabel] = match ($article->type) {
        ArticleType::Dogadjaj => ['Догађаји', route('dogadjaji.index'), 'Други догађаји'],
        ArticleType::Projekat => ['Пројекти', $article->pages->firstWhere('is_active', true)?->path, 'Други пројекти'],
        default => ['Новости', route('vesti.index'), 'Још вести'],
    };
@endphp

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('edit', ['record' => $article]) }}">Уреди овај чланак</a>
        @endpush
    @endadmin

    <article class="container page article">
        @unless ($article->isPublished())
            <p class="notice">Овај чланак има статус „{{ $article->status->getLabel() }}“, па га посетиоци не виде. Видите га зато што сте пријављени као администратор.</p>
        @endunless

        <nav class="breadcrumbs" aria-label="Путања">
            <ol>
                <li><a href="{{ route('home') }}">Насловна</a></li>
                @if ($sectionUrl)
                    <li><a href="{{ $sectionUrl }}">{{ $sectionLabel }}</a></li>
                @endif
                <li aria-current="page">{{ $article->title }}</li>
            </ol>
        </nav>

        <header class="article-head">
            <p class="meta">
                <span class="tag tag-{{ $article->type->value }}">{{ $article->type->getLabel() }}</span>
                @if ($article->published_at)
                    <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->isoFormat('D. MMMM YYYY.') }}</time>
                @endif
                @if ($article->category)
                    <a href="{{ route('vesti.index', ['kategorija' => $article->category->slug]) }}">{{ $article->category->full_name }}</a>
                @endif
            </p>
            <h1>{{ $article->title }}</h1>
        </header>

        @if ($article->type === ArticleType::Dogadjaj && $article->event_date)
            <dl class="facts">
                <div>
                    <dt>Датум</dt>
                    <dd>{{ $article->event_date->isoFormat('dddd, D. MMMM YYYY.') }}</dd>
                </div>
                @if ($article->event_date->format('H:i') !== '00:00')
                    <div>
                        <dt>Почетак</dt>
                        <dd>{{ $article->event_date->format('H:i') }}</dd>
                    </div>
                @endif
                @if ($article->event_location)
                    <div>
                        <dt>Место</dt>
                        <dd>{{ $article->event_location }}</dd>
                    </div>
                @endif
            </dl>
        @endif

        @if ($article->image_url)
            <figure class="article-image">
                <img src="{{ $article->image_url }}" alt="">
            </figure>
        @endif

        <div class="prose">
            {!! str($article->description)->sanitizeHtml() !!}
        </div>

        @if ($article->type === ArticleType::Projekat && $article->external_url)
            <p class="article-actions">
                <a class="button" href="{{ $article->external_url }}" target="_blank" rel="noopener">Сајт пројекта @include('site.partials.icon-external')<span class="visually-hidden"> (отвара се у новом прозору)</span></a>
            </p>
        @endif

        @if ($article->tags->isNotEmpty())
            <section class="article-tags" aria-label="Ознаке">
                <ul class="tag-list">
                    @foreach ($article->tags as $tag)
                        <li><a href="{{ route('vesti.index', ['oznaka' => $tag->id]) }}">{{ $tag->name }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>

    @if ($related->isNotEmpty())
        <section class="container related" aria-labelledby="slicno">
            <h2 id="slicno">{{ $relatedLabel }}</h2>
            @include('site.partials.ledger', ['articles' => $related])
        </section>
    @endif
@endsection
