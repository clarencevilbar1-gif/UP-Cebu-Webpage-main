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
    $canResolve = !$inquiry->owner_id || $inquiry->owner_id == auth('admin')->id();
    $reserved = $inquiry->isReserved();
    $mine = $inquiry->owner_id == auth('admin')->id();
    $admin = auth('admin')->user()->isAdminRole();
    if ($reserved) {
        $states['staff_follow_up'] = ['Admin follow-up', 'Admin owes the visitor an update'];
        $states['needs_response'] = ['Needs response', 'Admin to respond'];
    }
    [$label, $next] = $states[$inquiry->conversation_state];
@endphp
@if($admin && $mine && $reserved)
    <aside id="reservation-reminder" aria-label="Your reservation">
        <details open>
        <summary>
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="4" y="10" width="16" height="12" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3M12 15v2"/>
            </svg>
            <strong>Reserved by you</strong>
            <span class="reservation-reference">Inquiry #{{ $inquiry->id }}</span>
            @if($inquiry->admin_reserved_at)
                <span class="reservation-clock">Elapsed <time role="timer" aria-label="Reservation elapsed time" data-elapsed="{{ max(0, now()->timestamp - $inquiry->admin_reserved_at->timestamp) }}"></time></span>
            @endif
        </summary>
        <div class="reservation-controls">
            <strong>Under your management</strong>
            <p>Staff takeover is blocked during review.</p>
            <p class="reservation-emphasis">Once you approve or decline, the reservation ends and Staff handles follow-up.</p>
            <button class="inquiry-action" form="conversation-form" name="action" value="release">Release reservation</button>
            @if($handlers->isNotEmpty())
                @include('partials.inquiry-transfer')
            @endif
        </div>
        </details>
    </aside>
