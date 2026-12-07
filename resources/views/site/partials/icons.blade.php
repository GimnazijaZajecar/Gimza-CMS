{{-- Иконице сајта (App\Support\SiteIcons), једном на страници. --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    @foreach (\App\Support\SiteIcons::SVG as $name => $paths)
        <symbol id="i-{{ $name }}" viewBox="0 0 24 24">{!! $paths !!}</symbol>
    @endforeach
</svg>
