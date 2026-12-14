@extends('admin.layouts.admin')
@section('title', 'Inquiry conversation')
@section('content')
@php
    $states = [
        'staff_follow_up' => ['Staff follow-up', 'Staff owes the visitor an update'],
        'needs_response' => ['Needs response', 'Staff to respond'],
        'waiting_for_inquirer' => ['Waiting for inquirer', 'Visitor to reply'],
        'answered' => ['Answered', 'No reply expected'],
        'resolved' => ['Resolved', 'Conversation closed'],
    ];
    [$label, $next] = $states[$inquiry->conversation_state];
    $canResolve = !$inquiry->owner_id || $inquiry->owner_id == auth('admin')->id();
@endphp
<section class="mx-auto max-w-3xl space-y-6 py-5">
    <a href="{{ route('admin.inquiries.index') }}" class="inquiry-action text-sm"><span aria-hidden="true">←</span> Back to inquiries</a>
    <header class="rounded-xl bg-white border border-border-card p-5 space-y-3">
    <h1 class="font-serif text-2xl font-bold">Inquiry #{{ $inquiry->id }} · {{ $inquiry->subject }}</h1>
    <p class="text-sm text-ink-muted">Owner · {{ $inquiry->owner?->full_name ?? 'Unassigned' }}</p>
    @if(($canResolve || auth('admin')->user()->isAdminRole()) && ($inquiry->owner_id || auth('admin')->user()->isAdminRole()) && $handlers->isNotEmpty())
    <details class="text-sm">
        <summary class="cursor-pointer font-semibold text-maroon-base">{{ $inquiry->owner_id ? 'Transfer conversation' : 'Assign conversation' }}</summary>
        <form method="post" action="{{ route('admin.conversation.coordinate', $inquiry) }}" class="mt-2 flex flex-wrap gap-2">
            @csrf
            <input type="hidden" name="previous_owner" value="{{ $inquiry->owner_id ?? 0 }}">
            <select name="recipient" aria-label="New conversation owner" required class="rounded border p-2">
                <option value="">Choose a new owner</option>
                @foreach($handlers as $handler)
                    <option value="{{ $handler->id }}">{{ $handler->full_name }} · {{ ucfirst($handler->role) }}</option>
                @endforeach
            </select>
            <button name="operation" value="transfer" class="inquiry-action">Assign owner</button>
        </form>
    </details>
    @endif
    <div class="flex flex-wrap items-center gap-3 text-sm">
        <strong>Conversation</strong>
        @if ($canResolve)
        <details class="relative">
            <summary id="conversation-state" class="thread-state cursor-pointer" data-state="{{ $inquiry->conversation_state }}">{{ $label }}</summary>
            <div class="absolute z-10 mt-1 w-44 rounded-lg border bg-white p-2 shadow">
                <button form="conversation-form" name="action" value="resolve" class="w-full rounded px-2 py-2 text-left hover:bg-cream-soft disabled:opacity-50" @disabled($inquiry->conversation_state === 'resolved')>Mark resolved</button>
            </div>
        </details>
        @else
        <span id="conversation-state" class="thread-state" data-state="{{ $inquiry->conversation_state }}">{{ $label }}</span>
        @endif
        <span id="conversation-next">{{ $next }}</span>
    </div>
    <div class="flex flex-wrap items-center gap-3 border-t border-border-card pt-3 text-sm">
        <strong>Admin decision</strong>@include('partials.inquiry-decision-badge', ['inquiry' => $inquiry])
        @if(in_array($inquiry->status, ['not_requested', 'pending'], true))
        <form method="post" action="{{ route('admin.conversation.coordinate', $inquiry) }}" class="flex flex-wrap gap-2">
            @csrf
            @if(auth('admin')->user()->isAdminRole())
                <a class="inquiry-action" href="{{ route('admin.inquiries.index', ['highlight_inquiry' => $inquiry->id]) }}">Make a decision</a>
                <button class="inquiry-action" name="operation" value="request">Queue for Admin review</button>
            @else
                <button class="inquiry-action" name="operation" value="request">Request Admin decision</button>
            @endif
            @if($inquiry->status === 'pending' && auth('admin')->user()->isAdminRole())
                <button class="inquiry-action" name="operation" value="clear_legacy">Reviewed · no decision needed</button>
            @endif
        </form>
        @elseif($inquiry->status === 'requested' && auth('admin')->user()->isAdminRole())
        <a class="inquiry-action" href="{{ route('admin.inquiries.index', ['highlight_inquiry' => $inquiry->id]) }}">Review decision</a>
        @endif
    </div>
    </header>
    <article class="rounded-xl bg-white p-5 border border-border-card">
        <h2 class="mb-2 font-serif text-lg font-bold">Original inquiry</h2>
        <strong>{{ $inquiry->full_name }}</strong> · {{ $inquiry->email }}
        <p class="whitespace-pre-wrap mt-2">{{ $inquiry->message }}</p>
    </article>
    <section class="space-y-3">
        <h2 class="font-serif text-lg font-bold">Conversation history</h2>
        <div id="conversation-history" role="log" aria-label="Conversation history" tabindex="0" class="thread-scroll space-y-4" aria-live="polite">
            @if($messages->isEmpty())<p id="thread-empty" class="text-sm text-ink-muted">No replies yet.</p>@endif
            @include('partials.conversation-messages')
        </div>
    </section>
    @if($inquiry->status === 'approved')
        @include('partials.schedule-change')
    @endif
    @foreach ($errors->all() as $error)<p role="alert" class="text-red-700">{{ $error }}</p>@endforeach
    <form method="post" id="conversation-form" class="space-y-3 rounded-xl border border-border-card bg-white p-5">
        @csrf
        <input type="hidden" name="request_key" value="{{ (string) Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="last_message" value="{{ $messages->last()?->id ?? 0 }}">
        @if (!$inquiry->owner_id || ($inquiry->owner_id != auth('admin')->id() && auth('admin')->user()->isAdminRole()))
            <button class="rounded border bg-white px-4 py-2" name="action" value="claim">{{ $inquiry->owner_id ? 'Take ownership' : 'Claim inquiry' }}</button>
        @endif
        @if (!$inquiry->owner_id || $inquiry->owner_id == auth('admin')->id())
            <label class="block font-semibold" for="conversation-body">Email reply to {{ $inquiry->email }}</label>
            <textarea id="conversation-body" class="w-full border rounded p-3 bg-white" name="body" maxlength="5000" rows="4">{{ old('body') }}</textarea>
            <div class="flex flex-wrap gap-2">
                <button class="inquiry-action primary" name="action" value="reply">Send reply <span aria-hidden="true">→</span></button>
                <button class="inquiry-action finish" name="action" value="reply_and_resolve"><span aria-hidden="true">✓</span> Send reply &amp; resolve</button>
            </div>
        @endif
    </form>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const last = document.querySelector('input[name="last_message"]');
    const history = document.getElementById('conversation-history');
    const firstUnread = history.querySelector('[data-unread-message]:not([hidden])');
    if (firstUnread) {
        history.scrollTop += firstUnread.closest('article').getBoundingClientRect().top - history.getBoundingClientRect().top - 12;
    } else {
        history.scrollTop = history.scrollHeight;
    }
    const observer = new IntersectionObserver(async entries => {
        for (const entry of entries) {
            const marker = entry.target;
            if (!entry.isIntersecting || document.hidden || marker.hidden || marker.dataset.saving) continue;
            marker.dataset.saving = '1';
            if (await markNotificationAsRead(marker.dataset.readNotification)) {
                marker.hidden = true;
                observer.unobserve(marker);
            }
            delete marker.dataset.saving;
        }
    });
    function watchUnread() {
        history.querySelectorAll('[data-read-notification]:not([hidden])').forEach(marker => {
            if (!marker.dataset.saving && marker.dataset.readNotification) {
                observer.unobserve(marker);
                observer.observe(marker);
            }
        });
    }
    watchUnread();
    history.addEventListener('click', event => {
        const tag = event.target.closest('[data-change-kind]');
        const form = document.getElementById('booking-change-form');
        if (!tag || !form) return;
        form.open = true;
        const kind = document.getElementById('change-kind');
        if (kind.value !== tag.dataset.changeKind) {
            kind.value = tag.dataset.changeKind;
            kind.dispatchEvent(new Event('change'));
        }
        kind.focus();
    });
    let checking = false;
    const states = @js($states);
    async function checkConversation() {
        if (document.hidden || checking) return;
        checking = true;
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('after', last.value);
            const response = await fetch(url, {headers: {Accept: 'application/json'}});
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
            const update = await response.json();
            updateReplyCount(update.unreadReplies);
            if (update.latest) {
                const followingLatest = history.scrollHeight - history.clientHeight - history.scrollTop < 40;
                document.getElementById('thread-empty')?.remove();
                history.querySelectorAll('[data-change-kind]').forEach(tag => tag.remove());
                history.insertAdjacentHTML('beforeend', update.html);
                if (followingLatest) history.scrollTop = history.scrollHeight;
                last.value = update.latest;
            }
            const unread = new Set(update.unreadMessageIds.map(String));
            document.querySelectorAll('[data-unread-message]').forEach(marker => {
                marker.hidden = !unread.has(marker.dataset.unreadMessage);
            });
            watchUnread();
            const [label, next] = states[update.state];
            const badge = document.getElementById('conversation-state');
            badge.dataset.state = update.state;
            badge.textContent = label;
            document.getElementById('conversation-next').textContent = next;
            const resolve = document.querySelector('button[value="resolve"]');
            if (resolve) resolve.disabled = update.state === 'resolved';
        } catch {
            // A later poll retries transient connection errors.
        } finally {
            checking = false;
        }
    }
    setInterval(checkConversation, 20000);
    document.addEventListener('visibilitychange', checkConversation);
})();
</script>
@endpush
