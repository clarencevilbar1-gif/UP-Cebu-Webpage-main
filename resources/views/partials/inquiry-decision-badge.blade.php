@php
    $amendment = $inquiry->status === 'approved' ? $inquiry->latestChange : null;
    $style = match ($amendment?->status === 'pending' ? 'requested' : $inquiry->status) {
        'requested' => 'bg-amber-100 text-amber-900 border-amber-400',
        'pending' => 'bg-gold-light text-gold-deep border-gold-base/30',
        'approved' => 'bg-green-100 text-green-800 border-green-300',
        'declined', 'rejected' => 'bg-red-100 text-red-800 border-red-300',
        default => 'bg-gray-100 text-gray-700 border-gray-300',
    };
@endphp
<span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] uppercase font-bold {{ $style }}">
    @if ($inquiry->status === 'requested')
        <span aria-hidden="true">&#9201;</span>
    @endif
    {{ $amendment?->headline() ?? ($inquiry->status === 'rejected' ? 'Declined' : $inquiry->decisionLabel()) }}
</span>
@if($amendment?->status === 'pending' && !request()->routeIs('admin.conversation.show'))
    <div class="text-xs whitespace-normal">Confirmed · {{ $amendment->terms(false) }}<br>Requested · {{ $amendment->terms(true) }}</div>
@endif
