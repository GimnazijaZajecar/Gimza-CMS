{{--
    Део 7: Страница из CMS-а. Страница нема свој текст: приказује чланке
    изабране у формулару, редом. „Текст за страницу“ се приказује цео,
    а остале врсте (вест, пројекат...) као списак са линковима.
--}}
@extends('site.layout')

@use('App\Enums\ArticleType')

@section('title', $page->title)

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Pages\PageResource::getUrl('edit', ['record' => $page]) }}">Уреди страницу</a>
        @endpush
    @endadmin

    <div class="container page">
        @unless ($page->is_active)
            <p class="notice">Ова страница није видљива на сајту. Видите је зато што сте пријављени као администратор.</p>
        @endunless

        <nav class="breadcrumbs" aria-label="Путања">
            <ol>
                <li><a href="{{ route('home') }}">Насловна</a></li>
                @if ($page->parent)
                    <li><a href="{{ $page->parent->path }}">{{ $page->parent->title }}</a></li>
                @endif
                <li aria-current="page">{{ $page->title }}</li>
            </ol>
        </nav>

        <div @class(['page-layout', 'has-section-nav' => $sectionPages->isNotEmpty()])>
            @if ($sectionPages->isNotEmpty())
                <nav class="section-nav" aria-label="{{ $section->title }}">
                    <a class="section-nav-title" href="{{ $section->path }}" @if ($section->is($page)) aria-current="page" @endif>{{ $section->title }}</a>
                    <ul>
                        @foreach ($sectionPages as $item)
                            <li><a href="{{ $item->path }}" @if ($item->is($page)) aria-current="page" @endif>{{ $item->title }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            <div class="page-main">
                <header class="page-head">
                    <h1>{{ $page->title }}</h1>
                </header>

                {{-- Узастопни чланци који нису „Текст за страницу“ иду у један списак. --}}
                @foreach ($articles->chunkWhile(fn ($article, $key, $chunk) => $article->type !== ArticleType::Tekst && $chunk->last()->type !== ArticleType::Tekst) as $block)
                    @if ($block->first()->type === ArticleType::Tekst)
                        @php($text = $block->first())
                        <section class="page-text">
                            @unless ($text->isPublished())
                                <p class="notice">Текст „{{ $text->title }}“ има статус „{{ $text->status->getLabel() }}“, па га посетиоци не виде.</p>
                            @endunless

                            @if (mb_strtolower($text->title) !== mb_strtolower($page->title))
                                <h2>{{ $text->title }}</h2>
                            @endif

                            <div class="prose">
                                {!! str($text->description)->sanitizeHtml() !!}
                            </div>
                        </section>
                    @else
                        <div class="page-list">
                            @include('site.partials.ledger', ['articles' => $block, 'heading' => 'h2'])
                        </div>
                    @endif
                @endforeach

                @if ($articles->isEmpty() && $children->isNotEmpty())
                    <ul class="child-pages">
                        @foreach ($children as $child)
                            <li><a href="{{ $child->path }}">{{ $child->title }}</a></li>
                        @endforeach
                    </ul>
                @elseif ($articles->isEmpty())
                    <p class="empty">Садржај ове странице се припрема.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
