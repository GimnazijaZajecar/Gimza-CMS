{{--
    Део 3: Новости (вести и успеси) са претрагом и филтерима.
    Претрага ради и на ћирилици и на латиници. Поткатегорија зависи од категорије.
--}}
@extends('site.layout')

@use('App\Support\Srpski')

@php
    // Наслов картице: категорија, таг и страна, да се стране списка разликују у претрази.
    $titleParts = array_filter([$subcategory?->name ?? $category?->name, $tag?->name, $search !== '' ? '„'.$search.'“' : null]);
    $pageTitle = 'Новости'.($titleParts ? ': '.implode(', ', $titleParts) : '').($articles->currentPage() > 1 ? ($titleParts ? ', ' : ': ').'страна '.$articles->currentPage() : '');
@endphp

@section('title', $pageTitle)

@php
    $typeLabels = ['vest' => 'Вести', 'uspeh' => 'Успеси'];
    $isFiltered = $search !== '' || $type || $category || $tag;
    $subcategories = $category?->children ?? collect();
@endphp

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('create') }}">Нови чланак</a>
        @endpush
    @endadmin

    <header class="page-hero">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Путања">
                <ol>
                    <li><a href="{{ route('home') }}">Насловна</a></li>
                    <li aria-current="page">Новости</li>
                </ol>
            </nav>
            <h1>Новости</h1>
            <p class="page-lead">Вести из школе и успеси ученика и професора.</p>
        </div>
    </header>

    <div class="page-body">
        <div class="wrap">
            <form class="filters" action="{{ route('vesti.index') }}" method="get" style="--filter-cols: 4" aria-label="Претрага и филтери">
                <div class="field field-search">
                    <label for="pretraga">Претрага</label>
                    <input class="input input-search" id="pretraga" type="search" name="pretraga" value="{{ $search }}" placeholder="ћирилицом или латиницом">
                </div>

                <div class="field">
                    <label for="vrsta">Врста</label>
                    <select class="select" id="vrsta" name="vrsta" data-autosubmit>
                        <option value="">Све</option>
                        @foreach ($types as $option)
                            <option value="{{ $option->value }}" @selected($type === $option)>{{ $typeLabels[$option->value] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="kategorija">Категорија</label>
                    <select class="select" id="kategorija" name="kategorija" data-autosubmit data-clears="podkategorija">
                        <option value="">Све категорије</option>
                        @foreach ($categories as $option)
                            <option value="{{ $option->slug }}" @selected($category?->is($option))>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="podkategorija">Поткатегорија</label>
                    <select class="select" id="podkategorija" name="podkategorija" data-autosubmit @disabled($subcategories->isEmpty())>
                        @if (! $category)
                            <option value="">Прво изаберите категорију</option>
                        @elseif ($subcategories->isEmpty())
                            <option value="">Нема поткатегорија</option>
                        @else
                            <option value="">Све поткатегорије</option>
                            @foreach ($subcategories as $option)
                                <option value="{{ $option->slug }}" @selected($subcategory?->is($option))>{{ $option->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="field">
                    <label for="tag">Таг</label>
                    <select class="select" id="tag" name="tag" data-autosubmit>
                        <option value="">Сви тагови</option>
                        @foreach ($tags as $option)
                            <option value="{{ $option->id }}" @selected($tag?->is($option))>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filters-actions">
                    <button class="btn btn-primary" type="submit">Прикажи</button>
                    @if ($isFiltered)
                        <a class="filters-reset" href="{{ route('vesti.index') }}">Поништи</a>
                    @endif
                </div>
            </form>

            <section aria-label="Резултати">
                @if ($articles->isEmpty())
                    <div class="empty">
                        @if ($isFiltered)
                            <strong>Ниједна вест не одговара изабраним условима.</strong>
                            Покушајте са другом речи или поништите филтере.
                            <div><a class="text-link" href="{{ route('vesti.index') }}">Прикажи све новости</a></div>
                        @else
                            <strong>Још нема објављених вести.</strong>
                        @endif
                    </div>
                @else
                    <p class="result-count" role="status">{{ Srpski::plural($articles->total(), 'чланак', 'чланка', 'чланака') }}</p>

                    <div class="article-list">
                        @foreach ($articles as $article)
                            @include('site.partials.news-item', ['article' => $article, 'heading' => 'h2'])
                        @endforeach
                    </div>

                    {{ $articles->links('site.partials.pagination') }}
                @endif
            </section>
        </div>
    </div>
@endsection
