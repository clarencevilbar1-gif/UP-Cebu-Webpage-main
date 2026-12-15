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
    <p id="thread-changed" hidden role="alert" class="text-sm font-semibold text-maroon-base">The owner or decision changed. Copy any draft, then <a class="underline" href="{{ route('admin.conversation.show', $inquiry) }}">reload the conversation</a>.</p>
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
        <span id="conversation-state" class="thread-state" data-state="{{ $inquiry->conversation_state }}">{{ $label }}</span>
        <span id="conversation-next">{{ $next }}</span>
    </div>
    <div class="flex flex-wrap items-center gap-3 border-t border-border-card pt-3 text-sm">
        <strong>Admin decision</strong>@include('partials.inquiry-decision-badge', ['inquiry' => $inquiry])
    </div>
    </header>
    <article class="rounded-xl bg-white p-5 border border-border-card">
        <h2 class="mb-2 font-serif text-lg font-bold">Original inquiry</h2>
        <strong>{{ $inquiry->full_name }}</strong> · {{ $inquiry->email }}
        <p class="whitespace-pre-wrap mt-2">{{ $inquiry->message }}</p>
        @include('partials.inquiry-thread-actions')
    </article>
    <section class="space-y-3" id="decision-review">
        <h2 class="font-serif text-lg font-bold">Conversation history</h2>
        <div id="conversation-history" role="log" aria-label="Conversation history" tabindex="0" class="thread-scroll space-y-4" aria-live="polite">
            @if($messages->isEmpty())<p id="thread-empty" class="text-sm text-ink-muted">No replies yet.</p>@endif
            @include('partials.conversation-messages')
            @if(auth('admin')->user()->isAdminRole() && $inquiry->status === 'requested')
                <div class="thread-review-action">
                    <strong>Awaiting your decision</strong>
                    <button type="button" id="open-decision" class="decision-suggestion" aria-haspopup="dialog" aria-controls="thread-decision">
                        Make decision @include('partials.action-arrow')
                    </button>
                </div>
            @endif
        </div>
        @if ($canResolve)
        <div class="flex justify-end">
            <button type="submit" form="conversation-form" name="action" value="resolve"
                    class="inquiry-action finish disabled:opacity-50 {{ $suggestResolve ? 'resolve-hint' : '' }}" title="Close the conversation without sending an email"
                    @disabled($inquiry->conversation_state === 'resolved')><span aria-hidden="true">✓</span> Mark resolved</button>
        </div>
        @endif
    </section>
    @if($inquiry->status === 'approved')
        @include('partials.schedule-change')
    @endif
    @foreach ($errors->all() as $error)<p role="alert" class="text-red-700">{{ $error }}</p>@endforeach
    @if(auth('admin')->user()->isStaff() && $inquiry->owner?->isAdminRole())
        <form method="post" action="{{ route('admin.conversation.coordinate', $inquiry) }}" class="thread-cover">
            @csrf
            <input type="hidden" name="previous_owner" value="{{ $inquiry->owner_id }}">
            <input type="hidden" name="recipient" value="{{ auth('admin')->id() }}">
            <input type="hidden" name="reviewed_message" value="{{ $messages->last()?->id ?? 0 }}">
            <strong class="cover-heading">
                @if($inquiry->conversation_state === 'needs_response' && $messages->last()?->direction === 'in')
                    Visitor replied {{ \Illuminate\Support\Carbon::parse($messages->last()->created_at)->diffForHumans() }}
                @else
                    {{ $inquiry->owner->full_name }} is handling this inquiry
                @endif
            </strong>
            <p>Step in if Admin asked you to help or you’re covering their inbox. If you’re unsure who’s responding, check with Admin first.</p>
            <div class="cover-actions">
                <button class="inquiry-action primary cover-button" name="operation" value="transfer" aria-describedby="cover-effect">
                    <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 18 3 21V6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v9a3 3 0 0 1-3 3Z"/><path d="m8 10 3 3 5-5"/>
                    </svg>
                    Take over conversation
                    <svg class="cover-arrow" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </button>
                <p id="cover-effect">You’ll handle replies. Admin gets a notice and keeps decision authority. No email goes to the visitor.</p>
            </div>
        </form>
    @endif
    <form method="post" id="conversation-form" @if($canResolve) class="space-y-3 rounded-xl border border-border-card bg-white p-5" @else hidden @endif>
        @csrf
        <input type="hidden" name="request_key" value="{{ (string) Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="last_message" value="{{ $messages->last()?->id ?? 0 }}">
        <input type="hidden" name="previous_owner" value="{{ $inquiry->owner_id ?? 0 }}">
        @if ($canResolve)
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
    const decision = document.querySelector('dialog.decision-dialog');
    document.addEventListener('click', event => {
        const trigger = event.target.closest('#open-decision, [data-make-decision], [data-request-decision]');
        if (!trigger || !decision || decision.open) return;
        const expected = decision.querySelector('[name="expected_message"]');
        if (expected && trigger.dataset.makeDecision !== undefined) {
            expected.value = trigger.dataset.decisionSuggestion;
        }
        const reviewed = decision.querySelector('[name="reviewed_message"]');
        if (reviewed) {
            reviewed.disabled = !trigger.dataset.decisionSuggestion;
            reviewed.value = trigger.dataset.decisionSuggestion || '';
        }
        decision.querySelector('[data-draft]').hidden = !document.getElementById('conversation-body')?.value.trim();
        decision.showModal();
    });
    decision?.querySelector('form').addEventListener('submit', event => {
        if (decision.dataset.saving) return event.preventDefault();
        decision.dataset.saving = 'true';
        if (event.submitter) event.submitter.textContent = 'Saving…';
    });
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
    document.getElementById('change-time')?.addEventListener('input', event => {
        event.currentTarget.dataset.edited = 'true';
    });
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
            if (Number(update.ownerId) !== {{ (int) $inquiry->owner_id }} || update.decision !== @json($inquiry->status)) {
                history.querySelector('[data-decision-suggestion]')?.remove();
                if (!document.getElementById('conversation-body')?.value.trim()) {
                    window.location.reload();
                    return;
                }
                document.getElementById('thread-changed').hidden = false;
                document.querySelectorAll('#conversation-form button, button[value="resolve"]').forEach(button => button.disabled = true);
                return;
            }
            updateReplyCount(update.unreadReplies);
            if (update.latest) {
                const followingLatest = history.scrollHeight - history.clientHeight - history.scrollTop < 40;
                document.getElementById('thread-empty')?.remove();
                history.querySelectorAll('[data-change-kind], [data-decision-suggestion]').forEach(tag => tag.remove());
                const review = history.querySelector('.thread-review-action');
                if (review) review.insertAdjacentHTML('beforebegin', update.html);
                else history.insertAdjacentHTML('beforeend', update.html);
                const times = document.getElementById('change-time');
                if (times) {
                    const tag = history.querySelector('[data-change-kind="time"][data-original]');
                    const original = times.querySelector('[name="original_time"]');
                    const suggested = tag && (!original.readOnly || original.value === tag.dataset.original);
                    const untouched = !times.dataset.edited && !times.closest('details').open;
                    if (untouched) {
                        if (!original.readOnly) original.value = suggested ? tag.dataset.original : '';
                        times.querySelector('[name="proposed_time"]').value = suggested ? tag.dataset.proposed : '';
                    }
                    document.getElementById('time-review').textContent = (untouched && suggested
                        ? 'Times suggested from the visitor’s reply. ' : 'New message received. ') +
                        'Check both dates and AM/PM against the confirmed appointment before forwarding.';
                }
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
            if (resolve) {
                resolve.disabled = update.state === 'resolved';
                if (update.latest || update.state !== 'needs_response') {
                    resolve.classList.toggle('resolve-hint', update.state === 'needs_response' && update.suggestResolve);
                }
            }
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
