{{-- Део 6: Једна галерија. Фотографије се увећавају кликом (public/js/site.js). --}}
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

    <header class="page-hero">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Путања">
                <ol>
                    <li><a href="{{ route('home') }}">Насловна</a></li>
                    <li><a href="{{ route('galerija.index') }}">Галерија</a></li>
                    <li aria-current="page">{{ $gallery->title }}</li>
                </ol>
            </nav>

            @unless ($gallery->is_active)
                <p class="notice">Ова галерија није видљива на сајту. Видите је зато што сте пријављени као администратор.</p>
            @endunless

            <div class="meta">
                @if ($count)
                    <span class="chip">{{ Srpski::plural($count, 'фотографија', 'фотографије', 'фотографија') }}</span>
                @endif
                <span>{{ $gallery->created_at?->locale('sr_Cyrl')->isoFormat('MMMM YYYY.') }}</span>
            </div>
            <h1>{{ $gallery->title }}</h1>
            @if ($gallery->description)
                <p class="page-lead">{!! nl2br(e($gallery->description)) !!}</p>
            @endif
        </div>
    </header>

    <div class="page-body">
        <div class="wrap">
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
                    <a class="btn btn-primary" href="{{ $gallery->album_url }}" target="_blank" rel="noopener">
                        {{ $count ? 'Све фотографије у албуму' : 'Отвори албум' }}<x-site-icon name="external" /><span class="sr-only"> (отвара се у новом прозору)</span>
                    </a>
                </p>
            @elseif (! $count)
                <p class="empty">У овој галерији још нема фотографија.</p>
            @endif
        </div>
    </div>
@endsection
