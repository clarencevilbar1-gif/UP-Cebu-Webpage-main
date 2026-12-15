<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\Email;

final class InquiryThread
{
    public static function subject(Inquiry $inquiry): string
    {
        return "UP Cebu TTBDO — Inquiry #{$inquiry->id}";
    }

    // Only use simple Message-IDs in headers. IMAP fallback keys still deduplicate
    // imports but are not email identifiers. Never use headers to route a reply.
    public static function messageId(string $value): ?string
    {
        if (str_starts_with($value, '<') && str_ends_with($value, '>')) {
            $value = substr($value, 1, -1);
        }

        return strlen($value) <= 255 && preg_match('/\A[A-Za-z0-9_+%=-]+(?:\.[A-Za-z0-9_+%=-]+)*@[A-Za-z0-9.-]+\z/', $value)
            && filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : null;
    }

    public static function link(Email $email, Inquiry $inquiry): void
    {
        $history = DB::table('inquiry_messages')->where('inquiry_id', $inquiry->id)
            ->whereIn('delivery', ['received', 'sent'])->whereNotNull('email_message_id');
        // Keep the root and recent messages even on long-running inquiries.
        $root = $inquiry->receipt_message_id ?? (clone $history)->oldest('id')->value('email_message_id');
        $ids = $history->latest('id')->limit(15)->pluck('email_message_id')->reverse()
            ->prepend($root)->filter()->unique()->values()->all();
        if ($ids) {
            $email->getHeaders()->addIdHeader('In-Reply-To', end($ids));
            $email->getHeaders()->addIdHeader('References', $ids);
        }
    }
}
