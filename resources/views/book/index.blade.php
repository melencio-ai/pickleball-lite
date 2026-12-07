@extends('layout')
@section('title', 'Book a court')
@section('page-class', 'narrow booking-page')

@section('content')
    <header class="booking-banner venue-banner compact-venue-banner">
        @if($media->has('cover'))
            <img class="venue-cover" src="{{ \App\Services\VenueContext::url('book.image', ['kind' => 'cover', 'version' => $media['cover']->version]) }}" alt="">
        @endif
        <div>
            <p class="venue-name">
                @if($media->has('logo') && !\App\Services\VenueContext::onBooking())
                    <img class="venue-logo" src="{{ \App\Services\VenueContext::url('book.image', ['kind' => 'logo', 'version' => $media['logo']->version]) }}" alt="">
                @endif
                {{ $venue->name }}
            </p>
            <h1>Book a court</h1>
            @if($venue->address)
                <p>{{ $venue->address }}</p>
            @endif
        </div>
        <span class="pay-label">{{ $venue->qr_payments_enabled ? 'Pay by QR' : 'Pay at venue' }}</span>
    </header>
    @if($venue->map_url || $venue->messenger_url)
        <nav class="venue-links" aria-label="Venue information">
            @if($venue->map_url)<a href="{{ $venue->map_url }}" rel="noopener noreferrer"><x-booking-icon name="map-pin" /> Get directions</a>@endif
            @if($venue->messenger_url)<a href="{{ $venue->messenger_url }}" rel="noopener noreferrer"><x-booking-icon name="message-circle" /> Message the venue</a>@endif
        </nav>
    @endif


    <p class="booking-back"><a href="{{ \App\Services\VenueContext::url('book') }}">← Booking options</a> · <a href="{{ \App\Services\VenueContext::url('landing') }}">Venue website</a></p>
    <link rel="stylesheet" href="{{ asset('booking-survey.css') }}?v=4-step1">
    @include('book.survey')
    @if($venue->phone)
        <p class="contact">To change or cancel a booking, call <a href="tel:{{ preg_replace('/[^+0-9]/', '', $venue->phone) }}">{{ $venue->phone }}</a>.</p>
    @endif
    <script src="{{ asset('booking-survey.js') }}?v=4-step1" defer></script>
@endsection
