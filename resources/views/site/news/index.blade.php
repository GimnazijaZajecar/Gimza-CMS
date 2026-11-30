{{-- Део 3: Вести и успеси, са претрагом и филтерима по врсти, категорији и ознаци. --}}
@extends('site.layout')

@use('App\Support\Srpski')

@section('title', 'Новости')

@php
    $typeLabels = ['vest' => 'Вести', 'uspeh' => 'Успеси'];
    $isFiltered = $search !== '' || $type || $category || $tag;
@endphp

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('create') }}">Нови чланак</a>
        @endpush
    @endadmin

    <div class="container page">
        <header class="page-head">
            <h1>Новости</h1>
            <p class="lead">Вести из школе и успеси ученика и професора.</p>
        </header>

        <form class="filters" action="{{ route('vesti.index') }}" method="get">
            <div class="field field-grow">
                <label for="pretraga">Претрага</label>
                <input id="pretraga" type="search" name="pretraga" value="{{ $search }}" placeholder="нпр. такмичење">
            </div>

            <div class="field">
                <label for="vrsta">Врста</label>
                <select id="vrsta" name="vrsta" data-autosubmit>
                    <option value="">Све</option>
                    @foreach ($types as $option)
                        <option value="{{ $option->value }}" @selected($type === $option)>{{ $typeLabels[$option->value] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="kategorija">Категорија</label>
                <select id="kategorija" name="kategorija" data-autosubmit>
                    <option value="">Све категорије</option>
                    @foreach ($categories as $option)
                        <option value="{{ $option->slug }}" @selected($category?->is($option))>{{ $option->name }}</option>
                        @foreach ($option->children as $child)
                            <option value="{{ $child->slug }}" @selected($category?->is($child))>&nbsp;&nbsp;&nbsp;{{ $child->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="oznaka">Ознака</label>
                <select id="oznaka" name="oznaka" data-autosubmit>
                    <option value="">Све ознаке</option>
                    @foreach ($tags as $option)
                        <option value="{{ $option->id }}" @selected($tag?->is($option))>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filters-actions">
                <button class="button" type="submit">Прикажи</button>
                @if ($isFiltered)
                    <a href="{{ route('vesti.index') }}">Поништи филтере</a>
                @endif
            </div>
        </form>

        @if ($articles->isEmpty())
            <p class="empty">
                @if ($isFiltered)
                    Ниједна вест не одговара изабраним условима. Покушајте са другом речи или поништите филтере.
                @else
                    Још нема објављених вести.
                @endif
            </p>
        @else
            <p class="result-count">{{ Srpski::plural($articles->total(), 'чланак', 'чланка', 'чланака') }}</p>

            @include('site.partials.ledger', ['articles' => $articles, 'heading' => 'h2'])

            {{ $articles->links('site.partials.pagination') }}
        @endif
    </div>
@endsection
