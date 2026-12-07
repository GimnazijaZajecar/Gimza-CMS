{{--
    Распоред провера једног одељења: све радне недеље полугодишта
    (ред = радна недеља, колоне = понедељак–петак). Недеље распуста се не броје.
--}}
@extends('site.layout')

@use('App\Support\SchoolCalendar')
@use('App\Support\Srpski')

@section('title', 'Распоред провера, одељење '.$schoolClass->name)

@php
    $total = $exams->flatten()->count();
    $today = today();
@endphp

@section('content')
    @include('site.exams.header', ['lead' => 'Провере одељења '.$schoolClass->name.' по радним недељама'.($semester ? ', '.$semester['name'] : '').'.'])

    <div class="page-body">
        <div class="wrap">
            @include('site.exams.tools')

            <section aria-labelledby="odeljenje-naslov">
                <div class="week-bar">
                    <h2 id="odeljenje-naslov">
                        Одељење {{ $schoolClass->name }}
                        <small>
                            @if ($semester)
                                {{ Srpski::ucfirst($semester['name']) }}, {{ Srpski::plural($weeks->count(), 'радна недеља', 'радне недеље', 'радних недеља') }},
                            @endif
                            {{ $total ? Srpski::plural($total, 'заказана провера', 'заказане провере', 'заказаних провера') : 'још нема заказаних провера' }}
                        </small>
                    </h2>
                    <nav class="week-nav" aria-label="Приказ">
                        <a class="btn btn-secondary btn-sm" href="{{ route('raspored-provera') }}">Сва одељења ове недеље</a>
                    </nav>
                </div>

                <div class="grid-scroll exam-wide">
                    <table class="exam-grid">
                        <caption class="sr-only">Провере одељења {{ $schoolClass->name }} по радним недељама</caption>
                        <colgroup><col class="col-head"><col span="5"></colgroup>
                        <thead>
                            <tr>
                                <th scope="col">Радна недеља</th>
                                @foreach (['Понедељак', 'Уторак', 'Среда', 'Четвртак', 'Петак'] as $dayName)
                                    <th scope="col">{{ $dayName }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($weeks as $week)
                                @php
                                    $friday = $week['monday']->copy()->addDays(4);
                                    $isCurrent = $today->between($week['monday'], $week['monday']->copy()->addDays(6));
                                @endphp
                                <tr @class(['is-past' => $friday->lt($today), 'is-current' => $isCurrent]) @if ($isCurrent) id="ova-nedelja" @endif>
                                    <th scope="row">
                                        {{ $week['number'] ? $week['number'].'. недеља' : 'Недеља' }}
                                        <small>{{ SchoolCalendar::weekRange($week['monday']) }}@if ($isCurrent), ова недеља@endif</small>
                                    </th>
                                    @foreach ($week['days'] as $day)
                                        @php
                                            $dayExams = $exams[$day['date']->format('Y-m-d')] ?? collect();
                                        @endphp
                                        <td @class(['is-off' => $day['off'] && $dayExams->isEmpty()])>
                                            <span class="day-num">{{ $day['date']->format('j.n.') }}</span>
                                            @if ($day['off'] && $dayExams->isEmpty())
                                                {{ $day['off'] }}
                                            @endif
                                            @foreach ($dayExams as $exam)
                                                @include('site.exams.chip', ['exam' => $exam])
                                            @endforeach
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- На телефону: недеља по недеља, само дани са проверама. --}}
                <ol class="exam-narrow">
                    @foreach ($weeks as $week)
                        @php
                            $weekExams = $week['days']->flatMap(fn (array $day) => $exams[$day['date']->format('Y-m-d')] ?? []);
                            $offReasons = $week['days']->pluck('off')->filter()->unique();
                            $isCurrent = $today->between($week['monday'], $week['monday']->copy()->addDays(6));
                            $isPast = $week['monday']->copy()->addDays(4)->lt($today);
                        @endphp
                        {{-- Протекле недеље без провера се на телефону прескачу. --}}
                        @continue($isPast && $weekExams->isEmpty())
                        <li @class(['exam-card', 'is-past' => $isPast, 'is-today' => $isCurrent])>
                            <h3>{{ $week['number'] ? $week['number'].'. недеља' : 'Недеља' }} <small>{{ SchoolCalendar::weekRange($week['monday']) }}@if ($isCurrent), ова недеља@endif</small></h3>
                            @if ($weekExams->isEmpty())
                                <p class="exam-card-note">Нема заказаних провера.</p>
                            @else
                                <ul>
                                    @foreach ($weekExams as $exam)
                                        <li>
                                            <span class="exam-card-class">{{ Srpski::weekday($exam->date) }} {{ $exam->date->format('j.n.') }}</span>
                                            @include('site.exams.chip', ['exam' => $exam])
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($offReasons->isNotEmpty())
                                <p class="exam-card-note">Без наставе: {{ $offReasons->join(', ') }}.</p>
                            @endif
                        </li>
                    @endforeach
                </ol>

                <p class="legend">
                    <span><i class="lg-kontrolni"></i>Контролни задатак</span>
                    <span><i class="lg-pismeni"></i>Писмени задатак</span>
                    <span><i class="lg-off"></i>Нема наставе</span>
                </p>
            </section>
        </div>
    </div>
@endsection
