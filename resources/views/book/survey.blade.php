@php
    $startTimes = [];
    foreach ($courts as $offer) {
        foreach ($offer['slots'] as $time => $slot) {
            $startTimes[$time] ??= ['label' => $slot['label'], 'count' => 0];
            $startTimes[$time]['count']++;
        }
    }
    ksort($startTimes);
    $validStart = is_string($selectedStart) && isset($startTimes[$selectedStart]);
    $requestedStep = request()->query('step');
    $step = match ($requestedStep) {
        '1' => 1,
        '2', '4' => $selectedStart ? 2 : 1,
        '3', '5' => $selection ? 3 : ($selectedStart ? 2 : 1),
        default => $selection ? 3 : ($selectedStart ? 2 : 1),
    };
    $selectedDay = \Carbon\CarbonImmutable::parse($date, $venue->timezone)->startOfDay();
    $dateLabel = $selectedDay->format('D, M j');
    $durationLabel = fn ($minutes) => \App\Models\Venue::durationLabel($minutes);
    $titles = [1 => 'When do you want to play?', 2 => 'Choose duration and court', 3 => 'Who is this booking for?'];
    $icons = [1 => 'calendar-days', 2 => 'layout-grid', 3 => 'user-round'];
    $url = fn ($params) => \App\Services\VenueContext::url('book', $params);
    $base = ['date' => $date, 'duration' => $duration];
    $startParams = $selectedStart ? ['start' => $selectedStart] : [];
    $courtParams = $selection ? ['court' => $selection['court']->id] : [];
    $back = ['step' => $step - 1] + $base + $startParams + $courtParams;
    $daysPerPage = 5;
    $offset = (int) $today->diffInDays($selectedDay);
    $firstDay = $today->addDays(intdiv($offset, $daysPerPage) * $daysPerPage);
    $endDay = $firstDay->addDays($daysPerPage - 1);
    if ($endDay->gt($lastDay)) $endDay = $lastDay;
    $previousDay = $firstDay->gt($today) ? $firstDay->subDays($daysPerPage) : null;
    $nextDay = $endDay->lt($lastDay) ? $endDay->addDay() : null;
    $monthLabel = $firstDay->format('F Y');
    if ($firstDay->format('Y-m') !== $endDay->format('Y-m')) {
        $monthLabel = $firstDay->format('Y') === $endDay->format('Y')
            ? $firstDay->format('M').' – '.$endDay->format('M Y')
            : $firstDay->format('M Y').' – '.$endDay->format('M Y');
    }
    $startLabel = $selectedStart ? \Carbon\CarbonImmutable::parse($date.' '.$selectedStart, $venue->timezone)->format('g:i A') : '';
@endphp

