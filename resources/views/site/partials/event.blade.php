{{--
    Догађај са датумом „као на календару“.
    Параметри: $event, $heading (h2 или h3, подразумевано h3),
    $fullDate (протекли догађај: уместо дана у недељи пише се цео датум).
--}}
@use('App\Support\Srpski')
@php
    $heading = $heading ?? 'h3';
    $details = [];

    if ($event->event_date) {
        $details[] = ($fullDate ?? false) ? Srpski::date($event->event_date) : Srpski::weekday($event->event_date);

        // Време се не исписује ако уредник није унео сат (00:00).
        if ($event->event_date->format('H:i') !== '00:00') {
            $details[] = $event->event_date->format('H.i');
        }
    }

    if ($event->event_location) {
        $details[] = $event->event_location;
    }
@endphp
<a href="{{ $event->url }}" class="event">
    @if ($event->event_date)
        <time class="event-date" datetime="{{ $event->event_date->toDateString() }}"><b>{{ $event->event_date->format('j') }}</b><span>{{ Srpski::shortMonth($event->event_date) }}</span></time>
    @else
        <span class="event-date"><span class="event-date-tbd">датум<br>ускоро</span></span>
    @endif
    <div>
        <{{ $heading }}>{{ $event->title }}</{{ $heading }}>
        @if ($details)
            <p>{{ implode(', ', $details) }}</p>
        @endif
    </div>
</a>
