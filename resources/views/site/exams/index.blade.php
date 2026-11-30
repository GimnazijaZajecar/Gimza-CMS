{{--
    Распоред писмених и контролних задатака. Провере које професори закажу
    у панелу (Школа → Распоред провера) овде се виде одмах, по недељама.
--}}
@extends('site.layout')

@use('App\Support\Srpski')

@section('title', 'Распоред писмених и контролних задатака')

@php
    $words = [1 => 'једну', 2 => 'две', 3 => 'три', 4 => 'четири', 5 => 'пет'];
    $perDay = ($words[$maxPerDay] ?? $maxPerDay).' '.Srpski::plural($maxPerDay, 'проверу', 'провере', 'провера', withCount: false);
    $perWeek = ($words[$maxPerWeek] ?? $maxPerWeek).' '.Srpski::plural($maxPerWeek, 'проверу', 'провере', 'провера', withCount: false);
@endphp

@section('content')
    @auth
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Exams\ExamResource::getUrl('create') }}">Закажи проверу</a>
        @endpush
    @endauth

    <div class="container page">
        <header class="page-head">
            <h1>Распоред писмених и контролних задатака</h1>
            <p class="lead">Провере које су професори заказали, од данашњег дана, по недељама.</p>
        </header>

        <div class="exam-top">
            <form class="filters" action="{{ route('raspored-provera') }}" method="get">
                <div class="field">
                    <label for="odeljenje">Одељење</label>
                    <select id="odeljenje" name="odeljenje" data-autosubmit>
                        <option value="">Сва одељења</option>
                        @foreach ($classes as $option)
                            <option value="{{ $option->id }}" @selected($schoolClass?->is($option))>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filters-actions">
                    <button class="button" type="submit">Прикажи</button>
                    @if ($schoolClass)
                        <a href="{{ route('raspored-provera') }}">Сва одељења</a>
                    @endif
                </div>
            </form>

            <aside class="rules" aria-labelledby="pravila">
                <h2 id="pravila">Правила распореда</h2>
                <ul>
                    <li>Одељење има највише {{ $perDay }} дневно и {{ $perWeek }} недељно.</li>
                    <li>Провере се заказују само радним данима.</li>
                </ul>
                @if ($spreadsheet)
                    <a href="{{ route('dokumenta.show', $spreadsheet->slug) }}">Преузми распоред у Excel табели</a>
                @endif
            </aside>
        </div>

        @forelse ($weeks as $weekStart => $exams)
            @php($monday = \Illuminate\Support\Carbon::parse($weekStart))
            <section class="week" aria-labelledby="nedelja-{{ $weekStart }}">
                <h2 class="week-title" id="nedelja-{{ $weekStart }}">
                    Недеља {{ $monday->format('j.n.') }} – {{ $monday->copy()->addDays(4)->format('j.n.Y.') }}
                </h2>

                <table class="table table-exams">
                    <thead>
                        <tr>
                            <th scope="col">Дан</th>
                            <th scope="col">Одељење</th>
                            <th scope="col">Предмет</th>
                            <th scope="col">Провера</th>
                            <th scope="col">Час</th>
                            <th scope="col">Професор</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($exams as $exam)
                            <tr>
                                <td data-label="Дан">
                                    <span><span class="exam-day">{{ $exam->date->isoFormat('dddd') }}</span> {{ $exam->date->format('j.n.') }}</span>
                                </td>
                                <td data-label="Одељење">{{ $exam->schoolClass?->name }}</td>
                                <td data-label="Предмет">{{ $exam->subject?->name }}</td>
                                <td data-label="Провера"><span class="exam-type exam-{{ $exam->type->value }}">{{ $exam->type->getLabel() }}</span></td>
                                <td data-label="Час">{{ $exam->period ? $exam->period.'.' : '–' }}</td>
                                <td data-label="Професор">{{ $exam->professor?->full_name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @empty
            <p class="empty">
                @if ($schoolClass)
                    Одељење {{ $schoolClass->name }} нема заказаних провера од данас.
                @else
                    Још нема заказаних провера. Професори их заказују у панелу за уређивање.
                @endif
            </p>
        @endforelse
    </div>
@endsection
