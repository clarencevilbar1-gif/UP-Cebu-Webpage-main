@php
    $admin = auth('admin')->user()->isAdminRole();
    $time = $byKind->get('time');
    $slot = $time?->status === 'approved' ? $time->proposed_slot : $time?->original_slot;
    $date = $slot ? substr($slot, 0, 10) : $inquiry->preferred_date?->toDateString();
    $suggestedTimes = $messages->last()?->scheduleTimes ?? [];
    if ($slot && substr($slot, 11, 5) !== ($suggestedTimes['original'] ?? null)) {
        $suggestedTimes = [];
    }
    $confirmedTerms = $byKind->except(['time'])->map(fn ($row) => $row->terms($row->status === 'approved'));
@endphp
<section id="booking-review" class="scroll-mt-24 border-t pt-3 text-sm space-y-2">
    @foreach($byKind as $term)
        @continue($term->status === 'pending')
        <p><strong>Confirmed · {{ \App\Models\BookingChange::KINDS[$term->kind] }}</strong> · {{ $term->terms($term->status === 'approved') }}</p>
    @endforeach
    @if($change?->status === 'pending')
        <div class="booking-options">
            @foreach([false, true] as $proposed)
                @php
                    $isTime = $change->kind === 'time';
                    $terms = $change->terms($proposed);
                    $clock = $isTime ? \Illuminate\Support\Carbon::parse($proposed ? $change->proposed_slot : $change->original_slot) : null;
                @endphp
                <div class="booking-option {{ $proposed ? 'proposed' : 'confirmed' }}">
                    <div class="booking-label">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/><path d="{{ $proposed ? 'M12 7v5l3 2' : 'M8 12l3 3 5-6' }}"/>
                        </svg>
                        {{ $proposed ? 'Requested · awaiting approval' : 'Currently confirmed' }}
                    </div>
                    @if($isTime)
                        <strong class="booking-time">{{ $clock->format('g:i A') }} <small>PHT</small></strong>
                        <span>{{ $clock->format('l, M j, Y') }}</span>
                    @else
                        <span>{{ \App\Models\BookingChange::KINDS[$change->kind] }}</span>
                        <strong>{{ $terms }}</strong>
                    @endif
                    @if($admin)
                        <button form="change-decision" class="inquiry-action" name="operation" value="{{ $proposed ? 'approve' : 'decline' }}">
                            {{ $proposed ? ($isTime ? 'Approve ' . $terms : 'Approve proposed change') : ($isTime ? 'Decline · keep ' . $terms : 'Decline · keep confirmed terms') }}
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
        @if($admin)
        @if($reviewNoticeIds)
        @push('scripts')
        <script>
            (() => {
                const ids = @js($reviewNoticeIds);
                let visible = false;
                let saving = false;
                async function acknowledge() {
                    if (!visible || document.hidden || saving) return;
                    saving = true;
                    for (const id of [...ids]) {
                        if (await markNotificationAsRead(id, true)) ids.splice(ids.indexOf(id), 1);
                    }
                    saving = false;
                    if (!ids.length) observer.disconnect();
                }
                const observer = new IntersectionObserver(([entry]) => {
                    visible = entry.isIntersecting;
                    acknowledge();
                });
                observer.observe(document.getElementById('booking-review'));
                document.addEventListener('visibilitychange', acknowledge);
            })();
        </script>
        @endpush
        @endif
        <form id="change-decision" method="post" action="{{ route('admin.conversation.schedule', $inquiry) }}" hidden>
            @csrf
            <input type="hidden" name="last_change" value="{{ $change->id }}">
        </form>
        @endif
    @elseif($admin || $inquiry->owner_id == auth('admin')->id())
        <details id="booking-change-form" @if($errors->any()) open @endif>
            <summary class="cursor-pointer font-semibold text-maroon-base">Request approval for a change</summary>
            <form method="post" action="{{ route('admin.conversation.schedule', $inquiry) }}" class="mt-3 space-y-3">
                @csrf
                <input type="hidden" name="last_change" value="{{ $change?->id ?? 0 }}">
                <p>The current booking stays confirmed until Admin approves the change.</p>
                <label class="block">What needs to change?
                    <select name="kind" id="change-kind" class="rounded border p-2">
                        @foreach(\App\Models\BookingChange::KINDS as $key => $label)
                            <option value="{{ $key }}" @selected(old('kind', 'time') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <fieldset id="change-time" class="space-y-2">
                    <legend>Appointment in Philippine time</legend>
                    <p class="text-xs text-ink-muted" id="time-review">
                        @if($suggestedTimes)
                            Times suggested from the visitor’s reply.
                        @endif
                        Check both dates and AM/PM against the confirmed appointment before forwarding.
                    </p>
                    @foreach(['original' => 'Currently confirmed', 'proposed' => 'Requested · needs approval'] as $key => $label)
                        @php($locked = $key === 'original' && $slot)
                        <fieldset class="flex flex-wrap gap-2">
                            <legend class="font-semibold">{{ $label }}</legend>
                            <label>Date <input type="date" required name="{{ $key }}_date" value="{{ $locked ? $date : old($key . '_date', $date) }}" @readonly($locked) class="rounded border p-2"></label>
                            <label>Time <input type="time" required name="{{ $key }}_time" value="{{ $locked ? substr($slot, 11, 5) : old($key . '_time', $suggestedTimes[$key] ?? '') }}" @readonly($locked) class="rounded border p-2"></label>
                        </fieldset>
                    @endforeach
                </fieldset>
                <fieldset id="change-terms" hidden disabled class="space-y-2">
                    <label class="block">Currently confirmed <input required maxlength="500" name="original_terms" value="{{ old('original_terms') }}" class="w-full rounded border p-2"></label>
                    <label class="block">Requested · needs approval <input required maxlength="500" name="proposed_terms" value="{{ old('proposed_terms') }}" class="w-full rounded border p-2"></label>
                </fieldset>
                <button class="inquiry-action primary" name="operation" value="request">Forward to Admin &amp; email visitor</button>
            </form>
        </details>
        <script>
            (() => {
                const kind = document.getElementById('change-kind');
                const times = document.getElementById('change-time');
                const terms = document.getElementById('change-terms');
                const confirmed = @js($confirmedTerms);
                function showFields(reset) {
                    terms.disabled = terms.hidden = kind.value === 'time';
                    times.disabled = times.hidden = !terms.hidden;
                    const original = terms.querySelector('[name="original_terms"]');
                    original.readOnly = Object.hasOwn(confirmed, kind.value);
                    if (original.readOnly || reset) original.value = confirmed[kind.value] || '';
                    if (reset) terms.querySelector('[name="proposed_terms"]').value = '';
                }
                kind.addEventListener('change', () => showFields(true));
                showFields(false);
            })();
        </script>
    @endif
</section>
