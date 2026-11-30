{{--
    Насловна слика чланка. Ако је нема, приказује се лист из свеске
    са категоријом чланка, па чланак без слике и даље лепо изгледа.
--}}
@if ($article->image_url)
    <img src="{{ $article->image_url }}" alt="" @if ($lazy ?? false) loading="lazy" @endif>
@else
    <span class="sheet" aria-hidden="true">
        @if ($article->published_at)
            <span class="sheet-date">{{ $article->published_at->format('j. n. Y.') }}</span>
        @endif
        <span class="sheet-label">{{ $article->category?->name ?? $article->type->getLabel() }}</span>
    </span>
@endif
