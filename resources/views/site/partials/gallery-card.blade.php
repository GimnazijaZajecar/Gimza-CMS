{{-- Подгалерија у списку: прва слика или лист на квадратиће са годином. --}}
@use('App\Support\Srpski')
@php($cover = $gallery->images->first())
<a class="gallery-card" href="{{ $gallery->url }}">
    <span class="gallery-cover">
        @if ($cover)
            <img src="{{ $cover->url }}" alt="" loading="lazy">
        @else
            <span class="gallery-placeholder grid-paper" aria-hidden="true">
                <span>{{ $gallery->created_at?->format('Y') }}</span>
            </span>
        @endif
    </span>
    <span class="gallery-title">{{ $gallery->title }}</span>
    <span class="gallery-meta">
        @if ($gallery->images_count)
            {{ Srpski::plural($gallery->images_count, 'фотографија', 'фотографије', 'фотографија') }}
        @elseif ($gallery->album_url)
            Спољни албум
        @else
            {{ $gallery->created_at?->isoFormat('MMMM YYYY.') }}
        @endif
    </span>
</a>
