@props(['venue','logoVersion'=>null])
@php
    $home = \App\Services\VenueContext::url('landing',venue:$venue);
    $booking = \App\Services\VenueContext::url('book',venue:$venue);
    $openPlay = \App\Services\VenueContext::url('open-play',venue:$venue);
@endphp
<header class="venue-site-header public-booking-header" data-venue-menu>
    <div class="site-container site-navigation">
        <x-venue-site-brand :venue="$venue" :logo-version="$logoVersion"/>
        <nav id="venue-site-navigation" aria-label="Venue navigation">
            <a href="{{ $home }}">Home</a>
            <a href="{{ $home }}#schedule">Schedule</a>
            <a href="{{ $home }}#rates">Rates</a>
            <a href="{{ $openPlay }}" @if(\App\Services\VenueContext::is('open-play*')) aria-current="page" @endif>Open Play</a>
            <a href="{{ $home }}#contact">Contact</a>
        </nav>
        <a class="site-button site-primary" href="{{ $booking }}" @if(\App\Services\VenueContext::is('book') || \App\Services\VenueContext::is('book.*')) aria-current="page" @endif>Book now <x-booking-icon name="chevron-right"/></a>
        <button type="button" class="venue-menu-toggle" data-venue-menu-toggle aria-label="Open navigation menu" aria-controls="venue-site-navigation" aria-expanded="false" hidden>
            <span class="venue-menu-open-icon"><x-workspace-icon name="menu"/></span>
            <span class="venue-menu-close-icon"><x-booking-icon name="x"/></span>
        </button>
    </div>
</header>
