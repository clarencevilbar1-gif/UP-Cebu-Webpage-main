<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\InquiryApprovedMail;
use App\Mail\InquiryDeclinedMail;
use App\Models\Admin;
use App\Models\Inquiry;
use App\Notifications\FeedbackNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Mail\InquiryMailer;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function index(Request $request): View
    {
        $status = trim($request->query('status', 'all'));
        $search = trim($request->query('search', ''));

        $allowedStatuses = ['pending', 'requested', 'not_requested', 'legacy', 'approved', 'declined', 'resolved', 'archived', 'needs_revision'];

        $inquiriesList = Inquiry::query()
            ->with(['reviewer', 'approver', 'latestChange', 'notesAuthor', 'owner'])
            ->when($request->query('conversation') === 'mine', fn ($q) => $q->where('owner_id', auth('admin')->id()))
            ->when($request->query('conversation') === 'unassigned', fn ($q) => $q->whereNull('owner_id'))
            ->when(in_array($request->query('conversation'), ['needs_response', 'waiting_for_inquirer', 'staff_follow_up', 'answered', 'resolved'], true),
                fn ($q) => $q->where('conversation_state', $request->query('conversation')))
            ->when($status !== 'all' && in_array($status, $allowedStatuses), function ($query) use ($status) {
                if ($status === 'needs_revision') {
                    // The Director's flag, kept separate from the inquiry status (only while still pending)
                    $query->where('review_status', 'needs_revision')->whereIn('status', ['pending', 'requested', 'not_requested']);
                } elseif ($status === 'pending') {
                    $query->pending();
                } elseif ($status === 'legacy') {
                    $query->where('status', 'pending');
                } else {
                    $query->where('status', $status);
                }
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhere('affiliation', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $selectedInquiry = null;
        $selectedId = $request->integer('id') ?: $request->integer('highlight_inquiry');
        if ($selectedId > 0) {
            $selectedInquiry = Inquiry::with(['reviewer', 'approver', 'latestChange', 'notesAuthor'])->find($selectedId);
        }

        return view('admin.inquiries.index', compact('inquiriesList', 'status', 'search', 'selectedInquiry'));
    }

    public function show(Inquiry $inquiry): JsonResponse
    {
        $inquiry->load(['reviewer', 'approver', 'latestChange', 'notesAuthor']);
        return response()->json($inquiry);
    }

    public function update(Request $request, Inquiry $inquiry): RedirectResponse
    {
        // Details submitted by the client (name, email, contact, organization, type,
        // visit date, subject, message) are read-only and are never accepted here.
        $validated = $request->validate([
            'status'            => 'nullable|string|in:pending,approved,declined,resolved,archived',
            'admin_notes'       => 'nullable|string|max:5000',
            'director_comments' => 'nullable|string|max:5000',
        ]);

        $currentUser = Auth::guard('admin')->user();
        $oldStatus = $inquiry->status;

        // Only the Admin may change the inquiry status. Everyone else keeps the current status.
        $canChangeStatus = $currentUser && $currentUser->isAdminRole();
        if (!$canChangeStatus || empty($validated['status'])) {
            unset($validated['status']);
        }
        $newStatus = $validated['status'] ?? $oldStatus;
        if ($newStatus !== $oldStatus && ($newStatus === 'pending' || ($oldStatus === 'not_requested' && !in_array($newStatus, ['approved', 'declined'], true)))) {
            return back()->with('error_message', 'Choose Approved or Declined to record a decision.');
        }

        if ($newStatus !== $oldStatus && $inquiry->latestChange?->status === 'pending') {
            return back()->with('error_message', 'Review the requested change in the conversation. The original booking stays confirmed.');
        }

        // Only the Director may write review comments. Ignore them from any other role.
        if (!$currentUser || !$currentUser->isDirector()) {
            unset($validated['director_comments']);
        }

        // If Director submits review comments
        if ($request->filled('director_comments') && $currentUser && $currentUser->isDirector()) {
            $newFeedback = trim($request->input('director_comments', ''));
            $validated['director_comments'] = $newFeedback ?: null;
            $validated['reviewed_by']       = $currentUser->id;
            $validated['reviewed_at']       = now();

            if (!empty($newFeedback) && $newFeedback !== $inquiry->director_comments) {
                $recipients = Admin::where('id', '!=', $currentUser->id)
                    ->whereIn('role', ['staff', 'admin'])
                    ->get();

                $subjectTitle = $inquiry->subject ?: ('Inquiry from ' . $inquiry->full_name);

                $notificationData = [
                    'title'         => 'Director Feedback on Inquiry: ' . $subjectTitle,
                    'message'       => $newFeedback,
                    'reviewer_name' => $currentUser->full_name,
                    'reviewer_role' => $currentUser->role,
                    'item_type'     => 'inquiry',
                    'item_id'       => $inquiry->id,
                    'item_title'    => $subjectTitle,
                    'action_url'    => route('admin.inquiries.index', ['highlight_inquiry' => $inquiry->id, 'open_feedback' => 1]),
                    'type_label'    => 'Inquiry Feedback',
                ];

                foreach ($recipients as $recipient) {
                    $recipient->notify(new FeedbackNotification($notificationData));
                }
            }
        }

        // Only Staff may write internal notes. Ignore them from any other role.
        $canWriteNotes = $currentUser && $currentUser->isStaff();
        if (!$canWriteNotes) {
            unset($validated['admin_notes']);
        }

        $newNotes = $canWriteNotes ? trim($request->input('admin_notes', '')) : '';

        // Record who wrote the note and when (shown as the "posted by" label)
        if ($canWriteNotes && array_key_exists('admin_notes', $validated)) {
            if ($newNotes === '') {
                $validated['admin_notes'] = null;
                $validated['notes_by']    = null;
                $validated['notes_at']    = null;
            } elseif ($newNotes !== trim((string) $inquiry->admin_notes)) {
                $validated['admin_notes'] = $newNotes;
                $validated['notes_by']    = $currentUser->id;
                $validated['notes_at']    = now();
            } else {
                // Same note as before, keep the original author and date
                $validated['admin_notes'] = $inquiry->admin_notes;
            }
        }

        // If staff updates internal notes
        if (!empty($newNotes) && $newNotes !== $inquiry->admin_notes && $currentUser) {
            $recipients = Admin::where('id', '!=', $currentUser->id)
                ->whereIn('role', ['director', 'admin'])
                ->get();

            $subjectTitle = $inquiry->subject ?: ('Inquiry from ' . $inquiry->full_name);

            $notificationData = [
                'title'         => 'Staff Notes on Inquiry: ' . $subjectTitle,
                'message'       => $newNotes,
                'reviewer_name' => $currentUser->full_name,
                'reviewer_role' => $currentUser->role,
                'item_type'     => 'inquiry',
                'item_id'       => $inquiry->id,
                'item_title'    => $subjectTitle,
                'action_url'    => route('admin.inquiries.index', ['highlight_inquiry' => $inquiry->id]),
                'type_label'    => 'Staff Note',
            ];

            foreach ($recipients as $recipient) {
                $recipient->notify(new FeedbackNotification($notificationData));
            }
        }

        // Record the approver the moment the inquiry becomes approved
        if ($newStatus === 'approved' && $oldStatus !== 'approved') {
            $validated['approved_by'] = $currentUser ? $currentUser->id : null;
            $validated['approved_at'] = now();
        }

        // Track when inquiry was first responded / moved
        if (empty($inquiry->responded_at)) {
            if (!in_array($newStatus, ['pending', 'requested', 'not_requested'], true) || !empty($newNotes) || !empty($validated['director_comments'])) {
                $validated['responded_at'] = now();
            }
        }

        $statusChanged = $oldStatus !== $newStatus;
        if ($statusChanged) {
            $saved = \Illuminate\Support\Facades\DB::transaction(function () use ($inquiry, $oldStatus, $newStatus, $validated, $currentUser) {
                $saved = Inquiry::whereKey($inquiry->id)->where('status', $oldStatus)->update($validated);
                if ($saved && in_array($newStatus, ['approved', 'declined'], true)) {
                    $inquiry->refresh();
                    if ($inquiry->owner && $inquiry->owner_id != $currentUser->id) {
                        $inquiry->owner->notify(new FeedbackNotification([
                            'type_label' => 'Admin decision', 'title' => "Inquiry #{$inquiry->id} {$newStatus}",
                            'message' => $newStatus === 'approved' ? 'Review the booking and confirm any outstanding arrangements with the visitor.' : 'Review the decision and follow up on any outstanding questions or alternatives.',
                            'reviewer_name' => $currentUser->full_name, 'reviewer_role' => $currentUser->role,
                            'item_type' => 'inquiry', 'item_id' => $inquiry->id, 'item_title' => $inquiry->subject,
                            'action_url' => route('admin.conversation.show', $inquiry, false),
                        ]));
                    }
                }
                return $saved;
            });
            if (!$saved) {
                return back()->with('error_message', 'Another decision was saved first. Check the current status before trying again.');
            }
            $inquiry->refresh();
            if (!$this->sendStatusNotification($inquiry, $oldStatus, $newStatus)) {
                return back()->with('error_message', 'The decision was saved, but the notification email could not be sent. Please follow up with the client.');
            }
        } else {
            unset($validated['status']);
            $inquiry->update($validated);
        }

        $message = match (true) {
            $statusChanged && $newStatus === 'approved'
                => 'Inquiry record updated and approval email sent to ' . $inquiry->email . '.',
            $statusChanged && $newStatus === 'declined'
                => 'Inquiry record updated and notification email sent to ' . $inquiry->email . '.',
            default
                => 'Inquiry record updated successfully.',
        };

        return redirect()->back()->with('success_message', $message);
    }

    /**
     * Director reviews the request and comments on what is wrong or needs adjustment.
     */
    public function review(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $currentUser = Auth::guard('admin')->user();
        if (!$currentUser || !$currentUser->isDirector()) {
            return redirect()->back()->with('error_message', 'Only the Director can submit reviews.');
        }

        // Every review needs a comment: it is where the Director explains the full story
        $request->validate([
            'director_comments' => 'required|string|max:5000',
            'review_decision'   => 'required|string|in:reviewed,needs_revision',
        ]);

        $decision = $request->input('review_decision');
        $decided = in_array($inquiry->status, ['approved', 'declined'], true);

        // Once the Admin has decided, a follow-up flag no longer makes sense. The Director can still comment.
        if ($decided && $decision === 'needs_revision') {
            return redirect()->back()->with('error_message', 'This inquiry is already ' . $inquiry->status . ', so it can no longer be flagged for follow-up. You can still post a comment.');
        }

        $feedbackComments = trim($request->input('director_comments', ''));

        // Before a decision the comment is edited in place. After the Admin has decided, a new comment is
        // added under the existing ones with the date, so what was said earlier stays on record.
        $storedComments = $feedbackComments;
        if ($decided) {
            $entry = '[' . now()->format('M d, Y g:i A') . '] ' . $feedbackComments;
            $existingComments = trim((string) $inquiry->director_comments);
            $storedComments = $existingComments === '' ? $entry : $existingComments . "\n\n" . $entry;
        }

        $reviewData = [
            'director_comments' => $storedComments,
            'reviewed_by'       => $currentUser->id,
            'reviewed_at'       => now(),
            'responded_at'      => $inquiry->responded_at ?? now(),
        ];

        // Before a decision, posting a comment marks the inquiry Reviewed and flagging marks it for follow-up.
        // After a decision, the review mark is left alone (it is only filled in if it was missing).
        if (!$decided || empty($inquiry->review_status)) {
            $reviewData['review_status'] = $decision;
        }

        $inquiry->update($reviewData);

        if (!empty($feedbackComments)) {
            // Strictly in-system notification (No email)
            $recipients = Admin::where('id', '!=', $currentUser->id)
                ->whereIn('role', ['staff', 'admin'])
                ->get();

            $subjectTitle = $inquiry->subject ?: ('Inquiry from ' . $inquiry->full_name);

            $notificationData = [
                'title'         => 'Director Feedback on Inquiry: ' . $subjectTitle,
                'message'       => $feedbackComments,
                'reviewer_name' => $currentUser->full_name,
                'reviewer_role' => $currentUser->role,
                'item_type'     => 'inquiry',
                'item_id'       => $inquiry->id,
                'item_title'    => $subjectTitle,
                'action_url'    => route('admin.inquiries.index', ['highlight_inquiry' => $inquiry->id, 'open_feedback' => 1]),
                'type_label'    => 'Inquiry Feedback',
            ];

            foreach ($recipients as $recipient) {
                $recipient->notify(new FeedbackNotification($notificationData));
            }
        }

        return redirect()->back()->with('success_message', 'Director review and comments recorded successfully.');
    }

    /**
     * Admin approves the booking request.
     */
    public function approve(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $currentUser = Auth::guard('admin')->user();
        if (!$currentUser || !$currentUser->isAdminRole()) {
            return redirect()->back()->with('error_message', 'Only the Admin can approve inquiries.');
        }

        $request->replace(['status' => 'approved']);
        return $this->update($request, $inquiry);
    }

    /**
     * Admin declines the inquiry request.
     */
    public function decline(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $currentUser = Auth::guard('admin')->user();
        if (!$currentUser || !$currentUser->isAdminRole()) {
            return redirect()->back()->with('error_message', 'Only the Admin can decline inquiries.');
        }

        $request->replace(['status' => 'declined']);
        return $this->update($request, $inquiry);
    }

    /**
     * Staff deletes the internal Staff note (only Staff can delete it).
     */
    public function destroyStaffNote(Inquiry $inquiry): RedirectResponse
    {
        $currentUser = Auth::guard('admin')->user();
        if (!$currentUser || !$currentUser->isStaff()) {
            return redirect()->back()->with('error_message', 'Only Staff can delete Staff notes.');
        }

        $inquiry->update([
            'admin_notes' => null,
            'notes_by'    => null,
            'notes_at'    => null,
        ]);

        return redirect()->back()->with('success_message', 'Staff note deleted.');
    }

    /**
     * Director deletes the Director review feedback (only the Director can delete it).
     */
    public function destroyDirectorComment(Inquiry $inquiry): RedirectResponse
    {
        $currentUser = Auth::guard('admin')->user();
        if (!$currentUser || !$currentUser->isDirector()) {
            return redirect()->back()->with('error_message', 'Only the Director can delete Director feedback.');
        }

        $inquiry->update([
            'director_comments' => null,
        ]);

        return redirect()->back()->with('success_message', 'Director feedback deleted.');
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        abort_unless(Auth::guard('admin')->user()->canEdit(), 403);
        $inquiry->delete();
        return redirect()->back()->with('success_message', 'Inquiry record deleted successfully.');
    }

    /**
     * Dispatch email notification when inquiry status transitions to approved or declined.
     */
    private function sendStatusNotification(Inquiry $inquiry, ?string $oldStatus, string $newStatus): bool
    {
        if ($oldStatus === $newStatus) {
            return true;
        }

        if (!in_array($newStatus, ['approved', 'declined'], true)) {
            return true;
        }

        try {
            $mail = $newStatus === 'approved' ? new InquiryApprovedMail($inquiry) : new InquiryDeclinedMail($inquiry);
            $sent = InquiryMailer::current()->to($inquiry->email)->send($mail);
            if (!$sent) {
                throw new \RuntimeException('Mail transport did not accept the message.');
            }
            Log::info('Inquiry decision email accepted by mail transport', [
                'inquiry_id' => $inquiry->id, 'decision' => $newStatus, 'message_id' => $sent->getMessageId(),
            ]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('Failed sending inquiry status email', [
                'inquiry_id' => $inquiry->id, 'decision' => $newStatus, 'error_type' => $e::class,
            ]);
            return false;
        }
    }
}
