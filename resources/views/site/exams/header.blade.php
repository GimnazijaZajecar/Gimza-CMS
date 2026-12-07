{{-- Наслов странице распореда провера. Параметар: $lead. --}}
@auth
    @push('admin-links')
        <a href="{{ \App\Filament\Resources\Exams\ExamResource::getUrl('create') }}">Закажи проверу</a>
    @endpush
@endauth

<header class="page-hero">
    <div class="wrap">
        <nav class="breadcrumbs" aria-label="Путања">
            <ol>
                <li><a href="{{ route('home') }}">Насловна</a></li>
                <li aria-current="page">Распоред провера</li>
            </ol>
        </nav>
        <h1>Распоред писмених и контролних задатака</h1>
        <p class="page-lead">{{ $lead }}</p>
    </div>
</header>
