{{-- Део 6: Галерија. Свака галерија је засебна, без подгалерија. --}}
@extends('site.layout')

@section('title', 'Галерија')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Galleries\GalleryResource::getUrl('create') }}">Нова галерија</a>
        @endpush
    @endadmin

    <header class="page-hero">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Путања">
                <ol>
                    <li><a href="{{ route('home') }}">Насловна</a></li>
                    <li aria-current="page">Галерија</li>
                </ol>
            </nav>
            <h1>Галерија</h1>
            <p class="page-lead">Фотографије са школских приредби, такмичења, екскурзија и пројеката.</p>
        </div>
    </header>

    <div class="page-body">
        <div class="wrap">
            @if ($galleries->isEmpty())
                <p class="empty">Галерија је још празна.</p>
            @else
                <ul class="albums">
                    @foreach ($galleries as $gallery)
                        <li>@include('site.partials.album', ['gallery' => $gallery, 'heading' => 'h2'])</li>
                    @endforeach
                </ul>

                {{ $galleries->links('site.partials.pagination') }}
            @endif
        </div>
    </div>
@endsection
