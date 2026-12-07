{{-- Галерија у списку: прва фотографија и број фотографија. Параметри: $gallery, $heading. --}}
@use('App\Support\Srpski')
@php
    $heading = $heading ?? 'h3';
    $cover = $gallery->images->first();
@endphp
<a href="{{ $gallery->url }}" class="album">
    <div class="media">
        @if ($cover)
            <img src="{{ $cover->url }}" alt="" loading="lazy">
        @else
            <x-site-icon name="image" />
        @endif
    </div>
    <div>
        <{{ $heading }}>{{ $gallery->title }}</{{ $heading }}>
        <span>
            @if ($gallery->images_count)
                {{ Srpski::plural($gallery->images_count, 'фотографија', 'фотографије', 'фотографија') }}
            @elseif ($gallery->album_url)
                Спољни албум
            @else
                {{ $gallery->created_at?->locale('sr_Cyrl')->isoFormat('MMMM YYYY.') }}
            @endif
        </span>
    </div>
</a>
