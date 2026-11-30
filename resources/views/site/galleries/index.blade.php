{{-- Део 6: Галерија (списак подгалерија). --}}
@extends('site.layout')

@section('title', 'Галерија')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Galleries\GalleryResource::getUrl('create') }}">Нова галерија</a>
        @endpush
    @endadmin

    <div class="container page">
        <header class="page-head">
            <h1>Галерија</h1>
            <p class="lead">Фотографије са школских приредби, такмичења, екскурзија и пројеката.</p>
        </header>

        @if ($galleries->isEmpty())
            <p class="empty">Галерија је још празна.</p>
        @else
            <ul class="gallery-grid">
                @foreach ($galleries as $gallery)
                    <li>@include('site.partials.gallery-card', ['gallery' => $gallery])</li>
                @endforeach
            </ul>

            {{ $galleries->links('site.partials.pagination') }}
        @endif
    </div>
@endsection
