{{-- Део 6: Једна подгалерија. Слике се увећавају кликом (public/js/site.js). --}}
@extends('site.layout')

@use('App\Support\Srpski')

@section('title', $gallery->title)

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Galleries\GalleryResource::getUrl('edit', ['record' => $gallery]) }}">Уреди галерију</a>
        @endpush
    @endadmin

    @php($count = $gallery->images->count())

    <div class="container page">
        @unless ($gallery->is_active)
            <p class="notice">Ова галерија није видљива на сајту. Видите је зато што сте пријављени као администратор.</p>
        @endunless

        <nav class="breadcrumbs" aria-label="Путања">
            <ol>
                <li><a href="{{ route('home') }}">Насловна</a></li>
                <li><a href="{{ route('galerija.index') }}">Галерија</a></li>
                <li aria-current="page">{{ $gallery->title }}</li>
            </ol>
        </nav>

        <header class="page-head">
            <h1>{{ $gallery->title }}</h1>
            <p class="lead lead-parts">
                <span>{{ $gallery->created_at?->isoFormat('MMMM YYYY.') }}</span>
                @if ($count)
                    <span>{{ Srpski::plural($count, 'фотографија', 'фотографије', 'фотографија') }}</span>
                @endif
            </p>
        </header>

        @if ($gallery->description)
            <div class="prose gallery-description">{!! nl2br(e($gallery->description)) !!}</div>
        @endif

        @if ($count)
            <ul class="photo-grid">
                @foreach ($gallery->images as $image)
                    <li>
                        <a href="{{ $image->url }}" data-lightbox>
                            <img src="{{ $image->url }}" alt="Фотографија {{ $loop->iteration }} од {{ $count }}" loading="lazy">
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($gallery->album_url)
            <p>
                <a class="button" href="{{ $gallery->album_url }}" target="_blank" rel="noopener">
                    {{ $count ? 'Све фотографије у албуму' : 'Отвори албум' }} @include('site.partials.icon-external')<span class="visually-hidden"> (отвара се у новом прозору)</span>
                </a>
            </p>
        @elseif (! $count)
            <p class="empty">У овој галерији још нема фотографија.</p>
        @endif
    </div>
@endsection
