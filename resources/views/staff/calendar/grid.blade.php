<div class="calendar-region" data-calendar-grid data-calendar-url="{{ \App\Services\VenueContext::url('staff.calendar', ['date' => $date, 'fragment' => 'grid', 'view' => $calendarView]) }}">
    @if($courts->isEmpty())
        <div class="panel empty">There are no active courts. An owner can add one in Settings.</div>
    @elseif($calendarView === 'list')
        @php
            $courtColumns = $courts->values();
            $agenda = collect($grid['events'])
                ->sortBy([['startTimestamp', 'asc'], ['column', 'asc']])
                ->groupBy(fn ($event) => $event['kind'].':'.$event['id']);
        @endphp
        <section class="calendar-agenda" aria-label="Daily schedule" data-calendar-scroll>
            <div class="calendar-agenda-header">
                <strong>Daily schedule</strong>
                <span>{{ $agenda->count() }} {{ \Illuminate\Support\Str::plural('entry', $agenda->count()) }}</span>
            </div>
            @forelse($agenda as $parts)
                @php
                    $event = $parts->first();
                    $courtNames = $parts->flatMap(fn ($part) => $courtColumns->slice($part['column'] - 2, $part['columns'])->values())
                        ->unique('id')->pluck('name')->implode(', ');
                @endphp
                <a class="calendar-agenda-row calendar-event--{{ $event['status'] }}"
                   href="{{ \App\Services\VenueContext::url('staff.calendar.modal', ['kind' => $event['kind'], 'record' => $event['id'], 'date' => $date]) }}"
                   data-calendar-modal data-calendar-key="agenda-{{ $event['kind'] }}-{{ $event['id'] }}"
                   @if($event['expires']) data-hold-expires="{{ $event['expires'] }}" @endif>
                    <span class="calendar-agenda-time">{{ $event['time'] }}</span>
                    <span class="calendar-agenda-detail"><strong>{{ $event['title'] }}</strong><small>{{ $courtNames }}</small></span>
                    <span class="calendar-agenda-status"><i class="calendar-legend-dot" aria-hidden="true"></i>{{ $event['summary'] }}</span>
                    <x-booking-icon name="chevron-right"/>
                </a>
            @empty
                <div class="calendar-agenda-empty">{{ $hours && !$hours->closed ? 'No bookings, blocks or Open Play sessions for this date.' : 'Closed · No active reservations for this date.' }}</div>
            @endforelse
        </section>
    @else
        @php
            $freeCells = collect($grid['free'])->keyBy(fn ($slot) => $slot['row'].':'.$slot['column']);
        @endphp
        <div class="compact-calendar-scroll" data-calendar-scroll tabindex="0" aria-label="Court calendar. Scroll to see all courts and times.">
            <div class="compact-calendar-grid" @if(count($grid['slots'])) data-calendar-first-slot="{{ $grid['slots'][0]['timestamp'] }}" @endif style="--court-count:{{ $courts->count() }}; --slot-count:{{ max(1, count($grid['slots'])) }}">
                <div class="calendar-corner">Time</div>
                @foreach($courts->values() as $i => $court)
                    <div class="calendar-column-header" style="grid-column:{{ $i + 2 }};grid-row:1">
                        <strong>{{ $court->name }}</strong>
                        <small>{{ $court->active ? '₱'.number_format($court->hourly_rate / 100, 2).'/hr' : 'Inactive' }}</small>
                    </div>
                @endforeach
                @foreach($grid['slots'] as $slot)
                    <div class="calendar-time-label" style="grid-row:{{ $slot['row'] }};grid-column:1">{{ $slot['label'] }}</div>
                    @foreach($courts->values() as $i => $court)
                        @php($freeSlot = $freeCells->get($slot['row'].':'.($i + 2)))
                        @if($freeSlot)
                            <a class="calendar-cell calendar-free-slot" style="grid-row:{{ $slot['row'] }};grid-column:{{ $i + 2 }}"
                               href="{{ \App\Services\VenueContext::url('staff.calendar.modal', ['kind' => 'new', 'date' => $date, 'court' => $court->id, 'start' => $freeSlot['time']]) }}"
                               data-calendar-modal data-calendar-key="slot-{{ $court->id }}-{{ $freeSlot['time'] }}"
                               aria-label="Add to {{ $court->name }} at {{ $slot['label'] }}"
                               title="Add to {{ $court->name }} at {{ $slot['label'] }}">
                                <x-booking-icon name="plus"/>
                            </a>
                        @else
                            <div class="calendar-cell calendar-cell--unavailable" style="grid-row:{{ $slot['row'] }};grid-column:{{ $i + 2 }}" aria-hidden="true"></div>
                        @endif
                    @endforeach
                @endforeach
                @foreach($grid['events'] as $event)
                    <a class="calendar-event calendar-event--{{ $event['status'] }} {{ $event['rows'] === 1 ? 'calendar-event--short' : '' }}"
                       style="grid-row:{{ $event['row'] }} / span {{ $event['rows'] }};grid-column:{{ $event['column'] }} / span {{ $event['columns'] }}"
                       href="{{ \App\Services\VenueContext::url('staff.calendar.modal', ['kind' => $event['kind'], 'record' => $event['id'], 'date' => $date]) }}"
                       data-calendar-modal data-calendar-key="{{ $event['kind'] }}-{{ $event['id'] }}-{{ $event['column'] }}"
                       @if($event['expires']) data-hold-expires="{{ $event['expires'] }}" @endif
                       aria-label="{{ $event['title'] }}, {{ $event['time'] }}, {{ $event['summary'] }}">
                        <span class="calendar-event-title">{{ $event['title'] }}</span>
                        <span class="calendar-event-time">{{ $event['time'] }}</span>
                        <span class="calendar-event-status">{{ $event['summary'] }}</span>
                    </a>
                @endforeach
                @if(!is_null($grid['currentLine']))
                    <div class="calendar-now-line" style="--now-offset:{{ $grid['currentLine'] }}" aria-hidden="true"></div>
                @endif
                @if(empty($grid['slots']))
                    <p class="calendar-closed">{{ $grid['elapsed'] ? 'No remaining time slots today. Switch to List view to review earlier bookings.' : 'Closed · No active reservations for this date.' }}</p>
                @endif
            </div>
        </div>
        <div class="calendar-legend" aria-label="Booking statuses">
            @foreach(['paid' => 'Paid', 'pending' => 'Pending QR', 'unpaid' => 'Unpaid', 'open-play' => 'Open Play', 'blocked' => 'Blocked'] as $status => $label)
                <span><i class="calendar-legend-dot calendar-event--{{ $status }}"></i>{{ $label }}</span>
            @endforeach
        </div>
    @endif
    @if(count($grid['history']))
        <details class="calendar-history">
            <summary>Cancelled and expired bookings ({{ count($grid['history']) }})</summary>
            @foreach($grid['history'] as $item)
                <a class="calendar-history-row" href="{{ \App\Services\VenueContext::url('staff.calendar.modal', ['kind' => 'booking', 'record' => $item['entry']->id, 'date' => $date]) }}"
                   data-calendar-modal data-calendar-key="history-{{ $item['entry']->id }}">
                    <strong>{{ $item['entry']->customer_name }}</strong>
                    <span>{{ $item['court']->name }} · {{ $item['entry']->starts_at->setTimezone($venue->timezone)->format('g:i A') }}</span>
                    <span>{{ $item['entry']->cancelled_at ? 'Cancelled' : 'Hold expired' }}</span>
                </a>
            @endforeach
        </details>
    @endif
</div>
