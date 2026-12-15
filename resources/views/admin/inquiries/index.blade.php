@extends('admin.layouts.admin')

@section('title', 'Manage Inquiries & Booking Requests')

@push('styles')
<style>
    /* Beeping glow for inquiries that are still Pending (waiting for the Admin's decision) */
    @keyframes inq-status-beep {
        0%, 100% { box-shadow: 0 0 0 0 rgba(212, 160, 23, 0.55), 0 0 5px 1px rgba(212, 160, 23, 0.30); }
        50%      { box-shadow: 0 0 0 6px rgba(212, 160, 23, 0), 0 0 14px 3px rgba(212, 160, 23, 0.55); }
    }
    @keyframes inq-dot-beep {
        0%, 100% { opacity: 1; transform: scale(1); }
        50%      { opacity: 0.35; transform: scale(0.7); }
    }
    .inq-status-pending { animation: inq-status-beep 1.6s ease-in-out infinite; cursor: help; }
    .inq-status-pending:hover { animation-duration: 0.8s; }
    .inq-dot-pending { animation: inq-dot-beep 1.6s ease-in-out infinite; }
    @media (prefers-reduced-motion: reduce) {
        .inq-status-pending, .inq-dot-pending { animation: none; }
    }
</style>
@endpush

@section('content')
@error('inquiry')<p role="alert" class="mb-3 text-red-700">{{ $message }}</p>@enderror
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-maroon-base leading-tight">
            Consultation &amp; Activity Inquiries
        </h1>
        <p class="text-xs sm:text-sm text-ink-muted mt-1">
            Review incoming activity booking inquiries, technology transfer questions, and partnership proposals.
        </p>
    </div>
    @if(auth('admin')->user()->canEdit())
    <a href="{{ route('admin.inquiries.trash') }}" class="inquiry-action trash-link text-sm">
        @include('partials.trash-icon')
        Trash
        <span class="trash-count">{{ \App\Models\Inquiry::onlyTrashed()->count() }}</span>
        @include('partials.action-arrow')
    </a>
    @endif
</div>

<!-- Workflow Filter Tabs -->
<div class="flex items-center gap-2 overflow-x-auto pb-2 mb-4 text-xs font-semibold scrollbar-none">
    <a href="{{ route('admin.inquiries.index', ['status' => 'all', 'search' => request('search')]) }}"
        class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ $status === 'all' ? 'bg-maroon-base text-white font-bold' : 'bg-white border border-border-card text-ink-muted hover:bg-cream-soft' }}">
        All Inquiries
    </a>
    <a href="{{ route('admin.inquiries.index', ['status' => 'pending', 'search' => request('search')]) }}"
        class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ $status === 'pending' ? 'bg-amber-600 text-white font-bold' : 'bg-white border border-border-card text-ink-muted hover:bg-cream-soft' }}">
        Admin decision queue
    </a>
    <a class="px-3 py-1.5 rounded-full whitespace-nowrap border {{ $status === 'legacy' ? 'bg-maroon-base text-white' : 'bg-white' }}" href="{{ route('admin.inquiries.index', ['status' => 'legacy']) }}">Older inquiries to review</a>
    <a href="{{ route('admin.inquiries.index', ['status' => 'approved', 'search' => request('search')]) }}"
        class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ $status === 'approved' ? 'bg-green-700 text-white font-bold' : 'bg-white border border-border-card text-ink-muted hover:bg-cream-soft' }}">
        Approved
    </a>
    <a href="{{ route('admin.inquiries.index', ['status' => 'declined', 'search' => request('search')]) }}"
        class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ $status === 'declined' ? 'bg-red-700 text-white font-bold' : 'bg-white border border-border-card text-ink-muted hover:bg-cream-soft' }}">
        Declined
    </a>
    <a href="{{ route('admin.inquiries.index', ['status' => 'needs_revision', 'search' => request('search')]) }}"
        class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition-colors {{ $status === 'needs_revision' ? 'bg-orange-600 text-white font-bold' : 'bg-white border border-border-card text-ink-muted hover:bg-cream-soft' }}">
        Needs Follow-up
    </a>
</div>

