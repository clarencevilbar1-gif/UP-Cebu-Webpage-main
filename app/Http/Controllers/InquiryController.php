<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Mail\InquiryMailer;
use App\Mail\InquiryThread;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class InquiryController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'contact_number' => 'nullable|string|max:30',
            'affiliation' => 'required|string|max:150',
            'inquiry_type' => 'required|string|max:100',
            'preferred_date' => 'nullable|date|after_or_equal:today',
            'submission_token' => 'sometimes|required|uuid',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
        ]);

        $validated['ip_address'] = $request->ip();
        $validated['status'] = 'not_requested';

        $token = $validated['submission_token'] ?? null;
        unset($validated['submission_token']);
        if ($token !== null) {
            $fields = $validated;
            // Keep submission tokens issued before decision requests were introduced idempotent.
            $fields['status'] = 'pending';
            unset($fields['ip_address']);
            $key = hash('sha256', serialize([$token, $fields]));
            $inquiry = Inquiry::withTrashed()->firstOrCreate(['submission_key' => $key], $validated);
            if ($inquiry->trashed()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'submission_token' => 'This form was already submitted and the inquiry is in Trash. Reload the page to submit a new inquiry.',
                ]);
            }
        } else {
            $inquiry = Inquiry::create($validated);
        }

        $receipt = "Inquiry #{$inquiry->id} received";
        $followUp = 'If the confirmation email is missing, check your Spam or Junk folder. You can also contact the office and quote this number.';

        if ($inquiry->wasRecentlyCreated) {
            try {
                $content = 'emails.inquiries.received';
                // Only a new local submission can consume the one-shot receipt test.
                if (app()->environment('local', 'testing')
                    && Cache::lock('inquiry:receipt-test-lock', 10)->get(fn () => Cache::pull('inquiry:plain-receipt-once', false))) {
                    $content = ['raw' => "Good day!\n\nThank you for contacting the UP Cebu Technology Transfer and Business Development Office.\n\n"
                        . "We received your inquiry. Please keep reference number #{$inquiry->id} for future correspondence.\n\n"
                        . "Our team will review your inquiry and contact you at this email address.\n\nKind regards,\nUP Cebu TTBDO"];
                }
                $sent = InquiryMailer::current()->send($content, ['inquiry' => $inquiry], function ($message) use ($inquiry) {
                    if ($address = InquiryMailer::replyAddress($inquiry)) {
                        $message->replyTo($address);
                    }
                    $message->to($inquiry->email)->subject(InquiryThread::subject($inquiry));
                });
                if ($sent) {
                    Inquiry::whereKey($inquiry->id)->toBase()->update([
                        'receipt_message_id' => InquiryThread::messageId($sent->getMessageId()),
                    ]);
                }
            } catch (\Throwable $exception) {
                report($exception);
                $sent = null;
            }
            if (!$sent) {
                $followUp = 'We couldn’t send the confirmation email. Your inquiry is saved. Please contact the office with this number if you need an update.';
            }
        }

        $successMessage = "Save this reference number while the TTBDO team reviews your inquiry. {$followUp}";
        if ($request->expectsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => "{$receipt}. {$successMessage}",
                'inquiry_id' => $inquiry->id,
            ]);
        }

        return redirect()->to(url()->previous() . '#inquire')->with([
            'submission_status' => 'success',
            'submission_title' => $receipt,
            'submission_message' => $successMessage,
        ]);
    }
}
