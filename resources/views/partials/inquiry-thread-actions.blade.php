@php
    $isAdmin = auth('admin')->user()->isAdminRole();
    $canClaim = !$isAdmin && !$inquiry->owner_id;
    $canDecide = $isAdmin && in_array($inquiry->status, ['not_requested', 'pending', 'requested'], true);
    $canRequest = !$isAdmin && $canResolve
        && in_array($inquiry->status, ['not_requested', 'pending'], true);
@endphp
@if($canClaim || ($canDecide && $inquiry->status !== 'requested') || $canRequest)
<div class="thread-actions">
    @if($canClaim)
        <button class="inquiry-action thread-claim" form="conversation-form" name="action" value="claim">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="7" r="4"/><path d="M2 21v-2a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v2M16 9l2 2 4-5"/>
            </svg>
            {{ $inquiry->owner_id ? 'Take ownership' : 'Claim inquiry' }}
        </button>
    @endif
    @if($canDecide && $inquiry->status !== 'requested')
        <button type="button" class="inquiry-action primary" id="open-decision" aria-haspopup="dialog">
            Make decision <span aria-hidden="true">→</span>
        </button>
    @endif
    @if($canRequest)
        <button type="button" class="inquiry-action primary" data-request-decision aria-haspopup="dialog">Request Admin decision →</button>
    @elseif($isAdmin && $inquiry->status === 'pending')
        <form method="post" action="{{ route('admin.conversation.coordinate', $inquiry) }}">
            @csrf
            <button class="inquiry-action" name="operation" value="clear_legacy">Reviewed · no decision needed</button>
        </form>
    @endif
</div>
@endif
@if($canRequest)
<dialog id="request-decision" class="decision-dialog" aria-labelledby="request-heading" aria-describedby="request-effect">
    <form method="post" action="{{ route('admin.conversation.coordinate', $inquiry) }}">
        @csrf
        <input type="hidden" name="operation" value="request">
        <input type="hidden" name="reviewed_message" disabled>
        <header>
            <strong>Inquiry #{{ $inquiry->id }} · {{ $inquiry->full_name }}</strong>
            <h2 id="request-heading">Request an Admin decision?</h2>
            <p>{{ $inquiry->subject }}</p>
        </header>
        <p class="decision-note" id="request-effect">Admin will be notified to approve or decline this inquiry. The visitor won’t receive an email.</p>
        <p data-draft hidden role="alert">Your unsent reply will be lost. Cancel to keep editing it.</p>
        <footer>
            <button type="button" class="inquiry-action" autofocus onclick="this.closest('dialog').close()">Cancel</button>
            <button type="submit" class="inquiry-action primary">Send request →</button>
        </footer>
    </form>
</dialog>
@elseif($canDecide)
<dialog id="thread-decision" class="decision-dialog" aria-labelledby="thread-decision-heading">
    <form method="post" action="{{ route('admin.inquiries.update', $inquiry) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="from_conversation" value="1">
        <input type="hidden" name="expected_status" value="{{ $inquiry->status }}">
        <input type="hidden" name="expected_owner" value="{{ $inquiry->owner_id ?? 0 }}">
        <input type="hidden" name="expected_state" value="{{ $inquiry->conversation_state }}">
        <input type="hidden" name="expected_message" value="{{ $messages->last()?->id ?? 0 }}">
        <header>
            <strong>Inquiry #{{ $inquiry->id }} · {{ $inquiry->full_name }}</strong>
            <h2 id="thread-decision-heading">{{ $inquiry->subject }}</h2>
            <p>Approving or declining will email {{ $inquiry->email }}.</p>
        </header>
        @if($inquiry->review_status === 'needs_revision')
            <p role="alert">Flagged by the Director · {{ $inquiry->director_comments }}</p>
        @endif
        <p data-draft hidden role="alert">Your unsent reply will be lost. Cancel to keep editing it.</p>
        <p class="decision-note">@if($inquiry->isReserved())This decision releases the reservation. @endif Staff will handle follow-up and visitor replies.</p>
        <footer>
            <button type="button" autofocus class="inquiry-action" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="inquiry-action reject" name="status" value="declined">✕ Decline</button>
            <button class="inquiry-action accept" name="status" value="approved">✓ Approve</button>
        </footer>
    </form>
</dialog>
@endif
