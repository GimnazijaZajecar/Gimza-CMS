{{-- Део 4: Догађаји. Чланак врсте „Догађај“ са датумом у будућности је најављен. --}}
@extends('site.layout')

@section('title', 'Догађаји')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('create') }}">Нови догађај</a>
        @endpush
    @endadmin

    <div class="container page">
        <header class="page-head">
            <h1>Догађаји</h1>
            <p class="lead">Школске приредбе, такмичења, предавања и посете: када и где се одржавају.</p>
        </header>

        <section class="events-block" aria-labelledby="najavljeni">
            <h2 id="najavljeni">Најављени догађаји</h2>

            @forelse ($upcoming as $event)
                @include('site.partials.event', ['event' => $event])
            @empty
                <p class="empty">Тренутно нема најављених догађаја.</p>
            @endforelse
        </section>

        @if ($past->total() > 0)
            <section class="events-block" aria-labelledby="protekli">
                <h2 id="protekli">Протекли догађаји</h2>

                @foreach ($past as $event)
                    @include('site.partials.event', ['event' => $event])
                @endforeach

                {{ $past->links('site.partials.pagination') }}
            </section>
        @endif
    </div>
@endsection
