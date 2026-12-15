<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\BookingChange;
use Illuminate\Validation\Rule;
use App\Models\Inquiry;
use App\Notifications\FeedbackNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleChangeController extends Controller
{
    public function update(Request $request, Inquiry $inquiry)
    {
        $user = auth('admin')->user();
        abort_unless($user->canEdit(), 403);
        $kind = $request->input('kind', 'time');
        $newRequest = $request->input('operation') === 'request';
        $dateRequired = Rule::requiredIf($newRequest && $kind === 'time');
        $termsRequired = Rule::requiredIf($newRequest && $kind !== 'time');
        if ($newRequest && $kind === 'time' && $request->hasAny(['original_date', 'proposed_date', 'original_time', 'proposed_time'])) {
            $parts = $request->validate([
                'original_date' => 'required|date_format:Y-m-d', 'original_time' => 'required|date_format:H:i',
                'proposed_date' => 'required|date_format:Y-m-d', 'proposed_time' => 'required|date_format:H:i',
            ]);
            $request->merge([
                'original_slot' => $parts['original_date'] . 'T' . $parts['original_time'],
                'proposed_slot' => $parts['proposed_date'] . 'T' . $parts['proposed_time'],
            ]);
        }
        $data = $request->validate([
            'operation' => 'required|in:request,approve,decline',
            'last_change' => 'required|integer|min:0',
            'kind' => ['sometimes', Rule::in(array_keys(BookingChange::KINDS))],
            'original_slot' => [$dateRequired, 'nullable', 'date_format:Y-m-d\TH:i'],
            'proposed_slot' => [$dateRequired, 'nullable', 'date_format:Y-m-d\TH:i', 'different:original_slot'],
            'original_terms' => [$termsRequired, 'nullable', 'string', 'max:500'],
            'proposed_terms' => [$termsRequired, 'nullable', 'string', 'max:500', 'different:original_terms'],
        ]);
        $result = DB::transaction(function () use ($inquiry, $user, $data, $kind) {
            $record = Inquiry::lockForUpdate()->findOrFail($inquiry->id);
            $requesting = $data['operation'] === 'request';
            abort_unless($user->isAdminRole() || ($requesting && $record->owner_id == $user->id), 403);
            $changes = BookingChange::query()->where('inquiry_id', $record->id);
            $last = (clone $changes)->latest('id')->first();
            if ($record->status !== 'approved' || (int) ($last->id ?? 0) !== (int) $data['last_change']
                || ($requesting === ($last?->status === 'pending'))) {
                return back()->with('error_message', 'The booking has changed. Review the current schedule before continuing.');
            }
            if ($requesting) {
                $previous = (clone $changes)->where('kind', $kind)->latest('id')->first();
                $time = $kind === 'time';
                $original = $time ? str_replace('T', ' ', $data['original_slot']) : $data['original_terms'];
                $proposed = $time ? str_replace('T', ' ', $data['proposed_slot']) : $data['proposed_terms'];
                if ($previous) {
                    $current = $previous->status === 'approved' ? 'proposed' : 'original';
                    $confirmed = $time ? substr($previous->{$current . '_slot'}, 0, 16) : $previous->{$current . '_terms'};
                    if ($confirmed !== $original) {
                        return back()->with('error_message', 'The confirmed terms have changed. Refresh before continuing.');
                    }
                }
                if ($time && $proposed <= now('Asia/Manila')->format('Y-m-d H:i')) {
                    return back()->with('error_message', 'Choose a future appointment.');
                }
                $change = new BookingChange();
                $change->forceFill(['inquiry_id' => $record->id, 'kind' => $kind, 'status' => 'pending',
                    $time ? 'original_slot' : 'original_terms' => $original,
                    $time ? 'proposed_slot' : 'proposed_terms' => $proposed, 'requested_by' => $user->id])->save();
                $title = 'Change awaiting Admin approval';
                $recipients = Admin::where('role', 'admin')->get();
            } else {
                $status = $data['operation'] === 'approve' ? 'approved' : 'declined';
                $changes->where('id', $last->id)->update(['status' => $status, 'decided_by' => $user->id, 'updated_at' => now()]);
                $change = $last;
                $title = "Booking change $status";
                $record->handOffAfterDecision($user);
                $recipients = collect([$record->owner])->filter();
            }
            if (!$record->owner_id) {
                $record->assignHandler($user, $user, 'Booking assignment');
            }
            $record->conversation_state = 'staff_follow_up';
            $record->attention_since = now();
            $record->save();
            foreach ($recipients as $recipient) {
                $recipient->notify(new FeedbackNotification([
                    'title' => "$title for inquiry #{$record->id}", 'message' => $requesting ? 'Still confirmed: ' . $change->terms(false) . '. Requested: ' . $change->terms(true) . '.' : 'Confirmed: ' . $change->terms($status === 'approved') . '. Follow up with the visitor.',
                    'type_label' => $requesting ? 'Decision requested' : 'Admin decision', 'reviewer_name' => $user->full_name,
                    'reviewer_role' => $user->role, 'item_type' => 'inquiry', 'item_id' => $record->id,
                    'booking_change_id' => $change->id, 'item_title' => $record->subject, 'action_url' => route('admin.conversation.show', $record, false),
                ]));
            }
            if ($requesting) {
                $body = "We have forwarded your booking change to the administrator for review.\n\nCurrently confirmed: " . $change->terms(false)
                    . "\nRequested change: " . $change->terms(true) . "\n\nYour original arrangement remains confirmed. We will email you when a decision has been made.";
                $id = DB::table('inquiry_messages')->insertGetId(['inquiry_id' => $record->id, 'author_id' => $user->id,
                    'direction' => 'out', 'delivery' => 'sending', 'body' => $body,
                    'created_at' => now(), 'updated_at' => now()]);
                return [$id, $body];
            }
            return back()->with('success_message', "$title. The conversation owner can now email the visitor.");
        });
        if (!is_array($result)) {
            return $result;
        }
        [$id, $body] = $result;
        try {
            $emailId = \App\Mail\InquiryMailer::sendConversation($inquiry, 'Booking change under review',
                'Thank you for your update.', $body, 'You can reply to this email if you have further questions.', $user->full_name);
        } catch (\Throwable $exception) {
            report($exception);
            DB::table('inquiry_messages')->where('id', $id)->update(['delivery' => 'unconfirmed']);
            return back()->with('error_message', 'Forwarded to Admin. Visitor email delivery is unconfirmed. Check the sender account before contacting the visitor again.');
        }
        DB::table('inquiry_messages')->where('id', $id)->update(['delivery' => 'sent', 'email_message_id' => $emailId]);
        return back()->with('success_message', 'Forwarded to Admin. The visitor update was sent.');
    }
}
