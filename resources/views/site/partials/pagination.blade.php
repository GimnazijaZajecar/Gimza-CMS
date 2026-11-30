{{-- Странице списка (уместо подразумеваног изгледа који тражи Tailwind). --}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Странице списка">
        @if ($paginator->onFirstPage())
            <span class="pagination-step is-disabled">Претходна</span>
        @else
            <a class="pagination-step" href="{{ $paginator->previousPageUrl() }}" rel="prev">Претходна</a>
        @endif

        <ol class="pagination-pages">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pagination-gap">…</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="pagination-page" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="pagination-page" href="{{ $url }}" aria-label="Страна {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ol>

        @if ($paginator->hasMorePages())
            <a class="pagination-step" href="{{ $paginator->nextPageUrl() }}" rel="next">Следећа</a>
        @else
            <span class="pagination-step is-disabled">Следећа</span>
        @endif
    </nav>
@endif
