@extends('admin.layouts.admin')
@section('title', 'Inquiry Trash')
@section('content')
@php($isAdmin = auth('admin')->user()->isAdminRole())
<section class="mx-auto max-w-4xl space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-border-card bg-white p-5 shadow-xs">
        <div class="flex items-center gap-3">
            <span class="rounded-xl bg-maroon-base p-3 text-gold-light">@include('partials.trash-icon')</span>
            <h1 class="font-serif text-2xl font-bold text-maroon-base sm:text-3xl">Inquiry Trash</h1>
            <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-bold text-amber-900">{{ $items->total() }}</span>
        </div>
        <a class="inquiry-action text-sm" href="{{ route('admin.inquiries.index') }}">
            <span class="inline-flex rotate-180">@include('partials.action-arrow')</span> Back to inquiries
        </a>
        @if($items->isNotEmpty())
            <p class="w-full border-t border-border-card pt-3 text-sm text-ink-muted">
                {{ $isAdmin ? 'Restore an inquiry to review its messages and booking history.' : 'Ask an Admin to restore an inquiry if you need to follow up.' }}
            </p>
        @endif
    </header>
    @if(request()->has('id'))
        <a class="inline-block underline text-maroon-base" href="{{ route('admin.inquiries.trash') }}">View all Trash</a>
    @endif
    @if($errors->any())
        <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">{{ $errors->first() }}</p>
    @endif
    @forelse($items as $item)
        <article class="rounded-xl border border-border-card border-l-4 border-l-gold-base bg-white p-4 shadow-xs sm:p-5 [overflow-wrap:anywhere]">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-maroon-base px-2.5 py-1 text-xs font-bold text-white">#{{ $item->id }}</span>
                @include('partials.inquiry-decision-badge', ['inquiry' => $item])
                @if($item->latest_reply && $item->latest_reply >= $item->deleted_at->toDateTimeString())
                    <strong class="rounded-full bg-amber-100 px-3 py-1 text-xs text-amber-900">Visitor reply received while in Trash</strong>
                @endif
            </div>
            <h2 class="my-3 font-serif text-lg font-bold leading-snug text-ink-base">{{ $item->subject }}</h2>
            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <div class="flex min-w-0 items-center gap-2">
                    <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-full bg-maroon-base/10 font-bold text-maroon-base">{{ mb_strtoupper(mb_substr($item->full_name, 0, 1)) }}</span>
                    <div><strong>{{ $item->full_name }}</strong><p class="text-ink-muted">{{ $item->email }}</p></div>
                </div>
                <div class="text-ink-muted">
                    <p class="text-xs font-bold uppercase tracking-wide">Moved to Trash</p>
                    <time datetime="{{ $item->deleted_at->toIso8601String() }}">{{ $item->deleted_at->format('M j, Y · g:i A') }}</time>
                </div>
            </div>
            @if($isAdmin)
                <div class="mt-4 flex flex-wrap items-start gap-3 border-t border-border-card pt-4 text-sm">
                    <form method="post" action="{{ route('admin.inquiries.restore', $item->id) }}">
                        @csrf
                        <button class="inquiry-action finish" aria-label="Restore inquiry #{{ $item->id }}">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 4v6h6M3 10a9 9 0 1 1 2 8"/>
                            </svg>
                            Restore
                        </button>
                    </form>
                    <details class="group min-w-0 flex-auto" ontoggle="if (!this.open) { this.querySelector('form').reset(); this.querySelector('[name=confirmation]').setCustomValidity(''); }">
                        <summary class="inquiry-action ml-auto flex w-fit list-none text-red-800 hover:bg-red-50">
                            @include('partials.trash-icon') Delete permanently <span aria-hidden="true" class="group-open:rotate-180">▾</span>
                        </summary>
                        <form method="post" action="{{ route('admin.inquiries.purge', $item->id) }}" class="mt-3 space-y-3 rounded-xl border border-red-200 bg-red-50 p-4 text-red-950">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="trash_version" value="{{ $item->trash_version }}">
                            <p><strong>Delete inquiry #{{ $item->id }} from {{ $item->full_name }}?</strong></p>
                            <p>This permanently removes the inquiry, its messages, booking changes and linked alerts. This cannot be undone.</p>
                            <label class="block font-semibold">Type {{ $item->id }} to confirm
                                <input class="mt-1 block w-full max-w-48 rounded-lg border border-red-300 bg-white p-2" required inputmode="numeric" autocomplete="off" name="confirmation" pattern="{{ $item->id }}"
                                       oninvalid="this.setCustomValidity('Enter {{ $item->id }} to confirm permanent deletion of inquiry #{{ $item->id }}.')"
                                       oninput="this.setCustomValidity('')">
                            </label>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="inquiry-action" onclick="this.closest('details').open = false">Cancel</button>
                                <button class="inquiry-action primary">Delete #{{ $item->id }} permanently</button>
                            </div>
                        </form>
                    </details>
                </div>
            @endif
        </article>
    @empty
        <div class="rounded-2xl border border-border-card bg-white p-10 text-center shadow-xs">
            <span class="inline-flex rounded-full bg-amber-100 p-4 text-amber-900">@include('partials.trash-icon')</span>
            <h2 class="mt-3 font-serif text-xl font-bold">{{ request()->has('id') ? 'This inquiry is no longer in Trash.' : 'Trash is empty.' }}</h2>
            @unless(request()->has('id'))
                <p class="mt-1 text-sm text-ink-muted">Inquiries moved to Trash will appear here.</p>
            @endunless
        </div>
    @endforelse
    {{ $items->links() }}
</section>
@endsection
