<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\InquiryMailer;
use App\Models\Inquiry;
use App\Models\Admin;
use App\Notifications\FeedbackNotification;
use App\Support\InquiryReplyStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConversationController extends Controller
{
    public function show(Request $request, Inquiry $inquiry)
    {
        $user = $this->handler();
        $messages = DB::table('inquiry_messages as m')->leftJoin('admins as a', 'm.author_id', '=', 'a.id')
            ->where('m.inquiry_id', $inquiry->id)
            ->when($request->expectsJson(), fn ($query) => $query->where('m.id', '>', $request->integer('after')))
            ->orderBy('m.id')->get(['m.*', 'a.full_name as author']);
        $unread = $user->unreadNotifications()->where('data->type_label', 'Inquirer reply')
            ->where('data->item_id', $inquiry->id)->get()->pluck('id', 'data.message_id');
        $latestId = $messages->last()?->id;
        $canSuggestDecision = $inquiry->owner_id == $user->id
            && in_array($inquiry->status, ['not_requested', 'pending'], true)
            && in_array($inquiry->conversation_state, ['needs_response', 'staff_follow_up'], true);
        $canSuggest = $latestId && $inquiry->status === 'approved' && ($user->isAdminRole() || $inquiry->owner_id == $user->id)
            && $inquiry->latestChange?->status !== 'pending';
        foreach ($messages as $message) {
            $message->unread = $unread->has($message->id);
            $message->readNotification = $unread->get($message->id);
            $message->quoted = null;
            $visitor = $message->direction === 'in';
            if ($visitor) {
                [$message->body, $message->quoted] = InquiryReplyStatus::splitQuotedEmail($message->body);
                $message->suggestedChange = $canSuggest && $message->id === $latestId ? InquiryReplyStatus::suggestedChange($message->body) : null;
                if ($message->suggestedChange === 'time') {
                    $message->scheduleTimes = InquiryReplyStatus::scheduleTimes($message->body);
                }
            }
            $message->suggestDecision = $canSuggestDecision && $message->id === $latestId
                && ($visitor || $message->delivery === 'sent')
                && InquiryReplyStatus::suggestsDecision($message->body, $visitor);
        }
        $suggestResolve = false;
        $latest = $messages->last();
        if ($canSuggest && $user->isStaff() && $inquiry->owner_id == $user->id
            && $inquiry->conversation_state === 'needs_response' && $latest->direction === 'in'
            && !$latest->suggestedChange && InquiryReplyStatus::confirmsAttendance($latest->body)) {
            $previous = DB::table('inquiry_messages')->where('inquiry_id', $inquiry->id)
                ->where('id', '<', $latestId)->latest('id')->first();
            $suggestResolve = $previous?->direction === 'out' && $previous->delivery === 'sent'
                && preg_match('/\bconfirm\b[^?]{0,160}\b(?:attend\w*|join|be there)\b/iu', $previous->body);
        }
        $takeoverAt = $user->isStaff() && $inquiry->owner_id != $user->id ? $inquiry->staffTakeoverAt() : null;
        $coverage = $takeoverAt?->isFuture() ? $takeoverAt->timestamp : ($takeoverAt ? 'ready' : null);
        if ($request->expectsJson()) {
            return response()->json([
                'coverage' => $coverage,
                'reserved' => $inquiry->isReserved(),
                'reservedAt' => $inquiry->admin_reserved_at?->timestamp,
                'suggestResolve' => $suggestResolve,
                'latest' => $messages->last()?->id,
                'html' => $messages->isEmpty() ? '' : view('partials.conversation-messages', compact('messages', 'inquiry'))->render(),
                'state' => $inquiry->conversation_state,
                'ownerId' => $inquiry->owner_id,
                'decision' => $inquiry->status,
                'unreadMessageIds' => $unread->keys()->values(),
                'unreadReplies' => auth('admin')->user()->unreadNotifications()->where('data->type_label', 'Inquirer reply')->count(),
            ])->header('Cache-Control', 'no-store');
        }
        $user->unreadNotifications()->where('data->type_label', 'Admin decision')
            ->where('data->item_id', $inquiry->id)->update(['read_at' => now()]);
        $handlers = Admin::whereIn('role', ['admin', 'staff'])
            ->where('id', '!=', $inquiry->owner_id ?? 0)->orderBy('full_name')->get(['id', 'full_name', 'role']);
        $byKind = \App\Models\BookingChange::where('inquiry_id', $inquiry->id)->orderByDesc('id')->get()->unique('kind')->keyBy('kind');
        $change = $byKind->first();
        $inquiry->setRelation('latestChange', $change);
        $reviewNoticeIds = [];
        if ($user->isAdminRole() && $inquiry->status === 'requested') {
            $user->unreadNotifications()->where('data->item_id', $inquiry->id)
                ->where('data->type_label', 'Decision requested')->whereNull('data->booking_change_id')
                ->update(['read_at' => now()]);
        }
        if ($user->isAdminRole() && $change?->status === 'pending') {
            $reviewNoticeIds = $user->unreadNotifications()->where('data->item_id', $inquiry->id)
                ->where('data->type_label', 'Decision requested')
                ->where(function ($query) use ($change, $inquiry) {
                    $query->where('data->booking_change_id', $change->id)
                        ->orWhere(function ($legacy) use ($change, $inquiry) {
                            // Earlier change and correction notices predate booking_change_id.
                            $legacy->whereNull('data->booking_change_id')->where('created_at', '>=', $change->created_at)
                                ->whereIn('data->title', [
                                    "Change awaiting Admin approval for inquiry #{$inquiry->id}",
                                    "Corrected booking time for inquiry #{$inquiry->id}",
                                ]);
                        });
                })->pluck('id')->all();
        }
        $ownership = $inquiry->ownershipEvents()->get();
        return view('admin.inquiries.conversation', compact('inquiry', 'messages', 'handlers', 'change', 'byKind', 'reviewNoticeIds', 'suggestResolve', 'ownership', 'takeoverAt', 'coverage'));
    }

    public function coordinate(Request $request, Inquiry $inquiry)
    {
        $user = $this->handler();
        $data = $request->validate([
            'operation' => 'required|in:request,clear_legacy,transfer',
            'recipient' => 'required_if:operation,transfer|nullable|integer',
            'previous_owner' => 'required_if:operation,transfer|nullable|integer',
            'reviewed_message' => 'nullable|integer|min:0',
        ]);
        return DB::transaction(function () use ($inquiry, $user, $data) {
            $record = Inquiry::lockForUpdate()->findOrFail($inquiry->id);
            $operation = $data['operation'];
            if ($operation === 'clear_legacy') {
                abort_unless($user->isAdminRole(), 403);
                if ($record->status !== 'pending') {
                    return back()->with('error_message', 'This inquiry has already been reviewed.');
                }
                $record->status = 'not_requested';
                $record->save();
                return back()->with('success_message', 'Reviewed. No Admin decision is needed.');
            }
            if ($operation === 'transfer') {
                if ((int) $record->owner_id !== (int) $data['previous_owner']) {
                    return back()->with('error_message', 'The owner changed. Refresh before transferring.');
                }
                $takingSelf = $user->isStaff() && $data['recipient'] == $user->id && $record->owner_id != $user->id;
                $takeover = $takingSelf && ($record->owner?->isStaff() || $record->owner?->isAdminRole());
                abort_unless($takeover || $user->isAdminRole() || $record->owner_id == $user->id, 403);
                if ($record->isReserved() && $record->owner_id != $user->id) {
                    return back()->with('error_message', 'Reserved by Admin. Only the owner can transfer this conversation.');
                }
                if ($takeover) {
                    $available = $record->staffTakeoverAt();
                    if (!$available || $available->isFuture() || !isset($data['reviewed_message'])) {
                        return back()->with('error_message', 'Staff takeover is unavailable. Refresh and check the latest conversation.');
                    }
                }
                if ($takeover && isset($data['reviewed_message']) &&
                    (int) DB::table('inquiry_messages')->where('inquiry_id', $record->id)->max('id') !== (int) $data['reviewed_message']) {
                    return back()->with('error_message', 'A new message arrived. Review the latest exchange before taking over.');
                }
                $recipient = Admin::whereIn('role', ['admin', 'staff'])->find($data['recipient']);
                if (!$recipient || $recipient->id == $record->owner_id) {
                    throw ValidationException::withMessages(['recipient' => 'Choose a different Staff or Admin account.']);
                }
                $previous = $record->owner;
                $record->assignHandler($recipient, $user, $takeover ? 'Takeover' : ($previous ? 'Transfer' : 'Assignment'));
                $recipients = collect([$takeover ? $previous : $recipient]);
                $message = 'Conversation transferred to ' . $recipient->full_name . '.';
                $title = $takeover ? 'Staff took over' : 'Conversation assigned';
            } else {
                if ($user->isStaff() && $record->owner_id && $record->owner_id != $user->id) {
                    return back()->with('error_message', 'Only the conversation owner can request a decision.');
                }
                if (!in_array($record->status, ['pending', 'not_requested'], true)) {
                    return back()->with('error_message', 'This inquiry already has a decision or request.');
                }
                if (isset($data['reviewed_message']) && ($record->owner_id != $user->id
                    || !in_array($record->conversation_state, ['needs_response', 'staff_follow_up'], true)
                    || (int) DB::table('inquiry_messages')->where('inquiry_id', $record->id)->max('id') !== (int) $data['reviewed_message'])) {
                    return back()->with('error_message', 'The conversation changed. Review the latest message before requesting a decision.');
                }
                $recipients = Admin::where('role', 'admin')->get();
                $record->status = 'requested';
                $message = 'Admin decision requested.';
                $title = 'Decision requested';
            }
            $record->save();
            foreach ($recipients as $recipient) {
                $recipient->notify(new FeedbackNotification([
                    'title' => "$title on inquiry #{$record->id}", 'message' => $message,
                    'reviewer_name' => $user->full_name, 'reviewer_role' => $user->role,
                    'item_type' => 'inquiry', 'item_id' => $record->id, 'item_title' => $record->subject,
                    'type_label' => $title, 'action_url' => route('admin.conversation.show', $record, false),
                ]));
            }
            if ($operation === 'request' && $user->isStaff()) {
                return redirect()->route('admin.inquiries.index')
                    ->with('success_message', "Admin decision requested for inquiry #{$record->id}.");
            }
            return back()->with('success_message', $message);
        });
    }

    private function handler()
    {
        $user = auth('admin')->user();
        abort_unless($user->isStaff() || $user->isAdminRole(), 403);
        return $user;
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $user = $this->handler();
        $data = $request->validate([
            'action' => 'required|in:claim,claim_reserved,reserve,release,resolve,reply,ask,reply_and_resolve',
            'body' => 'required_if:action,reply,ask,reply_and_resolve|nullable|string|max:5000',
            'request_key' => 'required|uuid',
            'last_message' => 'required|integer|min:0',
            'previous_owner' => 'nullable|integer',
        ]);
        $action = $data['action'];
        if (in_array($action, ['claim_reserved', 'reserve', 'release'], true)) {
            abort_unless($user->isAdminRole(), 403);
        }
        if (in_array($action, ['resolve', 'claim', 'claim_reserved', 'reserve', 'release'], true) && $request->filled('body')) {
            throw ValidationException::withMessages(['body' => 'There is an unsent draft. Send it or clear it before continuing.']);
        }
        $delivery = DB::transaction(function () use ($inquiry, $user, $data, $action) {
            $record = Inquiry::lockForUpdate()->findOrFail($inquiry->id);
            $history = DB::table('inquiry_messages')->where('inquiry_id', $record->id);
            if ((clone $history)->where('request_key', $data['request_key'])->exists()) {
                return null;
            }
            if ((int) $history->max('id') !== (int) $data['last_message']) {
                throw ValidationException::withMessages(['body' => 'The conversation has changed. Read the latest message before continuing.']);
            }
            $claim = in_array($action, ['claim', 'claim_reserved'], true);
            if ($record->owner_id && $record->owner_id != $user->id && (!$user->isAdminRole() || !$claim || $record->isReserved())) {
                throw ValidationException::withMessages(['action' => 'Another person is handling this conversation. Refresh to check the owner before replying.']);
            }
            if ($claim && (int) ($data['previous_owner'] ?? 0) !== (int) $record->owner_id) {
                throw ValidationException::withMessages(['action' => 'The owner changed. Refresh before taking ownership.']);
            }
            if (in_array($action, ['reserve', 'release'], true)) {
                if ($record->owner_id != $user->id || $record->isReserved() !== ($action === 'release')) {
                    throw ValidationException::withMessages(['action' => 'Ownership or reservation changed. Reload the conversation.']);
                }
                $record->setReservation($action === 'reserve');
                $record->save();
                return null;
            }
            $record->assignHandler($user, $user, $record->owner_id ? 'Takeover' : 'Claim');
            if ($action === 'claim_reserved') {
                $record->setReservation(true);
            }
            if ($action === 'resolve') {
                $record->conversation_state = 'resolved';
            }
            $record->save();
            if ($claim || $action === 'resolve') {
                return null;
            }
            $record->conversation_state = 'needs_response';
            $record->save();
            $id = DB::table('inquiry_messages')->insertGetId([
                'inquiry_id' => $record->id, 'author_id' => $user->id, 'body' => $data['body'],
                'direction' => 'out', 'delivery' => 'sending',
                'request_key' => $data['request_key'], 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $id;
        });
        if (!$delivery) {
            if ($action === 'resolve' && $inquiry->fresh()->conversation_state === 'resolved') {
                return redirect()->route('admin.inquiries.index')
                    ->with('success_message', "Inquiry #{$inquiry->id} conversation marked resolved.");
            }
            return back();
        }
        $id = $delivery;
        try {
            $nextState = match ($action) {
                'reply_and_resolve' => 'resolved',
                'ask' => 'waiting_for_inquirer',
                default => InquiryReplyStatus::infer($data['body']),
            };
            $needsInformation = $nextState === 'waiting_for_inquirer';
            $purpose = $needsInformation ? 'Request for information' : 'Response to your inquiry';
            $intro = $needsInformation
                ? "To help us respond to your inquiry about “{$inquiry->subject}”, could you share the following information?"
                : "Thank you for contacting our office about “{$inquiry->subject}”.";
            $replyGuide = $needsInformation
                ? "Please reply directly to this email with your answer so we can continue working on inquiry #{$inquiry->id}."
                : "If you have further questions about inquiry #{$inquiry->id}, you can reply directly to this email.";
            $body = $data['body'];
            if ($nextState === 'resolved') {
                $replyGuide = "We’ve marked inquiry #{$inquiry->id} as resolved. If you have another question about this consultation, reply to this email and we’ll continue here. For a different matter, please submit a new inquiry through the TTBDO website.";
            }
            $author = $user->full_name;
            $emailId = InquiryMailer::sendConversation($inquiry, $purpose, $intro, $body, $replyGuide, $author);
        } catch (\Throwable $exception) {
            report($exception);
            DB::table('inquiry_messages')->where('id', $id)->update(['delivery' => 'unconfirmed']);
            return back()->with('error_message', 'Email delivery could not be confirmed. Check the sender account before sending another reply.');
        }
        DB::transaction(function () use ($inquiry, $id, $nextState, $emailId) {
            $record = Inquiry::lockForUpdate()->findOrFail($inquiry->id);
            DB::table('inquiry_messages')->where('id', $id)->update(['delivery' => 'sent', 'email_message_id' => $emailId]);
            if (DB::table('inquiry_messages')->where('inquiry_id', $record->id)->max('id') == $id && $record->conversation_state !== 'resolved') {
                $record->conversation_state = $nextState;
            }
            $record->attention_since = now();
            $record->responded_at ??= now();
            $record->save();
        });
        return back()->with('success_message', 'Reply sent.');
    }
}
