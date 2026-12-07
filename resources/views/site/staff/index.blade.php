{{--
    Део 5: Колектив, по групама: администрација, стручни сарадници,
    наставници по стручним већима, помоћно особље и школски одбор.
    Подаци су у панелу: Школа → Колектив (не зависе од налога за панел).
--}}
@extends('site.layout')

@use('App\Enums\StaffGroup')
@use('App\Support\Srpski')

@section('title', 'Колектив')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\StaffMembers\StaffMemberResource::getUrl('index') }}">Уреди колектив</a>
        @endpush
    @endadmin

    <header class="page-hero">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Путања">
                <ol>
                    <li><a href="{{ route('home') }}">Насловна</a></li>
                    <li aria-current="page">Колектив</li>
                </ol>
            </nav>
            <h1>Колектив</h1>
            <p class="page-lead">Запослени у Гимназији Зајечар и чланови школског одбора. Наставници су груписани по стручним већима.</p>
        </div>
    </header>

    <div class="page-body">
        <div class="wrap">
            @if ($sections->isEmpty())
                <p class="empty">Списак запослених се припрема.</p>
            @else
                <nav aria-label="Групе">
                    <ul class="staff-nav">
                        @foreach ($sections as $section)
                            <li><a href="#{{ $section['group']->anchor() }}">{{ $section['group']->getLabel() }} <span>{{ $section['members']->count() }}</span></a></li>
                        @endforeach
                    </ul>
                </nav>

                <div>
                    @foreach ($sections as $section)
                        @php($group = $section['group'])
                        <section class="staff-section" id="{{ $group->anchor() }}" aria-labelledby="{{ $group->anchor() }}-naslov">
                            <h2 id="{{ $group->anchor() }}-naslov">{{ $group->getLabel() }}
                                @if ($section['members']->isNotEmpty())
                                    <small>{{ $group === StaffGroup::SkolskiOdbor
                                        ? Srpski::plural($section['members']->count(), 'члан', 'члана', 'чланова')
                                        : Srpski::plural($section['members']->count(), 'запослени', 'запослена', 'запослених') }}</small>
                                @endif
                            </h2>

                            @if ($section['members']->isEmpty())
                                <p class="notice">Ова група још нема чланова, па је посетиоци не виде. Додајте их у панелу: Школа → Колектив.</p>
                            @elseif ($section['departments']->isNotEmpty())
                                @foreach ($section['departments'] as $department)
                                    <div class="department">
                                        <h3>{{ $department['name'] }} <small>{{ $department['members']->count() }}</small></h3>
                                        <ul class="people">
                                            @foreach ($department['members'] as $person)
                                                @include('site.staff.person', ['person' => $person, 'department' => $department['name']])
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            @else
                                <ul class="people">
                                    @foreach ($section['members'] as $person)
                                        @include('site.staff.person', ['person' => $person, 'department' => null])
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
