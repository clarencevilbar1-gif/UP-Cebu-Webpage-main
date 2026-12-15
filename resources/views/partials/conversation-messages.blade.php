@foreach ($messages as $message)
    @php
        $visitor = $message->direction === 'in';
        $name = $visitor ? $inquiry->full_name : ($message->author ?? 'Office');
        $parts = preg_split('/\s+/u', trim($name));
        $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    @endphp
    <article class="flex items-start gap-2 {{ $visitor ? '' : 'flex-row-reverse' }}">
        <span aria-hidden="true" class="thread-avatar {{ $visitor ? 'bg-amber-200 text-amber-950' : 'bg-maroon-base text-white' }}">{{ $initials }}</span>
        <div class="thread-bubble rounded-2xl border p-3 sm:p-4 shadow-sm {{ $visitor ? 'rounded-tl-sm bg-white border-border-card' : 'rounded-tr-sm bg-rose-50 border-rose-200' }}">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <strong>{{ $name }}</strong>
            <span class="text-xs text-ink-muted">{{ $message->direction === 'in' ? 'Visitor' : 'Office' }} · {{ $message->created_at }} · {{ ucfirst($message->delivery) }}</span>
            @if($message->direction === 'in')
                <span data-read-notification="{{ $message->readNotification }}" data-unread-message="{{ $message->id }}" @if(!$message->unread) hidden @endif class="rounded-full bg-amber-100 px-2 py-1 text-xs font-bold text-amber-900">Unread reply</span>
            @endif
        </div>
        <p class="whitespace-pre-wrap break-words mt-2">{{ $message->body }}</p>
        @if($message->suggestDecision ?? false)
            @if(auth('admin')->user()->isAdminRole())
                <button data-decision-suggestion="{{ $message->id }}" data-make-decision type="button" aria-haspopup="dialog" aria-controls="thread-decision" class="decision-suggestion">
                    Make decision @include('partials.action-arrow')
                </button>
            @else
                <button data-decision-suggestion="{{ $message->id }}" data-request-decision type="button" aria-haspopup="dialog" class="decision-suggestion" title="Notify Admin without emailing the visitor">
                    Request Admin decision
                    @include('partials.action-arrow')
                </button>
            @endif
        @endif
        @if($message->suggestedChange ?? null)
            <button type="button" data-change-kind="{{ $message->suggestedChange }}" aria-controls="booking-change-form" class="change-suggestion"
                    @if(!empty($message->scheduleTimes)) data-original="{{ $message->scheduleTimes['original'] }}" data-proposed="{{ $message->scheduleTimes['proposed'] }}" @endif>
                {{ $message->suggestedChange === 'time' ? 'Request schedule change' : 'Request change · ' . \App\Models\BookingChange::KINDS[$message->suggestedChange] }}
                @include('partials.action-arrow')
            </button>
        @endif
        @if ($message->quoted !== null)
            <details class="mt-3 text-sm text-ink-muted">
                <summary class="cursor-pointer">Show quoted email</summary>
                <p class="whitespace-pre-wrap break-words mt-2">{{ $message->quoted }}</p>
            </details>
        @endif
        </div>
    </article>
@endforeach
