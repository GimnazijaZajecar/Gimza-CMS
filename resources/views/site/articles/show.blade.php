{{--
    Делови 3, 4 и 6: страница једне вести, догађаја или пројекта.
    Редослед: подаци о догађају, слика, текст, тагови, па документа као последња ставка.
--}}
@extends('site.layout')

@use('App\Enums\ArticleType')
@use('App\Support\Srpski')

@section('title', $article->title)
@section('description', $article->excerpt)
@section('share_type', 'article')
@if ($article->image_url)
    @section('share_image', $article->image_url)
@endif

@php
    // Одељак сајта коме чланак припада (за путању на врху странице).
    [$sectionLabel, $sectionUrl, $relatedLabel] = match ($article->type) {
        ArticleType::Dogadjaj => ['Догађаји', route('dogadjaji.index'), 'Други догађаји'],
        ArticleType::Projekat => ['Пројекти', $article->pages->firstWhere('is_active', true)?->path, 'Други пројекти'],
        default => ['Новости', route('vesti.index'), 'Још новости'],
    };
    $category = $article->category;
    $categoryUrl = $category ? route('vesti.index', $category->parent
        ? ['kategorija' => $category->parent->slug, 'podkategorija' => $category->slug]
        : ['kategorija' => $category->slug]) : null;
@endphp

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('edit', ['record' => $article]) }}">Уреди овај чланак</a>
        @endpush
    @endadmin

    <header class="page-hero">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Путања">
                <ol>
                    <li><a href="{{ route('home') }}">Насловна</a></li>
                    @if ($sectionUrl)
                        <li><a href="{{ $sectionUrl }}">{{ $sectionLabel }}</a></li>
                    @endif
                    <li aria-current="page">{{ $article->title }}</li>
                </ol>
            </nav>

            @unless ($article->isPublished())
                <p class="notice">Овај чланак има статус „{{ $article->status->getLabel() }}“, па га посетиоци не виде. Видите га зато што сте пријављени као администратор.</p>
            @endunless

            <div class="meta">
                <span class="chip chip-ink">{{ $article->type->getLabel() }}</span>
                @if ($category)
                    @if ($article->type === ArticleType::Vest || $article->type === ArticleType::Uspeh)
                        <a class="chip" href="{{ $categoryUrl }}">{{ $category->full_name }}</a>
                    @else
                        <span class="chip">{{ $category->full_name }}</span>
                    @endif
                @endif
                @if ($article->published_at)
                    <time datetime="{{ $article->published_at->toDateString() }}">{{ Srpski::date($article->published_at) }}</time>
                @endif
            </div>
            <h1>{{ $article->title }}</h1>
        </div>
    </header>

    <div class="page-body">
        <div class="wrap">
            <article class="article-wrap">
                @if ($article->type === ArticleType::Dogadjaj && $article->event_date)
                    <dl class="facts">
                        <div>
                            <dt><x-site-icon name="calendar" />Датум</dt>
                            <dd>{{ Srpski::weekday($article->event_date) }}, {{ Srpski::date($article->event_date) }}</dd>
                        </div>
                        @if ($article->event_date->format('H:i') !== '00:00')
                            <div>
                                <dt><x-site-icon name="clock" />Почетак</dt>
                                <dd>{{ $article->event_date->format('H.i') }}</dd>
                            </div>
                        @endif
                        @if ($article->event_location)
                            <div>
                                <dt><x-site-icon name="pin" />Место</dt>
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
                    {!! \App\Support\SiteHtml::content($article->description) !!}
                </div>

                @if ($article->type === ArticleType::Projekat && $article->external_url)
                    <p class="article-section">
                        <a class="btn btn-primary" href="{{ $article->external_url }}" target="_blank" rel="noopener">Сајт пројекта<x-site-icon name="external" /><span class="sr-only"> (отвара се у новом прозору)</span></a>
                    </p>
                @endif

                @if ($article->tags->isNotEmpty())
                    <section class="article-section" aria-labelledby="tagovi">
                        <h2 id="tagovi">Тагови</h2>
                        <ul class="tag-list">
                            @foreach (Srpski::sort($article->tags, fn ($tag) => $tag->name) as $tag)
                                <li><a href="{{ route('vesti.index', ['tag' => $tag->id]) }}">{{ $tag->name }}</a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($article->files->isNotEmpty())
                    @include('site.partials.documents', ['files' => $article->files])
                @endif
            </article>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <section class="related" aria-labelledby="slicno">
            <div class="wrap">
                <div class="section-head">
                    <h2 id="slicno">{{ $relatedLabel }}</h2>
                    @if ($sectionUrl)
                        <a href="{{ $sectionUrl }}" class="text-link">{{ $sectionLabel }} <x-site-icon name="arrow" /></a>
                    @endif
                </div>
                <div class="related-grid">
                    @foreach ($related as $item)
                        @include('site.partials.news-item', ['article' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
