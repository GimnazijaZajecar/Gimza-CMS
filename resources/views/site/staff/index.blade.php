{{-- Део 5: Наставници. Списак се прави од налога у CMS-у (Школа → Корисници). --}}
@extends('site.layout')

@use('App\Support\Srpski')

@section('title', 'Колектив')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl('index') }}">Уреди кориснике</a>
        @endpush
    @endadmin

    <div class="container page">
        <header class="page-head">
            <h1>Колектив</h1>
            <p class="lead">Професори и стручни сарадници Гимназије Зајечар.</p>
        </header>

        <form class="filters" action="{{ route('kolektiv') }}" method="get">
            <div class="field">
                <label for="predmet">Предмет</label>
                <select id="predmet" name="predmet" data-autosubmit>
                    <option value="">Сви предмети</option>
                    @foreach ($subjects as $option)
                        <option value="{{ $option->id }}" @selected($subject?->is($option))>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filters-actions">
                <button class="button" type="submit">Прикажи</button>
                @if ($subject)
                    <a href="{{ route('kolektiv') }}">Прикажи све</a>
                @endif
            </div>
        </form>

        @if ($staff->isEmpty())
            <p class="empty">Нема запослених за изабрани предмет.</p>
        @else
            <p class="result-count">
                @if ($subject)
                    {{ $subject->name }}: {{ Srpski::plural($staff->count(), 'професор', 'професора', 'професора') }}
                @else
                    {{ Srpski::plural($staff->count(), 'запослени', 'запослена', 'запослених') }}
                @endif
            </p>

            <ul class="people">
                @foreach ($staff as $person)
                    <li class="person">
                        @if ($photo = $person->getFilamentAvatarUrl())
                            <img class="person-photo" src="{{ $photo }}" alt="" loading="lazy">
                        @else
                            <span class="person-photo person-initials" aria-hidden="true">{{ $person->initials }}</span>
                        @endif

                        <div>
                            <h2 class="person-name">{{ $person->full_name }}</h2>
                            @if ($person->title)
                                <p class="person-title">{{ $person->title }}</p>
                            @endif
                            @if ($person->subjects->isNotEmpty())
                                <p class="person-subjects">Предаје: {{ Srpski::sort($person->subjects, fn ($item) => $item->name)->pluck('name')->join(', ') }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
