@extends('emails.layouts.master')

@section('title', 'Inquiry received - UP Cebu TTBDO')
@section('preheader', 'Your inquiry has reached the TTBDO team.')

@section('content')
    <h1>We received your inquiry</h1>
    <p>Thank you for contacting UP Cebu TTBDO. Your reference number is <strong>#{{ $inquiry->id }}</strong>.</p>
    <p>Our team will review your request. For bookings, please wait for a separate confirmation before making arrangements.</p>
@endsection