<!-- Search Input -->
<div class="bg-white border border-border-card rounded-2xl p-4 shadow-xs mb-6">
    <form action="{{ route('admin.inquiries.index') }}" method="GET" class="flex items-center gap-3">
        <input type="hidden" name="status" value="{{ $status }}">
        @unless(auth('admin')->user()->isDirector())
        <select aria-label="Filter conversations" name="conversation" class="border rounded p-2 text-sm">
            @foreach (['' => 'All conversations', 'mine' => 'Assigned to me', 'unassigned' => 'Unassigned', 'needs_response' => 'Needs response', 'waiting_for_inquirer' => 'Waiting for inquirer', 'staff_follow_up' => 'Staff follow-up', 'answered' => 'Answered', 'resolved' => 'Resolved'] as $value => $label)
                <option value="{{ $value }}" @selected(request('conversation', '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @endunless
        <div class="relative flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, organization, subject, email, or message..."
                class="w-full pl-9 pr-4 py-2 bg-cream-soft border border-border-card rounded-lg text-xs sm:text-sm text-ink-base focus:bg-white focus:border-maroon-base focus:outline-none transition-colors" />
            <svg class="w-4 h-4 text-ink-muted absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
        </div>
        <button type="submit" class="px-4 py-2 bg-maroon-base hover:bg-maroon-hover text-white text-xs font-bold rounded-lg transition-colors cursor-pointer">
            Search
        </button>
        @if(request('search'))
        <a href="{{ route('admin.inquiries.index', ['status' => $status]) }}" class="text-xs text-maroon-base hover:underline">Clear</a>
        @endif
    </form>
</div>

<!-- Inquiries Table -->
<div class="bg-white border border-border-card rounded-2xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-border-card bg-cream-soft text-ink-muted uppercase font-bold text-[10.5px] tracking-wider">
                    <th class="py-3.5 px-4 sm:px-6">Sender &amp; Org</th>
                    <th class="py-3.5 px-4">Subject &amp; Category</th>
                    <th class="py-3.5 px-4">Admin decision</th>
                    <th class="py-3.5 px-4">Director &amp; Staff Notes</th>
                    <th class="py-3.5 px-4">Received</th>
                    <th class="py-3.5 px-4 sm:px-6 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-card/60">
                @forelse ($inquiriesList as $inq)
                <tr class="h-40 hover:bg-cream-soft/50 transition-colors {{ $inq->status === 'pending' ? 'bg-amber-50/40' : '' }}">
                    <td class="py-4 px-4 sm:px-6">
                        <span class="font-bold text-ink-base block text-sm">{{ $inq->full_name }}</span>
                        <span class="text-[11px] text-ink-muted block">{{ $inq->email }}</span>
                        @unless(auth('admin')->user()->isDirector())
                        <a class="inquiry-action my-1 text-xs" href="{{ route('admin.conversation.show', $inq) }}">Open conversation <span aria-hidden="true">→</span></a>
                        <div><span class="thread-state" data-state="{{ $inq->conversation_state }}">{{ ucfirst(str_replace('_', ' ', $inq->conversation_state)) }}</span></div>
                        <small class="block text-ink-muted">{{ $inq->owner?->full_name ?? 'Unassigned' }}</small>
                        @if($inq->isReserved())<small class="block font-bold text-maroon-base">Reserved by Admin</small>@endif
                        @endunless
                        <span class="text-[10px] text-green-base font-semibold uppercase tracking-wider block mt-0.5">
                            {{ $inq->affiliation }}
                        </span>
                    </td>
                    <td class="py-4 px-4 max-w-xs">
                        <span class="bg-maroon-base/10 text-maroon-base text-[9.5px] font-bold tracking-wider uppercase px-2 py-0.5 rounded-full inline-block mb-1">
                            {{ $inq->inquiry_type }}
                        </span>
                        <span class="font-bold text-ink-base block text-xs leading-snug line-clamp-1">{{ $inq->subject }}</span>
                        <p class="text-[11px] text-ink-muted line-clamp-1 mt-0.5">{{ $inq->message }}</p>
                        @if ($inq->preferred_date && $inq->visit_countdown)
                        <div class="mt-1.5 flex items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-full border {{ $inq->visit_countdown['badge'] }}" title="{{ $inq->visit_countdown['subtext'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $inq->visit_countdown['dot'] }}"></span>
                                <span>Visit: {{ $inq->preferred_date->format('M d, Y') }} ({{ $inq->visit_countdown['label'] }})</span>
                            </span>
                        </div>
                        @endif
                    </td>
                    <td class="py-4 px-4 whitespace-nowrap">
                        @php
                            $turn = $inq->response_turnaround;
                            $moved = $inq->time_since_moved;
                        @endphp
                        <div class="space-y-1">
                            @include('partials.inquiry-decision-badge', ['inquiry' => $inq])
                            @if ($inq->review_status && !in_array($inq->status, ['approved', 'declined']))
                            <div class="block">
                                <span class="text-[9px] uppercase font-bold px-2 py-0.5 rounded-full border inline-block {{ $inq->review_status === 'needs_revision' ? 'bg-orange-100 text-orange-800 border-orange-300' : 'bg-sky-100 text-sky-800 border-sky-300' }}"
                                    title="Director review">
                                    {{ $inq->review_status === 'needs_revision' ? 'Needs follow-up' : 'Reviewed' }}
                                </span>
                            </div>
                            @endif
                            <div class="block">
                                <span class="inline-flex items-center gap-1 text-[9px] font-semibold px-2 py-0.5 rounded border {{ $turn['badge'] }}" title="{{ $turn['label'] }}">
                                    <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    <span>{{ $turn['short'] }}</span>
                                </span>
                            </div>
                            @if ($moved['has_moved'])
                            <span class="block text-[9.5px] text-ink-muted/80 font-medium" title="{{ $moved['label'] }}">
                                {{ $moved['short'] }}
                            </span>
                            @endif
                        </div>
                    </td>
                    <td class="py-4 px-4 min-w-[240px] max-w-[300px]">
                        <!-- Fixed-size note previews: a row never grows, whatever the note length -->
                        <div class="max-h-[110px] overflow-hidden space-y-1">
                        @if ($inq->director_comments)
                            @php
                                // Comments added after a decision are stacked with a date stamp; the table shows the newest one
                                $dParts = preg_split('/\n\n(?=\[[A-Za-z]{3} \d{2}, \d{4} )/', $inq->director_comments);
                                $dLatest = end($dParts);
                                $dRole = $inq->reviewer?->role;
                                $dBy = $inq->reviewer ? $inq->reviewer->full_name . ($dRole && $dRole !== 'director' ? ' (' . ucfirst($dRole) . ')' : '') : null;
                            @endphp
                            <!-- DIRECTOR NOTE (gold) -->
                            <div role="button" tabindex="0" onclick="openInquiryById({{ $inq->id }})" onkeydown="if (event.key === 'Enter') openInquiryById({{ $inq->id }})"
                                title="Director note{{ $dBy ? ' by ' . $dBy : '' }}{{ $inq->reviewed_at ? ' • ' . $inq->reviewed_at->format('M d, Y') : '' }}. Click to read the full note."
                                class="rounded-lg bg-amber-50 border border-amber-200 border-l-4 border-l-gold-base px-2.5 py-1 cursor-pointer hover:bg-amber-100/70 transition-colors">
                                <div class="flex items-center gap-1.5 leading-tight">
                                    <span class="text-[9.5px] font-bold uppercase tracking-wider text-maroon-base shrink-0">Director</span>
                                    @if ($dBy)
                                    <span class="text-[9.5px] text-ink-muted truncate min-w-0">· {{ $dBy }}</span>
                                    @endif
                                    @if ($inq->reviewed_at)
                                    <span class="ml-auto text-[9.5px] text-ink-muted whitespace-nowrap shrink-0">{{ $inq->reviewed_at->format('M d') }}</span>
                                    @endif
                                </div>
                                <p class="text-[10.5px] text-amber-900 leading-snug mt-0.5 whitespace-pre-line break-words line-clamp-2">{{ $dLatest }}</p>
                            </div>
                        @endif
                        @if ($inq->admin_notes)
                            @php
                                $sRole = $inq->notesAuthor?->role;
                                $sBy = $inq->notesAuthor ? $inq->notesAuthor->full_name . ($sRole && $sRole !== 'staff' ? ' (' . ucfirst($sRole) . ')' : '') : null;
                            @endphp
                            <!-- STAFF NOTE (green) -->
                            <div role="button" tabindex="0" onclick="openInquiryById({{ $inq->id }})" onkeydown="if (event.key === 'Enter') openInquiryById({{ $inq->id }})"
                                title="Staff note{{ $sBy ? ' by ' . $sBy : '' }}{{ $inq->notes_at ? ' • ' . $inq->notes_at->format('M d, Y') : '' }}. Click to read the full note."
                                class="rounded-lg bg-green-base/5 border border-green-base/30 border-l-4 border-l-green-base px-2.5 py-1 cursor-pointer hover:bg-green-base/10 transition-colors">
                                <div class="flex items-center gap-1.5 leading-tight">
                                    <span class="text-[9.5px] font-bold uppercase tracking-wider text-green-dark shrink-0">Staff</span>
                                    @if ($sBy)
                                    <span class="text-[9.5px] text-ink-muted truncate min-w-0">· {{ $sBy }}</span>
                                    @endif
                                    @if ($inq->notes_at)
                                    <span class="ml-auto text-[9.5px] text-ink-muted whitespace-nowrap shrink-0">{{ $inq->notes_at->format('M d') }}</span>
                                    @endif
                                </div>
                                <p class="text-[10.5px] text-ink-base leading-snug mt-0.5 whitespace-pre-line break-words line-clamp-2">{{ $inq->admin_notes }}</p>
                            </div>
                        @endif
                        @if (!$inq->director_comments && !$inq->admin_notes)
                            <span class="text-[10px] text-ink-muted/50 italic">No notes yet</span>
                        @endif
                        </div>
                    </td>
                    <td class="py-4 px-4 whitespace-nowrap text-ink-muted text-xs">
                        {{ $inq->created_at ? $inq->created_at->format('M d, Y') : '' }}
                        <span class="block text-[10px] text-ink-muted/70">{{ $inq->created_at ? $inq->created_at->format('h:i A') : '' }}</span>
                    </td>
                    <td class="py-4 px-4 sm:px-6 text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" onclick="openInquiryById({{ $inq->id }})"
                                class="px-3 py-1.5 rounded-lg bg-cream-soft hover:bg-gold-base/20 text-maroon-base font-bold text-xs transition-colors cursor-pointer">
                                View Inquiry
                            </button>

                            @if (Auth::guard('admin')->user()?->canEdit())
                            <form action="{{ route('admin.inquiries.destroy', $inq->id) }}" method="POST" class="inline"
                                  data-reference="{{ $inq->id }}" data-visitor="{{ $inq->full_name }}" data-subject="{{ $inq->subject }}"
                                  onsubmit="return confirmDelete(event)">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition-colors cursor-pointer" title="Move inquiry #{{ $inq->id }} to Trash">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-10 px-6 text-center text-ink-muted">
                        No inquiries found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($inquiriesList->hasPages())
    <div class="p-4 border-t border-border-card bg-cream-soft">
        {{ $inquiriesList->links() }}
    </div>
    @endif
</div>

<!-- Inquiry Detail & Review Workflow Modal -->
<div id="inquiry-detail-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl border border-border-card w-full max-w-2xl max-h-[92vh] overflow-y-auto">
        <div class="p-5 border-b border-border-card bg-cream-soft flex items-center justify-between">
            <div>
                <span id="modal-inq-category" class="bg-maroon-base text-white text-[9.5px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full">
                    Category
                </span>
                <h3 id="modal-inq-subject" class="font-serif text-lg font-bold text-maroon-base mt-1.5 leading-snug">
                    Subject Line
                </h3>
            </div>
            <button type="button" onclick="closeInquiryModal()" class="p-1.5 rounded-lg text-ink-muted hover:bg-black/5 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="p-6 space-y-4">
            <!-- Sender Info Grid (Read-Only) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 p-3.5 bg-cream-soft rounded-xl border border-border-card text-xs">
                <div>
                    <span class="text-[10px] uppercase font-bold text-ink-muted block">Full Name</span>
                    <strong id="modal-inq-name" class="text-ink-base block text-sm"></strong>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-ink-muted block">Organization</span>
                    <span id="modal-inq-org" class="text-ink-base font-semibold block"></span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-ink-muted block">Email Address</span>
                    <span id="modal-inq-email" class="text-ink-base break-all"></span>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-ink-muted block">Contact No.</span>
                    <span id="modal-inq-phone" class="text-ink-base"></span>
                </div>
            </div>

            <!-- Monitoring Bar: Turnaround & Visit Countdown Box -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-cream-soft rounded-xl border border-border-card text-xs">
                <!-- Response Turnaround & Activity -->
                <div>
                    <span class="text-[10px] uppercase font-bold text-ink-muted flex items-center gap-1.5 mb-1">
                        <svg class="w-3.5 h-3.5 text-maroon-base" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Response &amp; Activity Monitoring
                    </span>
                    <div id="modal-turnaround-pill" class="text-xs font-semibold text-ink-base"></div>
                    <div id="modal-moved-text" class="text-[10.5px] text-ink-muted mt-0.5"></div>
                </div>

                <!-- Visit / Booking Schedule Monitoring -->
                <div>
                    <span class="text-[10px] uppercase font-bold text-ink-muted flex items-center gap-1.5 mb-1">
                        <svg class="w-3.5 h-3.5 text-gold-deep" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        Target Visit / Booking Schedule
                    </span>
                    <div id="modal-visit-box">
                        <span id="modal-visit-countdown" class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full border"></span>
                        <div id="modal-visit-date-display" class="text-xs font-semibold text-ink-base mt-0.5"></div>
                    </div>
                    <div id="modal-no-visit-text" class="text-[10.5px] text-ink-muted italic hidden">No specific visit date requested yet</div>
                </div>
            </div>

            <!-- Submitted Proposal & Message (Read-Only) -->
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-ink-base block mb-1.5">Submitted Proposal &amp; Message</span>
                <div class="p-4 bg-cream-soft/70 rounded-xl border border-border-card text-xs sm:text-sm text-ink-base leading-relaxed whitespace-pre-wrap" id="modal-inq-message">
                </div>
            </div>

            <!-- Existing Director Feedback Display -->
            <div id="modal-director-feedback-box" class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 border-l-4 border-l-gold-base text-xs hidden">
                <div class="flex items-center justify-between gap-2 mb-1">
                    <div class="flex items-center gap-1.5 text-amber-900 font-bold uppercase tracking-wider text-[10.5px]">
                        <svg class="w-4 h-4 text-gold-deep" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                        <span>Director Review Feedback:</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="modal-director-feedback-meta" class="text-[10px] text-ink-muted font-medium text-right"></span>
                        @if (Auth::guard('admin')->user()?->isDirector())
                        <form id="director-comment-delete-form" method="POST" action="" onsubmit="return confirmDeleteComment(event, 'Director feedback')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Delete this feedback"
                                class="p-1 rounded-md text-red-600 hover:bg-red-100 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                <p id="modal-director-feedback-text" class="text-ink-base leading-relaxed pl-5 whitespace-pre-wrap break-words max-h-40 overflow-y-auto pr-1"></p>
            </div>

            <!-- POSTED STAFF NOTE (green, visible to every role, hidden until Staff posts a note) -->
            <div id="modal-staff-notes-box" class="p-3.5 rounded-xl bg-green-base/5 border border-green-base/30 border-l-4 border-l-green-base text-xs hidden">
                <div class="flex items-center justify-between gap-2 mb-1">
                    <div class="flex items-center gap-1.5 text-green-dark font-bold uppercase tracking-wider text-[10.5px]">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                        <span>Internal Staff Notes / Coordination:</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="modal-staff-notes-meta" class="text-[10px] text-ink-muted font-medium text-right"></span>
                        @if (Auth::guard('admin')->user()?->isStaff())
                        <form id="staff-note-delete-form" method="POST" action="" onsubmit="return confirmDeleteComment(event, 'Staff note')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Delete this note"
                                class="p-1 rounded-md text-red-600 hover:bg-red-100 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                <p id="modal-staff-notes-text" class="text-ink-base leading-relaxed pl-5 whitespace-pre-wrap break-words max-h-40 overflow-y-auto pr-1"></p>
            </div>

            <!-- Approval / Handler Information Display -->
            <div id="modal-approval-meta-box" class="p-3 rounded-xl bg-green-50 border border-green-200 text-xs hidden">
                <div class="flex items-center gap-1.5 text-green-900 font-bold uppercase tracking-wider text-[10.5px]">
                    <svg class="w-3.5 h-3.5 text-green-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span id="modal-approval-meta-text">Officially Approved</span>
                </div>
            </div>

            <!-- DIRECTOR REVIEW FORM (Director only) -->
            @if (Auth::guard('admin')->user()?->isDirector())
            <div class="p-4 rounded-xl border border-gold-base/50 bg-gold-light/20 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-maroon-base flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-gold-base"></span>
                        Director Review &amp; Comments
                    </span>
                    <span id="director-form-hint" class="text-[10px] text-ink-muted font-semibold">Leave a comment or flag it for follow-up</span>
                </div>

                <form id="inquiry-director-review-form" method="POST" action="" class="space-y-3">
                    @csrf
                    <div>
                        <textarea id="director-comment-input" name="director_comments" rows="2" maxlength="5000" required
                            placeholder="Write your review: concerns, a suggested reschedule, missing details, or next steps..."
                            class="w-full px-3.5 py-2 bg-white border border-border-card rounded-lg text-xs text-ink-base focus:border-maroon-base focus:outline-none"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <button type="submit" id="director-flag-btn" name="review_decision" value="needs_revision"
                            class="px-3.5 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition-all cursor-pointer">
                            Flag for Follow-up
                        </button>
                        <button type="submit" id="director-post-btn" name="review_decision" value="reviewed"
                            class="px-4 py-1.5 rounded-lg bg-maroon-base hover:bg-maroon-hover text-white text-xs font-bold transition-all shadow-2xs cursor-pointer border border-gold-base/30">
                            Post Comment
                        </button>
                    </div>
                    <p id="director-post-hint" class="text-[10.5px] text-ink-muted text-right">Posting a comment marks the inquiry as Reviewed.</p>
                </form>
            </div>
            @endif

            <!-- WORKFLOW STATUS & NOTES FORM -->
            <form id="inquiry-update-form" method="POST" action="" onsubmit="return confirmStatusChange(event)" class="pt-3 border-t border-border-card space-y-3">
                @csrf
                @method('PUT')

                @php
                    // Everyone can SEE the status; only the Admin can CHANGE it
                    $canChangeStatus = (bool) Auth::guard('admin')->user()?->isAdminRole();
                @endphp

                <!-- INQUIRY STATUS (badge for all roles, dropdown for Admin only) -->
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1.5 min-h-[1.5rem]">
                            <label for="modal-status-select" class="block text-xs font-bold uppercase tracking-wider text-ink-base">
                                Admin decision
                            </label>
                            <span id="modal-status-badge"></span>
                            <span id="modal-review-badge" class="hidden"></span>
                        </div>
                        @if ($canChangeStatus)
                        <a id="review-booking-change" hidden class="font-bold underline" href="#">Review the proposed booking change</a>
                        <select id="modal-status-select" name="status"
                            class="w-full h-12 px-3 py-2 bg-cream-soft border border-border-card rounded-lg text-xs sm:text-sm text-ink-base focus:bg-white focus:border-maroon-base focus:outline-none">
                            <option value="" selected disabled hidden>Select a decision...</option>
                            <option value="approved">Approved</option>
                            <option value="declined">Declined</option>
                        </select>
                        <fieldset id="decision-routing" hidden>
                            <input type="hidden" name="expected_owner">
                            <input type="hidden" name="expected_state">
                            <input type="hidden" name="expected_message">
                        </fieldset>
                        <p id="modal-review-note" class="hidden mt-1.5 text-[11px] text-orange-700 leading-snug">
                            The Director flagged this inquiry for follow-up. You can still approve or decline it.
                        </p>
                        @else
                        <p class="text-[11px] text-ink-muted leading-snug">
                            Only the Admin can approve or decline an inquiry.
                        </p>
                        @endif
                    </div>
                </div>
                @if ($canChangeStatus)
                <p class="text-[11px] text-ink-muted mt-1 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-maroon-base shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                    <span>Selecting <strong>Approved</strong> or <strong>Declined</strong> sends an automated official email to the sender.</span>
                </p>
                @endif

                @if (Auth::guard('admin')->user()?->isStaff())
                <!-- INTERNAL STAFF NOTES (Staff only can write) -->
                <div class="p-3.5 rounded-xl bg-green-base/5 border border-green-base/30 border-l-4 border-l-green-base">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="modal-notes" class="flex items-center gap-1.5 text-green-dark font-bold uppercase tracking-wider text-[10.5px]">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                            </svg>
                            <span>Staff Notes &amp; Coordination</span>
                        </label>
                        <span class="text-[10px] text-ink-muted font-medium text-right">Log findings, assignments, or follow-ups</span>
                    </div>
                    <textarea id="modal-notes" name="admin_notes" rows="2" maxlength="5000"
                        placeholder="Log consultation findings, coordinator assignments, or follow-up notes here..."
                        class="w-full px-3.5 py-2 bg-white border border-border-card rounded-lg text-xs text-ink-base focus:border-green-base focus:outline-none"></textarea>
                </div>
                @endif

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="closeInquiryModal()"
                        class="px-4 py-2 rounded-lg border border-border-card text-xs font-semibold text-ink-muted hover:bg-cream-soft cursor-pointer">
                        Close
                    </button>
                    @if ($canChangeStatus || Auth::guard('admin')->user()?->isStaff())
                    <button type="submit"
                        class="px-5 py-2 rounded-lg bg-maroon-base hover:bg-maroon-hover text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                        {{ $canChangeStatus ? 'Update Status' : 'Update Notes' }}
                    </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const INQUIRIES_DATA = @json($inquiriesList->items());
const SELECTED_INQUIRY = @json($selectedInquiry);

let currentInquiryId = null;

// "By Name (Role) • Dec 3, 2026" label for notes and feedback
function buildByline(person, when) {
    let meta = '';
    if (person && person.full_name) {
        meta = 'By ' + person.full_name;
        if (person.role) {
            meta += ' (' + person.role.charAt(0).toUpperCase() + person.role.slice(1) + ')';
        }
    }
    if (when) {
        const d = new Date(when);
        meta += (meta ? ' • ' : '') + (!isNaN(d.getTime())
            ? d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
            : when);
    }
    return meta;
}

// Colored status badge shown next to "Inquiry Status" (Pending gets the beeping glow)
const STATUS_BADGES = {
    change_pending: { label: 'Change awaiting Admin approval', badge: 'bg-amber-100 text-amber-900 border-amber-400', dot: 'bg-amber-500', pulse: true },
    change_approved: { label: 'Booking change approved', badge: 'bg-green-100 text-green-800 border-green-300', dot: 'bg-green-600' },
    change_declined: { label: 'Change declined · original terms retained', badge: 'bg-gray-100 text-gray-700 border-gray-300', dot: 'bg-gray-400' },
    pending: { label: 'Check if a decision is needed', badge: 'bg-amber-100 text-amber-900 border-amber-400', dot: 'bg-amber-500', pulse: false },
    requested: { label: 'Awaiting Admin decision', badge: 'bg-amber-100 text-amber-900 border-amber-400', dot: 'bg-amber-500', pulse: true },
    not_requested: { label: 'No decision requested', badge: 'bg-gray-100 text-gray-700 border-gray-300', dot: 'bg-gray-400', pulse: false },
    approved: { label: 'Approved', badge: 'bg-green-100 text-green-800 border-green-300', dot: 'bg-green-600', pulse: false },
    declined: { label: 'Declined', badge: 'bg-red-100 text-red-800 border-red-300',       dot: 'bg-red-600',   pulse: false },
};

// Director's review verdict, shown next to the status (never changes the inquiry status)
const REVIEW_BADGES = {
    reviewed:       { label: 'Director: Reviewed',       badge: 'bg-sky-100 text-sky-800 border-sky-300',          dot: 'bg-sky-500' },
    needs_revision: { label: 'Director: Needs follow-up', badge: 'bg-orange-100 text-orange-800 border-orange-300', dot: 'bg-orange-500' },
};

function renderReviewBadge(reviewStatus, decided) {
    const el = document.getElementById('modal-review-badge');
    if (!el) return;

    const rv = REVIEW_BADGES[reviewStatus];
    el.textContent = '';
    if (!rv) {
        el.className = 'hidden';
        return;
    }

    // After the Admin decides, the Director's mark becomes history: shown in gray
    const badgeClass = decided ? 'bg-gray-100 text-gray-600 border-gray-300' : rv.badge;
    const dotClass = decided ? 'bg-gray-400' : rv.dot;
    const label = (decided && reviewStatus === 'needs_revision') ? 'Director: Flagged earlier' : rv.label;

    el.className = 'inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full border ' + badgeClass;
    const dot = document.createElement('span');
    dot.className = 'w-1.5 h-1.5 rounded-full ' + dotClass;
    const text = document.createElement('span');
    text.textContent = label;
    el.appendChild(dot);
    el.appendChild(text);
}

function renderStatusBadge(rawStatus) {
    const el = document.getElementById('modal-status-badge');
    if (!el) return;

    let key = rawStatus || 'pending';

    const fallbackLabel = key.replace(/_/g, ' ').replace(/^\w/, c => c.toUpperCase());
    const st = STATUS_BADGES[key] || {
        label: fallbackLabel, badge: 'bg-gray-100 text-gray-700 border-gray-300', dot: 'bg-gray-400', pulse: false
    };

    el.className = 'inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full border '
        + st.badge + (st.pulse ? ' inq-status-pending' : '');
    el.title = st.pulse ? 'Waiting for the Admin to approve or decline' : '';
    el.textContent = '';

    const dot = document.createElement('span');
    dot.className = 'w-1.5 h-1.5 rounded-full ' + st.dot + (st.pulse ? ' inq-dot-pending' : '');
    const text = document.createElement('span');
    text.textContent = st.label;
    el.appendChild(dot);
    el.appendChild(text);
}

function openInquiryById(id) {
    let inq = INQUIRIES_DATA.find(item => item.id === Number(id));
    if (!inq && SELECTED_INQUIRY && SELECTED_INQUIRY.id === Number(id)) {
        inq = SELECTED_INQUIRY;
    }
    if (inq) {
        openInquiryModal(inq);
    }
}

function openInquiryModal(inq) {
    currentInquiryId = inq.id;
    window.currentInquiry = inq;
    document.getElementById('modal-inq-category').textContent = inq.inquiry_type ? inq.inquiry_type.replace('_', ' ').toUpperCase() : 'GENERAL';
    document.getElementById('modal-inq-subject').textContent = inq.subject || '';
    document.getElementById('modal-inq-name').textContent = inq.full_name || '';
    document.getElementById('modal-inq-org').textContent = inq.affiliation || 'N/A';
    document.getElementById('modal-inq-email').textContent = inq.email || '';
    document.getElementById('modal-inq-phone').textContent = inq.contact_number || 'N/A';
    document.getElementById('modal-inq-message').textContent = inq.message || '';

    const currentStatus = inq.status || 'pending';
    const change = currentStatus === 'approved' ? inq.latest_change : null;
    renderStatusBadge(change ? 'change_' + change.status : currentStatus);
    const reviewChange = document.getElementById('review-booking-change');
    if (reviewChange) {
        reviewChange.hidden = change?.status !== 'pending';
        reviewChange.href = "{{ url('/admin/inquiries') }}/" + inq.id + "/conversation";
    }
    const isDecided = ['approved', 'declined'].includes(currentStatus);
    renderReviewBadge(inq.review_status, isDecided);
    // Admin only: remind them when the Director flagged a still-pending inquiry
    const reviewNote = document.getElementById('modal-review-note');
    if (reviewNote) {
        reviewNote.classList.toggle('hidden', !(inq.review_status === 'needs_revision' && ['not_requested', 'pending', 'requested'].includes(currentStatus)));
    }
    // Only the Admin has the dropdown; it starts empty until a decision (Approved / Declined) is made
    const statusSelect = document.getElementById('modal-status-select');
    if (statusSelect) {
        statusSelect.disabled = change?.status === 'pending';
        if (['approved', 'declined'].includes(currentStatus)) {
            statusSelect.value = currentStatus;
        } else {
            statusSelect.selectedIndex = 0; // show the "Select a decision..." placeholder
        }
        const routing = document.getElementById('decision-routing');
        routing.querySelector('[name=expected_owner]').value = inq.owner_id || 0;
        routing.querySelector('[name=expected_state]').value = inq.conversation_state;
        routing.querySelector('[name=expected_message]').value = inq.latest_message_id || 0;
    }
    // Staff see an editable notes box; Director and Admin see the notes read-only (if any)
    const notesByline = inq.admin_notes ? buildByline(inq.notes_author, inq.notes_at) : '';
    const notesInput = document.getElementById('modal-notes');
    if (notesInput) {
        notesInput.value = inq.admin_notes || '';
    }
    const staffNotesBox = document.getElementById('modal-staff-notes-box');
    const staffNotesText = document.getElementById('modal-staff-notes-text');
    const staffNotesMeta = document.getElementById('modal-staff-notes-meta');
    if (staffNotesBox && staffNotesText) {
        if (inq.admin_notes) {
            staffNotesText.textContent = inq.admin_notes;
            if (staffNotesMeta) staffNotesMeta.textContent = notesByline;
            staffNotesBox.classList.remove('hidden');
        } else {
            staffNotesText.textContent = '';
            if (staffNotesMeta) staffNotesMeta.textContent = '';
            staffNotesBox.classList.add('hidden');
        }
    }

    // Response Turnaround & Moved monitoring
    const turn = inq.response_turnaround;
    const moved = inq.time_since_moved;
    const turnaroundPill = document.getElementById('modal-turnaround-pill');
    const movedText = document.getElementById('modal-moved-text');
    if (turn && turnaroundPill) {
        turnaroundPill.innerHTML = `
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-bold ${turn.badge}">
                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>${turn.label}</span>
            </span>
        `;
    }
    if (moved && movedText) {
        movedText.textContent = moved.has_moved ? moved.label : 'Pending response action';
    }

    // Visit / Booking Schedule Monitoring
    const visitCountdown = inq.visit_countdown;
    const modalVisitDate = inq.preferred_date ? String(inq.preferred_date).substring(0, 10) : '';

    const visitBox = document.getElementById('modal-visit-box');
    const noVisitText = document.getElementById('modal-no-visit-text');
    const visitCountdownEl = document.getElementById('modal-visit-countdown');
    const visitDateDisplay = document.getElementById('modal-visit-date-display');

    if (visitCountdown && modalVisitDate) {
        if (visitBox) visitBox.classList.remove('hidden');
        if (noVisitText) noVisitText.classList.add('hidden');
        if (visitCountdownEl) {
            visitCountdownEl.className = `inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-0.5 rounded-full border ${visitCountdown.badge}`;
            visitCountdownEl.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${visitCountdown.dot}"></span><span>${visitCountdown.label}</span>`;
        }
        if (visitDateDisplay) {
            const parsedDate = new Date(modalVisitDate + 'T00:00:00');
            visitDateDisplay.textContent = (!isNaN(parsedDate.getTime()) ? parsedDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : modalVisitDate) + ' — ' + visitCountdown.subtext;
        }
    } else {
        if (visitBox) visitBox.classList.add('hidden');
        if (noVisitText) noVisitText.classList.remove('hidden');
    }

    // Director feedback display with reviewer role info
    const feedbackBox = document.getElementById('modal-director-feedback-box');
    const feedbackText = document.getElementById('modal-director-feedback-text');
    const feedbackMeta = document.getElementById('modal-director-feedback-meta');
    if (inq.director_comments && inq.director_comments.trim() !== '') {
        feedbackText.textContent = inq.director_comments;
        if (feedbackMeta) {
            feedbackMeta.textContent = buildByline(inq.reviewer, inq.reviewed_at);
        }
        feedbackBox.classList.remove('hidden');
    } else {
        feedbackBox.classList.add('hidden');
    }

    // Approval / Handler display with approver role info
    const approvalBox = document.getElementById('modal-approval-meta-box');
    const approvalText = document.getElementById('modal-approval-meta-text');
    if (inq.status === 'approved' && inq.approver) {
        let appMeta = 'Approved by ' + inq.approver.full_name;
        if (inq.approved_at) {
            const aDate = new Date(inq.approved_at);
            appMeta += ' on ' + (!isNaN(aDate.getTime()) ? aDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : inq.approved_at);
        }
        approvalText.textContent = appMeta;
        approvalBox.classList.remove('hidden');
    } else {
        approvalBox.classList.add('hidden');
    }

    // Director form: flagging only makes sense before the Admin decides; comments are always allowed
    const decidedNow = ['approved', 'declined'].includes(inq.status);
    const flaggedNow = inq.review_status === 'needs_revision' && !decidedNow;
    const directorInput = document.getElementById('director-comment-input');
    if (directorInput) {
        if (!directorInput.dataset.defaultPlaceholder) {
            directorInput.dataset.defaultPlaceholder = directorInput.placeholder;
        }
        // Before a decision the existing comment is edited in place; after it, new comments are added under it
        directorInput.value = decidedNow ? '' : (inq.director_comments || '');
        directorInput.placeholder = decidedNow
            ? 'Add a comment for the record. It is added under the existing comments with today\'s date...'
            : directorInput.dataset.defaultPlaceholder;
    }
    const flagBtn = document.getElementById('director-flag-btn');
    if (flagBtn) flagBtn.classList.toggle('hidden', decidedNow);
    const postBtn = document.getElementById('director-post-btn');
    if (postBtn) {
        if (decidedNow) {
            postBtn.textContent = 'Add Comment';
        } else if (flaggedNow) {
            postBtn.textContent = 'Post Comment & Clear Flag';
        } else {
            postBtn.textContent = inq.director_comments ? 'Update Comment' : 'Post Comment';
        }
    }
    const postHint = document.getElementById('director-post-hint');
    if (postHint) {
        if (decidedNow) {
            postHint.textContent = 'The Admin already decided on this inquiry. Your comment is added to the record without changing anything.';
        } else if (flaggedNow) {
            postHint.textContent = 'Posting a comment clears the follow-up flag and marks the inquiry as Reviewed.';
        } else {
            postHint.textContent = 'Posting a comment marks the inquiry as Reviewed.';
        }
    }
    const formHint = document.getElementById('director-form-hint');
    if (formHint) {
        formHint.textContent = decidedNow ? 'Leave a comment for the record' : 'Leave a comment or flag it for follow-up';
    }

    // Set action URLs
    const updateUrl = "{{ url('admin/inquiries') }}/" + inq.id;
    document.getElementById('inquiry-update-form').action = updateUrl;

    const reviewForm = document.getElementById('inquiry-director-review-form');
    if (reviewForm) {
        reviewForm.action = "{{ url('admin/inquiries') }}/" + inq.id + "/review";
    }

    // Delete-comment forms (Director deletes Director feedback, Staff deletes Staff notes)
    const directorDeleteForm = document.getElementById('director-comment-delete-form');
    if (directorDeleteForm) {
        directorDeleteForm.action = "{{ url('admin/inquiries') }}/" + inq.id + "/director-comment";
    }
    const staffDeleteForm = document.getElementById('staff-note-delete-form');
    if (staffDeleteForm) {
        staffDeleteForm.action = "{{ url('admin/inquiries') }}/" + inq.id + "/staff-note";
    }

    document.getElementById('inquiry-detail-modal').classList.remove('hidden');
}

function closeInquiryModal() {
    document.getElementById('inquiry-detail-modal').classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', function () {
    if (SELECTED_INQUIRY) {
        openInquiryModal(SELECTED_INQUIRY);
    } else {
        const urlParams = new URLSearchParams(window.location.search);
        const highlightInq = urlParams.get('highlight_inquiry');
        if (highlightInq) {
            openInquiryById(Number(highlightInq));
        }
    }
});

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value == null ? '' : String(value);
    return div.innerHTML;
}

