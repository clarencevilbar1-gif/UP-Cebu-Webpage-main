@extends('emails.layouts.master')

@section('title', $purpose . ' — UP Cebu TTBDO')
@section('preheader', 'A message from UP Cebu TTBDO about inquiry #' . $inquiry->id . '.')
@section('footer_note', 'Correspondence from the TTBDO team.')

@section('content')
    <h1>{{ $purpose }}</h1>
    <p style="color:#65594b">Inquiry <strong>#{{ $inquiry->id }}</strong> &middot; {{ $inquiry->subject }}</p>
    @unless($hasGreeting)
        <p>Dear {{ $inquiry->full_name }},</p>
        <p>{{ $intro }}</p>
    @endunless
    <p style="overflow-wrap:anywhere">{!! nl2br(e($body)) !!}</p>
    <p>{{ $replyGuide }}</p>
    <p>Kind regards,<br>{{ $author }}<br>Technology Transfer &amp; Business Development Office<br>University of the Philippines Cebu</p>
@endsection
