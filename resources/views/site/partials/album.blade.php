{{-- Галерија у списку: прва фотографија и број фотографија. Параметри: $gallery, $heading. --}}
@use('App\Support\Srpski')
@php
    $heading = $heading ?? 'h3';
    $cover = $gallery->images->first();
    // Галерија без својих фотографија је само линк на спољни албум: отвара се одмах.
    $external = ! $gallery->images_count && $gallery->album_url;
@endphp
<a href="{{ $external ? $gallery->album_url : $gallery->url }}" class="album"@if ($external) target="_blank" rel="noopener"@endif>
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
                Спољни албум<span class="sr-only"> (отвара се у новом прозору)</span>
            @else
                {{ $gallery->created_at?->locale('sr_Cyrl')->isoFormat('MMMM YYYY.') }}
            @endif
        </span>
    </div>
</a>
