{{-- Део 4: Догађаји. Чланак врсте „Догађај“ са датумом у будућности је најављен. --}}
@extends('site.layout')

@section('title', 'Догађаји')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('create') }}">Нови догађај</a>
        @endpush
    @endadmin

    <header class="page-hero">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Путања">
                <ol>
                    <li><a href="{{ route('home') }}">Насловна</a></li>
                    <li aria-current="page">Догађаји</li>
                </ol>
            </nav>
            <h1>Догађаји</h1>
            <p class="page-lead">Школске приредбе, такмичења, предавања и посете: када и где се одржавају.</p>
        </div>
    </header>

    <div class="page-body">
        <div class="wrap">
            <section aria-labelledby="najavljeni">
                <h2 class="block-title" id="najavljeni">Најављени догађаји</h2>

                @if ($upcoming->isNotEmpty())
                    <ul class="events-grid events-on-bg">
                        @foreach ($upcoming as $event)
                            <li>@include('site.partials.event', ['event' => $event, 'fullDate' => false])</li>
                        @endforeach
                    </ul>
                @else
                    <p class="empty">Тренутно нема најављених догађаја.</p>
                @endif
            </section>

            @if ($past->total() > 0)
                <section aria-labelledby="protekli">
                    <h2 class="block-title" id="protekli">Протекли догађаји</h2>

                    <ul class="event-list">
                        @foreach ($past as $event)
                            <li>@include('site.partials.event', ['event' => $event, 'fullDate' => true])</li>
                        @endforeach
                    </ul>

                    {{ $past->links('site.partials.pagination') }}
                </section>
            @endif
        </div>
    </div>
@endsection
