{{-- Насловна слика чланка или, ако је нема, иконица врсте чланка. --}}
@php
    $icon = match ($article->type) {
        \App\Enums\ArticleType::Dogadjaj => 'calendar',
        \App\Enums\ArticleType::Projekat => 'layers',
        \App\Enums\ArticleType::Uspeh => 'check',
        default => 'image',
    };
@endphp
<div class="media">
    @if ($article->image_url)
        <img src="{{ $article->image_url }}" alt="" @if ($lazy ?? true) loading="lazy" @endif>
    @else
        <x-site-icon :name="$icon" />
    @endif
</div>