<section class="panel survey-panel four-step-survey" data-booking-panel aria-labelledby="survey-title">
    <div class="section-heading">
        <p class="survey-step">Step {{ $step }} of 4</p>
        @if($step > 1)
            <a class="survey-back" href="{{ $url($back) }}"><x-booking-icon name="chevron-left" /> Back</a>
        @endif
    </div>
    <ol class="survey-progress" aria-label="Booking progress">
        @for($i = 1; $i <= 4; $i++)
            <li class="{{ $i <= $step ? 'complete' : '' }}" @if($i === $step) aria-current="step" @endif>
                <span class="visually-hidden">Step {{ $i }}</span>
            </li>
        @endfor
    </ol>
    @if($step > 1)
        <p class="survey-summary">{{ $dateLabel }} · {{ $startLabel }} @if($step === 3) · {{ $durationLabel($duration) }} @endif</p>
    @endif
    <h2 id="survey-title" class="booking-icon-label"><x-booking-icon :name="$icons[$step]" /> {{ $titles[$step] }}</h2>

    @if($step !== 3)
        @include('book.errors')
        @if(request()->has('court') && !$selection && !$errors->any())
            <p class="notice booking-notice" role="status"><x-booking-icon name="circle-alert" /> That court is no longer available for this booking. Please choose another.</p>
        @endif
    @endif
    <p class="survey-loading muted" data-booking-loading role="status" hidden>Checking availability…</p>

    @if($step === 1)
        <div class="booking-date-picker">
            <p class="booking-month">{{ $monthLabel }}</p>
            <div class="booking-date-strip" aria-label="Choose a booking date">
                @if($previousDay)
                    <a class="booking-date-arrow" data-booking-refresh data-booking-focus="previous" aria-label="Previous dates" href="{{ $url(['step' => 1, 'date' => $previousDay->toDateString(), 'duration' => $duration]) }}"><x-booking-icon name="chevron-left" /></a>
                @else
                    <span class="booking-date-arrow" aria-disabled="true" aria-label="Previous dates unavailable"><x-booking-icon name="chevron-left" /></span>
                @endif
                <div class="booking-date-days">
                    @for($day = $firstDay; $day->lte($endDay); $day = $day->addDay())
                        @php($dayString = $day->toDateString())
                        <a class="booking-date {{ $dayString === $date ? 'is-selected' : '' }}" data-booking-refresh data-booking-focus="date-{{ $dayString }}" @if($dayString === $date) aria-current="date" @endif aria-label="{{ $day->format('l, F j, Y') }}" href="{{ $url(['step' => 1, 'date' => $dayString, 'duration' => $duration] + ($dayString === $date ? $startParams + $courtParams : [])) }}">
                            <span>{{ $day->format('D') }}</span>
                            <strong>{{ $day->format('j') }}</strong>
                            @if($day->equalTo($today))<small>Today</small>@else<small>{{ $day->format('M') }}</small>@endif
                        </a>
                    @endfor
                </div>
                @if($nextDay)
                    <a class="booking-date-arrow" data-booking-refresh data-booking-focus="next" aria-label="Next dates" href="{{ $url(['step' => 1, 'date' => $nextDay->toDateString(), 'duration' => $duration]) }}"><x-booking-icon name="chevron-right" /></a>
                @else
                    <span class="booking-date-arrow" aria-disabled="true" aria-label="Next dates unavailable"><x-booking-icon name="chevron-right" /></span>
                @endif
            </div>
        </div>
        <div class="booking-availability">
            <h3>Available start times</h3>
            <p class="muted">{{ $dateLabel }} · Court availability for {{ $durationLabel($duration) }}</p>
            @if($startTimes)
                <div class="slots booking-slots survey-times booking-time-grid">
                    @foreach($startTimes as $time => $slot)
                        <a class="slot {{ $time === $selectedStart ? 'selected' : '' }}" @if($time === $selectedStart) aria-current="true" @endif data-booking-slot="{{ $time }}" href="{{ $url(['step' => 2, 'start' => $time] + $base + ($time === $selectedStart ? $courtParams : [])) }}">
                            {{ $slot['label'] }}<small>{{ $slot['count'] }} {{ $slot['count'] === 1 ? 'court' : 'courts' }} available</small>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="notice survey-empty" role="status">No court times are available on this date for this duration. Choose another date.</div>
            @endif
        </div>
    @elseif($step === 2)
        <div class="booking-duration-picker">
            <h3>How long do you want to play?</h3>
            <div class="booking-duration-grid">
                @foreach($venue->durations() as $minutes)
                    <a class="survey-choice booking-duration {{ $minutes === $duration ? 'is-selected' : '' }}" @if($minutes === $duration) aria-current="true" @endif data-booking-refresh data-booking-focus="duration-{{ $minutes }}" href="{{ $url(['step' => 2, 'duration' => $minutes, 'date' => $date, 'start' => $selectedStart] + $courtParams) }}">{{ $durationLabel($minutes) }}</a>
                @endforeach
            </div>
        </div>
        <div class="booking-availability">
            <h3>Available courts @if($validStart) <span class="muted">({{ $startTimes[$selectedStart]['count'] }})</span> @endif</h3>
            <p class="muted">Prices cover the full {{ $durationLabel($duration) }} booking.</p>
            @if($validStart)
                <div class="survey-choices">
                    @foreach($courts as $offer)
                        @if(isset($offer['slots'][$selectedStart]))
                            <a class="survey-choice {{ $selection && $selection['court']->id === $offer['court']->id ? 'is-selected' : '' }}" data-booking-court="{{ $offer['court']->id }}" href="{{ $url(['step' => 3, 'start' => $selectedStart, 'court' => $offer['court']->id] + $base) }}">
                                <span><strong>{{ $offer['court']->name }}</strong>
                                    @if($offer['court']->surface_type)<small>{{ ucfirst($offer['court']->surface_type) }}</small>@endif
                                </span>
                                <strong class="survey-price">₱{{ number_format($offer['slots'][$selectedStart]['total'] / 100, 2) }}</strong>
                            </a>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="notice survey-empty" role="status">No courts are available for the full duration at this start time. Try a different duration or go back to choose another time.</div>
            @endif
        </div>
    @else
        @include('book.details')
    @endif
</section>