@endif
<section class="mx-auto max-w-3xl space-y-6 py-5">
    <a href="{{ route('admin.inquiries.index') }}" class="inquiry-action text-sm"><span aria-hidden="true">←</span> Back to inquiries</a>
    <header class="rounded-xl bg-white border border-border-card p-5 space-y-3">
    <h1 class="font-serif text-2xl font-bold">Inquiry #{{ $inquiry->id }} · {{ $inquiry->subject }}</h1>
    <p class="text-sm text-ink-muted">Owner · {{ $inquiry->owner?->full_name ?? 'Unassigned' }}</p>
    @if($reserved ? !$mine : $admin)
        <div id="management-panel" class="management-panel" data-reserved="{{ (int) $reserved }}" tabindex="-1">
            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <rect x="4" y="10" width="16" height="12" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3M12 15v2"/>
            </svg>
            <div>
                @if($reserved)
                    <strong>Reserved by Admin</strong>
                    <p>Staff takeover is blocked during review.</p>
                    <p class="reservation-emphasis">Once Admin approves or declines, the reservation ends and Staff handles follow-up.</p>
                @else
                    <strong>{{ $mine ? 'Staff coverage is enabled' : 'Choose how to claim this conversation' }}</strong>
                    <p>Staff can step in after {{ config('inquiries.admin_takeover_hours') }} hours of waiting.</p>
                    <p class="reservation-emphasis">Reserve to block takeover during review. Once you approve or decline, Staff handles follow-up.</p>
                @endif
            </div>
            @unless($reserved)
                <div class="management-actions">
                    @unless($mine)
                        <button class="inquiry-action" form="conversation-form" name="action" value="claim">{{ $inquiry->owner_id ? 'Take ownership' : 'Claim inquiry' }}</button>
                    @endunless
                    <button class="inquiry-action primary" form="conversation-form" name="action" value="{{ $mine ? 'reserve' : 'claim_reserved' }}">
                        Keep under my management
                    </button>
                </div>
            @endunless
        </div>
    @endif
    <details class="text-sm">
        <summary class="cursor-pointer font-semibold text-maroon-base">Ownership history ({{ $ownership->count() }})</summary>
        <ol class="mt-2 space-y-2">
            @forelse($ownership as $entry)
                <li class="rounded-lg border-l-4 border-amber-500 bg-stone-50 px-3 py-2">
                    <div class="flex flex-wrap justify-between gap-1">
                        <strong class="text-maroon-base">{{ $entry->action }}</strong>
                        <span class="text-xs text-ink-muted">{{ \Illuminate\Support\Carbon::parse($entry->created_at)->timezone('Asia/Manila')->format('M j, Y · g:i A') }} PHT</span>
                    </div>
                    <p>{{ $entry->previous_name ?? 'Unassigned' }} → <strong>{{ $entry->next_name }}</strong></p>
                    <p class="text-xs text-ink-muted">By {{ $entry->actor_name }}</p>
                </li>
            @empty
                <li class="text-ink-muted">No ownership changes recorded yet.</li>
            @endforelse
        </ol>
    </details>
    <p id="thread-changed" hidden role="alert" class="text-sm font-semibold text-maroon-base">The owner or decision changed. Copy any draft, then <a class="underline" href="{{ route('admin.conversation.show', $inquiry) }}">reload the conversation</a>.</p>
    @if(!$reserved && ($canResolve || $admin) && ($inquiry->owner_id || $admin) && $handlers->isNotEmpty())
        @include('partials.inquiry-transfer')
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
    @if($takeoverAt && $coverage !== 'ready')
        <div class="thread-cover">
            <strong class="cover-heading">{{ $inquiry->owner->full_name }} is handling this inquiry</strong>
            <p>You can take over from {{ $takeoverAt->timezone('Asia/Manila')->format('M j, Y · g:i A') }} PHT if it still needs attention. The owner or an Admin can transfer it sooner.</p>
        </div>
    @elseif($coverage === 'ready')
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
            <p>This inquiry has been waiting at least {{ $inquiry->takeoverHours() }} {{ Str::plural('hour', $inquiry->takeoverHours()) }}. If {{ $inquiry->owner->full_name }} is unavailable, you can take over without approval.</p>
            <div class="cover-actions">
                <button class="inquiry-action primary cover-button" name="operation" value="transfer" aria-describedby="cover-effect">
                    <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 18 3 21V6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v9a3 3 0 0 1-3 3Z"/><path d="m8 10 3 3 5-5"/>
                    </svg>
                    Take over conversation
                    <svg class="cover-arrow" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </button>
                <p id="cover-effect">The previous owner will be notified. Only Admin can approve or decline. No email goes to the visitor.</p>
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
    const reminder = document.getElementById('reservation-reminder');
    if (reminder) {
        const compact = matchMedia('(max-width:81rem)');
        const setCardLayout = () => reminder.querySelector('details').open = !compact.matches;
        setCardLayout();
        compact.addEventListener('change', setCardLayout);
        const nav = document.querySelector('body > header');
        if (nav) {
            new ResizeObserver(() => reminder.parentElement.style.setProperty('--nav-height', nav.offsetHeight + 'px')).observe(nav);
        }
        const timer = reminder.querySelector('time');
        if (timer) {
            const start = Date.now() - Number(timer.dataset.elapsed) * 1000;
            const renderElapsed = () => {
                const s = Math.max(0, Math.floor((Date.now() - start) / 1000));
                timer.textContent = [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60]
                    .map(n => String(n).padStart(2, '0')).join(':');
            };
            renderElapsed();
            setInterval(renderElapsed, 1000);
        }
    }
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
            if (Number(update.ownerId) !== {{ (int) $inquiry->owner_id }} || update.decision !== @json($inquiry->status)
                || update.reserved !== @json($reserved) || update.reservedAt !== @json($inquiry->admin_reserved_at?->timestamp)
                || update.coverage !== @json($coverage) || (update.latest && document.querySelector('form.thread-cover'))) {
                if (reminder && (!update.reserved || Number(update.ownerId) !== {{ (int) $inquiry->owner_id }})) reminder.remove();
                history.querySelector('[data-decision-suggestion]')?.remove();
                if (!document.getElementById('conversation-body')?.value.trim()) {
                    window.location.reload();
                    return;
                }
                document.getElementById('thread-changed').hidden = false;
                document.querySelectorAll('#conversation-form button, button[form="conversation-form"]').forEach(button => button.disabled = true);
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
