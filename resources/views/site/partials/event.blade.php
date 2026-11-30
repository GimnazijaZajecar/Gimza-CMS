{{--
    Један догађај са датумом „као на календару“.
    Параметри: $event, $heading (h2 или h3, подразумевано h3).
--}}
@php
    $heading = $heading ?? 'h3';
    $details = null;

    if ($event->event_date) {
        $details = $event->event_date->isoFormat('dddd, D. MMMM YYYY.');

        // Време се не исписује ако уредник није унео сат (00:00).
        if ($event->event_date->format('H:i') !== '00:00') {
            $details .= ' у '.$event->event_date->format('H:i');
        }

        if ($event->event_location) {
            $details .= ', '.$event->event_location;
        }
    }
@endphp
<article class="event">
    @if ($event->event_date)
        <time class="event-date" datetime="{{ $event->event_date->toDateString() }}">
            <span class="event-day">{{ $event->event_date->format('j') }}</span>
            <span class="event-month">{{ $event->event_date->isoFormat('MMM') }}</span>
        </time>
    @else
        <span class="event-date"><span class="event-month">датум<br>ускоро</span></span>
    @endif

    <div class="event-body">
        <{{ $heading }} class="event-title"><a href="{{ $event->url }}">{{ $event->title }}</a></{{ $heading }}>

        @if ($details)
            <p class="event-meta">{{ $details }}</p>
        @endif
    </div>
</article>
