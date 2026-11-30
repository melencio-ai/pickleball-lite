<section class="site-container site-section product-features" id="features" aria-labelledby="features-heading">
    <div class="site-section-heading">
        <h2 id="features-heading">Make it easy to book your courts</h2>
        <p>Give your staff fewer messages to answer and your players a faster way to find a game.</p>
    </div>

    @foreach([
        ['court-booking', 'Online court booking', 'Let players book their own court.', 'Players choose a date, duration, start time, and an available court.', true],
        ['open-play', 'Open Play', 'Fill your next Open Play session.', 'Set a player limit and let players reserve their own spots.', false],
        ['qr-payments', 'QR payments', 'Show the right amount for each booking.', 'Pickle Lite generates a QR code for the booking total. Players send their receipt in Messenger for your team to verify.', false],
        ['staff-calendar', 'Staff calendar', 'See what’s happening across your courts.', 'View court bookings, payment holds, and Open Play in one calendar.', false],
        ['venue-website', 'Your own venue website', 'Give your venue a home online.', 'Show your logo, court photos, hours, rates, and facilities in one place.', false],
        ['booking-link', 'Your own booking link', 'Give players a direct link to book.', 'Share your venue’s booking link on your Facebook page or in Messenger.', true],
    ] as [$feature, $label, $heading, $description, $showSignup])
        <section class="product-feature{{ $loop->even ? ' product-feature-reversed' : '' }}" id="{{ $feature }}" aria-labelledby="{{ $feature }}-heading">
            <div class="product-feature-copy">
                <p class="site-eyebrow">{{ $label }}</p>
                <h3 id="{{ $feature }}-heading">{{ $heading }}</h3>
                <p class="product-feature-description">{{ $description }}</p>
                @if($showSignup)
                    <a class="site-button site-primary" href="{{ $signupUrl }}">{{ $selfSignup ? 'Start free trial' : 'Get started' }} <x-booking-icon name="chevron-right"/></a>
                @endif
            </div>
            <div class="feature-scene feature-scene-{{ $feature }}" data-feature-scene aria-hidden="true">
                @switch($feature)
                    @case('court-booking')
                        <div class="feature-court feature-court-booking">
                            <span class="feature-court-lines"></span>
                            <span class="feature-court-ball" data-scene-step="3"></span>
                        </div>
                        <div class="feature-phone feature-booking-phone">
                            <strong>Book a court</strong>
                            <div class="feature-booking-step" data-scene-step="1"><span>Date</span><b>Sat, Dec 5</b></div>
                            <div class="feature-booking-step" data-scene-step="2"><span>Start time · Duration</span><b>5:00 PM · 1 hour</b></div>
                            <div class="feature-booking-step feature-highlight" data-scene-step="3"><span>Available court</span><b>Court 2</b></div>
                        </div>
                        <div class="feature-booking-summary feature-panel" data-scene-step="4">
                            <x-booking-icon name="calendar-days"/>
                            <div><strong>Booking summary</strong><small>Court 2 · 5:00 PM</small></div>
                        </div>
                        @break

                    @case('open-play')
                        <div class="feature-court feature-court-open-play">
                            <span class="feature-court-lines"></span>
                        </div>
                        <div class="feature-panel feature-roster">
                            <div class="feature-roster-header"><div><strong>Saturday Open Play</strong><small>6:00 PM · Court 1</small></div><span class="feature-pill feature-roster-status" data-scene-step="4">Session full</span></div>
                            <div class="feature-players">
                                @for($player = 1; $player <= 12; $player++)
                                    <span class="feature-player" @if($player > 9) data-scene-step="{{ $player - 9 }}" @endif><x-booking-icon name="user-round"/></span>
                                @endfor
                            </div>
                            <div class="feature-roster-footer"><span>Reserved spots</span>
                                <strong class="feature-roster-count">
                                    <span class="feature-count-final">12 of 12</span>
                                    <span class="feature-count-start">9 of 12</span>
                                    <span class="feature-count-middle">10 of 12</span>
                                    <span class="feature-count-late">11 of 12</span>
                                </strong>
                            </div>
                        </div>
                        @break

                    @case('qr-payments')
                        <div class="feature-panel feature-payment-card">
                            <small>Booking total</small><strong class="feature-total">₱500.00</strong>
                            <div class="feature-qr" data-scene-step="2"><x-booking-icon name="qr-code"/></div>
                            <span class="feature-pill">Scan to pay</span>
                        </div>
                        <div class="feature-panel feature-receipt-card">
                            <strong><x-booking-icon name="message-circle"/> Messenger</strong>
                            <div class="feature-receipt-preview" data-scene-step="3">
                                <x-booking-icon name="circle-check"/>
                                <div><b>Payment receipt</b><small>₱500.00</small></div>
                            </div>
                            <span class="feature-pill" data-scene-step="4">Receipt received</span>
                        </div>
                        @break

                    @case('staff-calendar')
                        <div class="feature-panel feature-calendar">
                            <div class="feature-calendar-header"><div><strong>Court schedule</strong><small>Saturday, Dec 5</small></div><x-booking-icon name="calendar-days"/></div>
                            <div class="feature-calendar-grid">
                                <span></span><b>Court 1</b><b>Court 2</b><b>Court 3</b>
                                <span>4 PM</span><span class="feature-slot feature-slot-booked" data-scene-step="1">Booking</span><span></span><span></span>
                                <span>5 PM</span><span></span><span class="feature-slot feature-slot-hold" data-scene-step="2">Payment hold</span><span></span>
                                <span>6 PM</span><span></span><span></span><span class="feature-slot feature-slot-session" data-scene-step="3">Open Play</span>
                                <span class="feature-calendar-time" data-scene-step="4"></span>
                            </div>
                        </div>
                        @break

                    @case('venue-website')
                        <div class="feature-panel feature-venue-browser">
                            <div class="feature-browser-bar"><i></i><i></i><i></i><span>Venue website</span></div>
                            <div class="feature-venue-photo" data-scene-step="1">
                                <img src="{{ asset('brand/feature-venue-courts.webp') }}" width="640" height="320" alt="" loading="lazy" decoding="async">
                            </div>
                            <div class="feature-venue-info" data-scene-step="2">
                                <img src="{{ asset('brand/pickle-lite-icon-color.svg') }}" width="28" height="28" alt="" loading="lazy">
                                <div><strong>Rally Club</strong><small>Open daily · 8 AM–10 PM</small></div>
                            </div>
                        </div>
                        <div class="feature-phone feature-venue-phone" data-scene-step="3">
                            <strong>Rally Club</strong>
                            <div class="feature-mini-court"><span class="feature-court-lines"></span></div>
                            <small>From ₱500 / hour</small>
                            <span class="feature-pill feature-action">Book a court</span>
                        </div>
                        @break

                    @case('booking-link')
                        <div class="feature-panel feature-chat">
                            <strong><x-booking-icon name="message-circle"/> Messenger</strong>
                            <div class="feature-chat-bubble" data-scene-step="1">Here’s where you can book a court.</div>
                            <div class="feature-chat-link" data-scene-step="2"><x-booking-icon name="link"/> Rally Club booking link</div>
                        </div>
                        <div class="feature-phone feature-link-phone" data-scene-step="3">
                            <small>Rally Club</small><strong>Choose a date</strong>
                            <div class="feature-date-grid">
                                <span>Thu</span><span>Fri</span><span>Sat</span>
                                <b>3</b><b>4</b><b class="feature-highlight" data-scene-step="4">5</b>
                            </div>
                            <span class="feature-pill feature-action">Continue</span>
                        </div>
                        @break
                @endswitch
            </div>
        </section>
    @endforeach
</section>
