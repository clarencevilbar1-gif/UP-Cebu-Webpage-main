@if($pendingChanges->isNotEmpty())
<section class="booking-review" aria-labelledby="booking-review-heading">
    <h2 id="booking-review-heading">Booking changes awaiting your decision <span>{{ $pendingChanges->count() }}</span></h2>
    <ul class="max-h-72 overflow-y-auto divide-y divide-border-card">
        @foreach($pendingChanges as $item)
        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0">
                <p class="font-bold">#{{ $item->id }} · {{ $item->full_name }}</p>
                <dl class="booking-comparison">
                    <div><dt>Still confirmed</dt><dd>{{ $item->latestChange->terms(false) }}</dd></div>
                    <div><dt>Requested</dt><dd>{{ $item->latestChange->terms(true) }}</dd></div>
                </dl>
            </div>
            <a class="decision-link" href="{{ route('admin.conversation.show', $item) }}#booking-review" aria-label="Review change for inquiry #{{ $item->id }}">Review change @include('partials.action-arrow')</a>
        </li>
        @endforeach
    </ul>
</section>
@endif
@if($followUps->isNotEmpty() || $recentDecisions->isNotEmpty() || $decisionUnread)
<details class="decision-tray">
    <summary>
        <span class="decision-summary-label">
            @include('partials.decision-bell', ['unread' => $decisionUnread])
            <span><strong>{{ !$followUps->count() && !$decisionUnread ? 'Recent admin decisions' : 'Admin decisions' }}</strong>@if($followUps->isNotEmpty()) · {{ $followUps->count() }} needing follow-up @endif @if($decisionUnread) · <strong>{{ $decisionUnread }} unread</strong>@endif</span>
        </span>
        <span class="decision-toggle">View <span aria-hidden="true">▾</span></span>
    </summary>
    <ul class="max-h-64 overflow-y-auto divide-y divide-border-card">
        @foreach($followUps->concat($recentDecisions) as $item)
        @if($recentDecisions->first()?->id === $item->id)
        <li class="bg-cream-soft px-4 py-1 text-xs font-bold text-ink-muted">Recent decisions</li>
        @endif
        @php($active = in_array($item->conversation_state, ['staff_follow_up', 'needs_response'], true))
        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2">
            <div class="min-w-0">
                <p class="text-sm font-bold"><span class="outcome-{{ $item->latestChange?->status ?? $item->status }}">{{ $item->latestChange?->headline() ?? ('Admin ' . $item->status) }}</span> · inquiry #{{ $item->id }} · {{ match($item->conversation_state) {
                    'needs_response' => 'Needs response', 'staff_follow_up' => 'Staff follow-up',
                    'waiting_for_inquirer' => 'Waiting for inquirer', 'answered' => 'Answered', default => 'Resolved'
                } }}</p>
                @if($item->latestChange?->status === 'pending')
                    <p class="text-xs">Confirmed · {{ $item->latestChange->terms(false) }} · Requested · {{ $item->latestChange->terms(true) }}</p>
                @endif
                <p class="text-xs text-ink-muted">{{ $item->full_name }} · {{ $item->subject }}</p>
            </div>
            @if($decisionLinks->has($item->id))
            <form action="{{ route('admin.notifications.open', $decisionLinks[$item->id]->id) }}" method="post">@csrf
                <button class="decision-link" aria-label="{{ $active ? 'Follow up on' : 'View' }} inquiry #{{ $item->id }}">{{ $active ? 'Follow up' : 'View' }} @include('partials.action-arrow')</button>
            </form>
            @else
            <a href="{{ route('admin.conversation.show', $item) }}" aria-label="{{ $active ? 'Follow up on' : 'View' }} inquiry #{{ $item->id }}" class="decision-link">{{ $active ? 'Follow up' : 'View' }} @include('partials.action-arrow')</a>
            @endif
        </li>
        @endforeach
    </ul>
    @if($decisionUnread)
    <a class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-maroon-base" href="{{ route('admin.notifications.index', ['filter' => 'decisions']) }}">Unread decisions ({{ $decisionUnread }}) @include('partials.action-arrow')</a>
    @endif
</details>
@endif
