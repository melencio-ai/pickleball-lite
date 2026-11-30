@php
    $isPlayer = $kind === 'player-payment';
    $slot = $isPlayer ? $entry->session : $entry;
    $status = $isPlayer && $slot->cancelled_at ? 'cancelled' : $entry->paymentStatus();
    $url = $entry->payment_token && $status === 'pending'
        ? \App\Services\VenueContext::url($isPlayer ? 'open-play.payment' : 'book.payment', ['token' => $entry->payment_token]) : null;
    $start = $slot->starts_at->setTimezone($venue->timezone);
    $end = $slot->ends_at->setTimezone($venue->timezone);
@endphp
<h2 id="calendar-modal-title">Payment link</h2>
<div class="calendar-record-title">
    <strong>{{ $entry->customer_name }}</strong>
    <span class="muted">{{ strtoupper($entry->reference) }}</span>
</div>
<dl class="calendar-detail-list">
    <div><dt>{{ $isPlayer ? 'Open Play' : 'Court' }}</dt><dd>{{ $isPlayer ? $slot->name : $entry->court->name }}</dd></div>
    @if($isPlayer)<div><dt>Courts</dt><dd>{{ $slot->courts->pluck('name')->join(', ') }}</dd></div>@endif
    <div><dt>Date</dt><dd>{{ $start->format('D, M j, Y') }}</dd></div>
    <div><dt>Time</dt><dd>{{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</dd></div>
</dl>
<section data-staff-payment @if($url && $entry->payment_expires_at) data-staff-payment-expires="{{ $entry->payment_expires_at->getTimestamp() }}" @endif>
    <div class="calendar-payment-summary">
        <div><small>Amount due</small><strong>₱{{ number_format($entry->total / 100, 2) }}</strong></div>
        <div>
            <span class="status-chip {{ $status === 'confirmed' ? 'paid' : 'unpaid' }}" data-staff-payment-status>{{ $status === 'pending' ? 'Pending payment' : ucfirst($status) }}</span>
            @if($url && $entry->payment_expires_at)
                <small>Hold: <strong data-staff-payment-countdown>{{ gmdate('i:s', max(0, $entry->payment_expires_at->getTimestamp() - now()->getTimestamp())) }}</strong></small>
            @endif
        </div>
    </div>
    @if($url)
        <div data-staff-payment-active>
            <div class="payment-qr-block">
                <canvas class="payment-qr" data-staff-payment-qr="{{ $url }}" aria-label="QR code for the customer payment page" hidden></canvas>
                <p class="muted">Scan to open the customer payment page.</p>
            </div>
            <div class="actions" style="flex-wrap:nowrap;gap:.4rem">
                <input type="url" aria-label="Payment link" data-staff-payment-link readonly value="{{ $url }}" style="flex:1;min-width:0">
                <a class="button secondary calendar-icon-button" href="{{ $url }}" target="_blank" rel="noopener noreferrer" title="Open payment page in a new tab" aria-label="Open payment page in a new tab">
                    <x-booking-icon name="external-link"/>
                </a>
                <button type="button" class="secondary calendar-icon-button" data-staff-payment-copy title="Copy payment link" aria-label="Copy payment link"><x-booking-icon name="copy"/></button>
            </div>
            <p class="muted copy-feedback" data-staff-payment-feedback role="status"></p>
            <p class="muted">The reservation stays pending until staff verify payment through Messenger.</p>
        </div>
        <p class="notice" data-staff-payment-expired hidden>The payment hold expired. Do not collect payment against this hold.</p>
    @else
        <p class="notice">There is no active payment link for this reservation.</p>
    @endif
</section>
<div class="actions">
    @if($isPlayer)
        <a class="button secondary" href="{{ \App\Services\VenueContext::url('staff.open-play.show', ['session' => $slot->id]) }}">Manage session</a>
    @else
        <a class="button secondary" href="{{ \App\Services\VenueContext::url('staff.calendar.modal', ['kind' => 'booking', 'record' => $entry->id, 'date' => $date]) }}" data-calendar-modal>Booking details</a>
    @endif
</div>
