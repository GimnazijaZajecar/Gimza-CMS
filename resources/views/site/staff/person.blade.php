{{-- Један члан колектива: фотографија или иницијали, име, звање и предмети. --}}
@use('App\Support\Srpski')
<li class="person">
    @if ($person->photo_url)
        <img class="person-photo" src="{{ $person->photo_url }}" alt="" loading="lazy">
    @else
        <span class="person-photo person-initials" aria-hidden="true">{{ $person->initials }}</span>
    @endif
    <div>
        <p class="person-name">{{ $person->full_name }}</p>
        @if ($person->title)
            <p class="person-role">{{ $person->title }}</p>
        @endif
        @php
            // У стручном већу се не понавља предмет по коме је веће добило име.
            $subjects = Srpski::sort($person->subjects, fn ($subject) => $subject->name)->pluck('name');
            $showSubjects = $subjects->isNotEmpty() && $subjects->all() !== [$department ?? null];
        @endphp
        @if ($showSubjects)
            <p class="person-role">{{ $subjects->join(', ') }}</p>
        @endif
    </div>
</li>
