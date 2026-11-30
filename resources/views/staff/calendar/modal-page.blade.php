@extends('layout')
@section('title', 'Calendar details')
@section('page-class', 'narrow')
@section('content')
    <p><a href="{{ \App\Services\VenueContext::url('staff.calendar', ['date' => $date]) }}">Back to calendar</a></p>
    <section class="panel">
        @include('staff.calendar.modal')
    </section>
    <script src="{{ asset('vendor/qrcode-generator-1.4.4.js') }}" defer></script>
    <script src="{{ asset('staff-payment-link.js') }}?v=1" defer></script>
@endsection
