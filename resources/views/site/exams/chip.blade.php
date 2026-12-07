{{-- Једна провера у ћелији табеле. --}}
<span class="exam-chip is-{{ $exam->type->value }}">
    <b>{{ $exam->subject?->name }}</b>
    <small>{{ $exam->type->shortLabel() }}@if ($exam->period), {{ $exam->period }}. час @endif @if ($withClass ?? false), {{ $exam->schoolClass?->name }}@endif</small>
</span>
