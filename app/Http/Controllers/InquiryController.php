<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Mail\InquiryMailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
            $inquiry = Inquiry::firstOrCreate(['submission_key' => $key], $validated);
        } else {
            $inquiry = Inquiry::create($validated);
        }

        $successMessage = "Your inquiry #{$inquiry->id} is with the TTBDO team for review.";
        $followUp = "Save reference #{$inquiry->id}. If you do not see an email, you can call the office using the contact details on this site and quote this number.";

        if ($inquiry->wasRecentlyCreated) {
            try {
                InquiryMailer::current()->send('emails.inquiries.received', ['inquiry' => $inquiry], function ($message) use ($inquiry) {
                    $message->to($inquiry->email)->subject('UP Cebu TTBDO received your inquiry #' . $inquiry->id);
                });
            } catch (\Throwable $exception) {
                report($exception);
                $successMessage .= ' We could not send the acknowledgment email.';
            }
        }

        $successMessage .= ' ' . $followUp;
        if ($request->expectsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'inquiry_id' => $inquiry->id,
            ]);
        }

        return redirect()->to(url()->previous() . '#inquire')->with([
            'submission_status' => 'success',
            'submission_message' => $successMessage,
        ]);
    }
}