// Admin: confirm before an official approval / decline email is sent to the client
function confirmStatusChange(e) {
    const select = document.getElementById('modal-status-select');
    const inq = window.currentInquiry || {};

    // Nothing to confirm: not the Admin, no decision picked, or the decision is unchanged
    if (!select || !select.value || select.value === inq.status) {
        return true;
    }

    e.preventDefault();
    const form = e.target;
    const approving = select.value === 'approved';
    const flagged = inq.review_status === 'needs_revision' && ['not_requested', 'pending', 'requested'].includes(inq.status);
    const alreadyDecided = ['approved', 'declined'].includes(inq.status);

    let html = '<p style="margin:0 0 .6rem">An official email will be sent to <strong>' + escapeHtml(inq.email || 'the client') + '</strong>.</p>';
    if (Number(inq.admin_reserved)) html += '<p>This decision releases the reservation.</p>';
    html += '<p>Staff will handle follow-up and visitor replies.</p>';
    if (alreadyDecided) {
        html += '<p style="margin:0 0 .6rem;color:#B45309"><strong>This inquiry was already ' + escapeHtml(inq.status) + '.</strong> The client will get a second email that changes the decision.</p>';
    }
    if (flagged) {
        html += '<div style="text-align:left;font-size:.85rem;background:#FFF7ED;border:1px solid #FDBA74;border-radius:.5rem;padding:.6rem .75rem">'
            + '<strong>The Director flagged this for follow-up:</strong><br>'
            + '<em style="white-space:pre-line">' + escapeHtml(inq.director_comments || '') + '</em></div>';
    }

    Swal.fire({
        title: approving ? 'Approve this inquiry?' : 'Decline this inquiry?',
        html: html,
        icon: (flagged || alreadyDecided) ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonColor: approving ? '#15803D' : '#B91C1C',
        cancelButtonColor: '#6B7280',
        confirmButtonText: approving ? 'Yes, approve and send email' : 'Yes, decline and send email'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}

// Confirm before deleting a posted comment (Director feedback or Staff note)
function confirmDeleteComment(e, label) {
    e.preventDefault();
    const form = e.target;
    Swal.fire({
        title: 'Delete this ' + label + '?',
        text: 'It will be permanently removed and no longer visible to any role.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#7B1113',
        cancelButtonColor: '#6B7280',
        confirmButtonText: 'Yes, delete it'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}

function confirmDelete(e) {
    e.preventDefault();
    const form = e.target;
    const {reference, visitor, subject} = form.dataset;
    const context = document.createElement('div');
    context.className = 'trash-confirm-context';
    const name = document.createElement('strong');
    name.textContent = visitor;
    const topic = document.createElement('p');
    topic.textContent = subject;
    const note = document.createElement('p');
    note.textContent = 'An Admin can restore this inquiry and its history. Moving it to Trash does not cancel a booking or email the visitor.';
    context.append(name, topic, note);
    Swal.fire({
        titleText: `Move inquiry #${reference} to Trash?`,
        html: context,
        focusCancel: true,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#7B1113',
        cancelButtonColor: '#6B7280',
        confirmButtonText: 'Move to Trash'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}
</script>
@endsection
