{{--
    Распоред провера свих одељења за једну радну недељу (ред = одељење, колоне = дани).
    Недеље распуста се прескачу при листању.
--}}
@extends('site.layout')

@use('App\Models\SchoolClass')
@use('App\Support\SchoolCalendar')
@use('App\Support\Srpski')

@section('title', 'Распоред писмених и контролних задатака')

@section('content')
    @include('site.exams.header', ['lead' => 'Провере које су професори заказали, за сва одељења, по радним недељама.'])

    <div class="page-body">
        <div class="wrap">
            @include('site.exams.tools')

            <section aria-labelledby="nedelja-naslov">
                <div class="week-bar">
                    <h2 id="nedelja-naslov">
                        {{ $weekNumber ? $weekNumber.'. радна недеља' : 'Недеља' }}
                        <small>{{ SchoolCalendar::weekRange($monday) }} {{ $monday->copy()->addDays(4)->format('Y') }}.@if ($semester), {{ $semester['name'] }}@endif</small>
                    </h2>
                    <nav class="week-nav" aria-label="Друге недеље">
                        <a class="btn btn-secondary btn-sm" href="{{ route('raspored-provera', ['nedelja' => $previousWeek->toDateString()]) }}" rel="prev"><x-site-icon name="arrow-left" />Претходна</a>
                        @unless ($monday->isSameDay($thisWeek))
                            <a class="btn btn-secondary btn-sm" href="{{ route('raspored-provera') }}">Ова недеља</a>
                        @endunless
                        <a class="btn btn-secondary btn-sm" href="{{ route('raspored-provera', ['nedelja' => $nextWeek->toDateString()]) }}" rel="next">Следећа<x-site-icon name="arrow" /></a>
                    </nav>
                </div>

                <div class="grid-scroll exam-wide">
                    <table class="exam-grid">
                        <caption class="sr-only">Провере свих одељења од {{ $monday->format('j.n.') }} до {{ $monday->copy()->addDays(4)->format('j.n.Y.') }}</caption>
                        <colgroup><col class="col-head"><col span="5"></colgroup>
                        <thead>
                            <tr>
                                <th scope="col">Одељење</th>
                                @foreach ($days as $day)
                                    <th scope="col" @class(['is-today' => $day['date']->isToday()])>
                                        {{ Srpski::weekday($day['date']) }}
                                        <small>{{ $day['off'] ?? $day['date']->format('j.n.') }}</small>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        @foreach ($grades as $grade => $gradeClasses)
                            <tbody>
                                <tr class="grade-row"><th colspan="{{ $days->count() + 1 }}" scope="colgroup">{{ SchoolClass::GRADES[$grade] ?? $grade }} разред</th></tr>
                                @foreach ($gradeClasses as $class)
                                    <tr>
                                        <th scope="row">
                                            <a href="{{ route('raspored-provera', ['odeljenje' => $class->id]) }}">{{ $class->name }}</a>
                                            @if ($class->program)
                                                <small>{{ $class->program }}</small>
                                            @endif
                                        </th>
                                        @foreach ($days as $day)
                                            @php
                                                $dayExams = $exams[$class->id][$day['date']->format('Y-m-d')] ?? collect();
                                                $off = $day['off'] ?? SchoolCalendar::dayOffReason($day['date'], $class->grade);
                                            @endphp
                                            <td @class(['is-off' => $off && $dayExams->isEmpty()])>
                                                @if ($off && $dayExams->isEmpty())
                                                    <span class="sr-only">нема наставе</span>
                                                @endif
                                                @foreach ($dayExams as $exam)
                                                    @include('site.exams.chip', ['exam' => $exam])
                                                @endforeach
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </div>

                {{-- На телефону: дан по дан, уместо широке табеле. --}}
                <div class="exam-narrow">
                    @foreach ($days as $day)
                        @php
                            $dayExams = $examsByDay[$day['date']->format('Y-m-d')] ?? collect();
                        @endphp
                        <section @class(['exam-card', 'is-today' => $day['date']->isToday()]) aria-label="{{ Srpski::weekday($day['date']) }} {{ $day['date']->format('j.n.') }}">
                            <h3>{{ Srpski::weekday($day['date']) }} <small>{{ $day['date']->format('j.n.') }}</small></h3>
                            @if ($day['off'])
                                <p class="exam-card-note">Нема наставе: {{ $day['off'] }}.</p>
                            @elseif ($dayExams->isEmpty())
                                <p class="exam-card-note">Нема заказаних провера.</p>
                            @else
                                <ul>
                                    @foreach ($dayExams as $exam)
                                        <li>
                                            <a class="exam-card-class" href="{{ route('raspored-provera', ['odeljenje' => $exam->school_class_id]) }}">{{ $exam->schoolClass?->name }}</a>
                                            @include('site.exams.chip', ['exam' => $exam])
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endforeach
                </div>

                <p class="legend">
                    <span><i class="lg-kontrolni"></i>Контролни задатак</span>
                    <span><i class="lg-pismeni"></i>Писмени задатак</span>
                    <span><i class="lg-off"></i>Нема наставе</span>
                </p>
            </section>
        </div>
    </div>
@endsection
