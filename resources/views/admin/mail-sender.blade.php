@extends('admin.layouts.admin')
@section('title', 'Email sender')
@section('content')
<h1 class="font-serif text-2xl font-bold text-maroon-base">Email sender</h1>
<p class="mt-2 text-sm">{{ $email ? 'Current sender: ' . $email : 'Using the application mail configuration.' }}</p>
<form method="POST" action="{{ route('admin.mail-sender.update') }}" class="mt-5 max-w-md space-y-4 rounded-xl bg-white p-5 border border-border-card">
    @csrf
    <p class="text-sm">Connect the Gmail account that will send inquiry receipts and decisions.</p>
    <label class="block font-semibold">Gmail address
        <input class="block w-full rounded border p-2" type="email" name="email" value="{{ old('email', $email) }}" required>
    </label>
    <label class="block font-semibold">Google App Password
        <input class="block w-full rounded border p-2" type="password" name="password" autocomplete="new-password" required>
    </label>
    @foreach ($errors->all() as $error)
        <p role="alert" class="text-sm text-red-700">{{ $error }}</p>
    @endforeach
    <button class="rounded-lg bg-maroon-base px-4 py-2 font-bold text-white">Verify and save sender</button>
</form>
@endsection
