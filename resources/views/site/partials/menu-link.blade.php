{{-- Једна ставка менија из CMS-а (страница или линк). Иконица спољног линка остаје уз последњу реч. --}}
@php
    $label = $item->label;
    $space = mb_strrpos($label, ' ');
    $head = $space === false ? '' : mb_substr($label, 0, $space + 1);
    $tail = $space === false ? $label : mb_substr($label, $space + 1);
@endphp
<a
    href="{{ $item->href }}"
    @if ($class) class="{{ $class }}" @endif
    @if ($item->isCurrent()) aria-current="page" @endif
    @if ($item->opensInNewTab()) target="_blank" rel="noopener" @endif
>@if ($item->opensInNewTab()){{ $head }}<span class="nowrap">{{ $tail }}<x-site-icon name="external" class="ext" /></span><span class="sr-only"> (отвара се у новом прозору)</span>@else{{ $label }}@endif</a>
