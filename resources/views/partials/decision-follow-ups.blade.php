@if($decisionRequests->isNotEmpty())
<details class="decision-tray" id="admin-decision-requests">
    <summary>
        <span class="decision-summary-label">
            @include('partials.decision-bell', ['unread' => $requestAlerts->isNotEmpty()])
            <span><strong>{{ $decisionRequests->count() }} {{ Str::plural('inquiry', $decisionRequests->count()) }} awaiting your decision</strong>
                @if($requestAlerts->isNotEmpty()) · {{ $requestAlerts->count() }} unread @endif
            </span>
        </span>
        <span class="decision-toggle">View <span aria-hidden="true">▾</span></span>
    </summary>
    <ul class="max-h-64 overflow-y-auto divide-y divide-border-card">
        @foreach($decisionRequests as $item)
        @php($alert = $requestAlerts->get($item->id))
        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0 flex-1 basis-60 break-words">
                <p class="text-sm font-bold">#{{ $item->id }} · {{ $item->full_name }}
                    @if($alert)<span class="rounded-full bg-amber-100 px-2 text-xs text-amber-900">Unread</span>@endif
                </p>
                <p class="text-sm text-ink-muted">{{ $item->subject }}</p>
            </div>
            @if($alert)
            <form action="{{ route('admin.notifications.open', $alert->id) }}" method="post">
                @csrf
                <button class="decision-link" aria-label="Review inquiry #{{ $item->id }}">Review inquiry @include('partials.action-arrow')</button>
            </form>
            @else
            <a class="decision-link" href="{{ route('admin.conversation.show', $item) }}#decision-review" aria-label="Review inquiry #{{ $item->id }}">Review inquiry @include('partials.action-arrow')</a>
            @endif
        </li>
        @endforeach
    </ul>
</details>
@endif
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
<details class="decision-tray" id="decision-history">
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
        @php($active = $item->conversation_state === 'staff_follow_up')
        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2">
            <div class="min-w-0">
                <p class="flex flex-wrap items-center gap-2 text-sm font-bold">
                    <span><span class="outcome-{{ $item->latestChange?->status ?? $item->status }}">{{ $item->latestChange?->headline() ?? ('Admin ' . $item->status) }}</span> · inquiry #{{ $item->id }}</span>
                    <span class="thread-state" data-state="{{ $item->conversation_state }}">{{ ucfirst(str_replace('_', ' ', $item->conversation_state)) }}</span>
                </p>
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
