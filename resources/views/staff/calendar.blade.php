@extends('layout')
@section('title', 'Court calendar')
@section('page-class', 'calendar-page')
@section('content')
    @php
        $walkthroughEligible = \App\Services\VenueContext::onApp() && $venue->self_service && \App\Services\VenueContext::role()==='owner';
        $autoWalkthrough = $walkthroughEligible && (int)session('walkthrough_venue_id',0)===(int)$venue->id;
        $walkthrough = $walkthroughEligible ? \App\Services\WalkthroughVideo::source() : null;
    @endphp
    <header class="section-heading page-heading calendar-heading">
        <div><p class="venue-name">{{ $venue->name }}</p><h1>Court calendar</h1></div>
        <div class="actions">
            @if($walkthrough)
                <button type="button" class="secondary" data-walkthrough-open aria-haspopup="dialog" aria-controls="venue-walkthrough"><x-workspace-icon name="play"/> Watch walkthrough</button>
            @endif
            <a class="button" href="{{ \App\Services\VenueContext::url('staff.calendar.modal', ['kind' => 'new', 'date' => $date]) }}" data-calendar-modal data-calendar-key="new"><x-booking-icon name="plus" /> New</a>
        </div>
    </header>
    <div class="panel calendar-toolbar">
        <div class="actions">
            <a class="button secondary calendar-icon-button" href="{{ \App\Services\VenueContext::url('staff.calendar', ['date' => $day->subDay()->toDateString(), 'view' => $calendarView]) }}" aria-label="Previous day"><x-booking-icon name="chevron-left" /></a>
            <form class="actions" method="get" action="{{ \App\Services\VenueContext::url('staff.calendar') }}">
                <label class="visually-hidden" for="calendar-date">Calendar date</label>
                <input type="hidden" name="view" value="{{ $calendarView }}">
                <input id="calendar-date" name="date" type="date" value="{{ $date }}" required>
                <button class="secondary">Go</button>
            </form>
            <a class="button secondary calendar-icon-button" href="{{ \App\Services\VenueContext::url('staff.calendar', ['date' => $day->addDay()->toDateString(), 'view' => $calendarView]) }}" aria-label="Next day"><x-booking-icon name="chevron-right" /></a>
            <a class="button secondary" href="{{ \App\Services\VenueContext::url('staff.calendar', ['view' => $calendarView]) }}">Today</a>
        </div>
        <div class="calendar-date">
            <strong>{{ $day->format('l, M j, Y') }}</strong>
            <span>{{ $hours && !$hours->closed ? $hours->opens_at.'–'.$hours->closes_at : 'Closed' }}</span>
            <div class="calendar-view-switch" role="group" aria-label="Schedule view">
                @foreach(['calendar' => 'calendar-days', 'list' => 'list'] as $mode => $icon)
                    <a class="button secondary calendar-icon-button calendar-view-button{{ $calendarView === $mode ? ' is-active' : '' }}"
                       href="{{ \App\Services\VenueContext::url('staff.calendar', ['date' => $date, 'view' => $mode]) }}"
                       aria-label="{{ ucfirst($mode) }} view" title="{{ ucfirst($mode) }} view"
                       @if($calendarView === $mode) aria-current="true" @endif><x-booking-icon :name="$icon"/></a>
                @endforeach
            </div>
            <button type="button" class="secondary calendar-icon-button" data-calendar-refresh aria-label="Refresh calendar"><x-booking-icon name="refresh-cw" /></button>
        </div>
    </div>
    <p class="calendar-toast" data-calendar-toast role="status" aria-live="polite" hidden></p>
    @include('staff.calendar.grid')

    <dialog id="calendar-dialog" class="calendar-dialog" aria-labelledby="calendar-modal-title"
            @if($initialModal) data-initial-url="{{ $initialModal }}" @endif>
        <div class="calendar-dialog-header">
            <span class="muted">Calendar</span>
            <button type="button" class="secondary calendar-icon-button" data-calendar-close aria-label="Close dialog"><x-booking-icon name="x" /></button>
        </div>
        <div class="calendar-dialog-body" data-calendar-modal-content>
            <h2 id="calendar-modal-title">{{ $initialTitle ?? 'Calendar details' }}</h2>
        </div>
    </dialog>
    @if($initialModal)
        <noscript><a class="button" href="{{ $initialModal }}">Continue to calendar form</a></noscript>
    @endif
    @if($autoWalkthrough || $walkthrough)
        <x-venue-walkthrough :video="$walkthrough" :auto="$autoWalkthrough"/>
    @endif
    <script src="{{ asset('vendor/qrcode-generator-1.4.4.js') }}" defer></script>
    <script src="{{ asset('staff-payment-link.js') }}?v=1" defer></script>
    <script src="{{ asset('calendar.js') }}?v=staff-payment1" defer></script>
@endsection
