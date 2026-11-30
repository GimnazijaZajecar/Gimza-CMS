{{-- Једна ставка менија из CMS-а (страница или линк). --}}
<a
    href="{{ $item->href }}"
    class="{{ $class }}"
    @if ($item->isCurrent()) aria-current="page" @endif
    @if ($item->opensInNewTab()) target="_blank" rel="noopener" @endif
>{{ $item->label }}@if ($item->opensInNewTab())@include('site.partials.icon-external')<span class="visually-hidden"> (отвара се у новом прозору)</span>@endif</a>
