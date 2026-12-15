<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InquiryMailer
{
    public static function replyAddress(Inquiry $inquiry): ?string
    {
        $sender = DB::table('mail_senders')->where('id', 1)->value('email');
        if (!$sender) {
            return null;
        }
        $token = $inquiry->reply_token;
        if (!$token) {
            // Keep the latest working address for existing inquiries. Concurrent
            // first sends must both use the token that won the conditional update.
            $legacy = DB::table('inquiry_messages')->where('inquiry_id', $inquiry->id)
                ->where('direction', 'out')->where('delivery', 'sent')->whereNotNull('reply_token')
                ->latest('id')->value('reply_token');
            $row = DB::table('inquiries')->where('id', $inquiry->id);
            (clone $row)->whereNull('reply_token')->update(['reply_token' => $legacy ?? bin2hex(random_bytes(16))]);
            $token = $row->value('reply_token');
            if (!$token) {
                throw new \RuntimeException('Inquiry no longer exists.');
            }
        }
        [$local, $domain] = explode('@', $sender, 2);
        return explode('+', $local, 2)[0] . '+ttbdo-' . $token . '@' . $domain;
    }

    public static function sendConversation(Inquiry $inquiry, string $purpose, string $intro, string $body, string $replyGuide, string $author, bool $plainOnce = false): ?string
    {
        $subject = InquiryThread::subject($inquiry);
        $replyTo = self::replyAddress($inquiry);
        if (!$replyTo) {
            throw new \RuntimeException('Connect the Gmail sender first.');
        }
        $hasGreeting = preg_match('/^\s*(?:dear\h+|(?:hello|hi|good\h+(?:day|morning|afternoon|evening))\b)/iu', $body) === 1;
        $opening = $hasGreeting ? '' : "Dear {$inquiry->full_name},\n\n{$intro}\n\n";
        $plain = "{$opening}{$body}\n\n{$replyGuide}\n\nKind regards,\n{$author}\nTechnology Transfer & Business Development Office\nUniversity of the Philippines Cebu";
        $content = $plainOnce
            ? ['raw' => "{$body}\n\nKind regards,\n{$author}\nUP Cebu TTBDO"]
            : ['html' => 'emails.inquiries.correspondence', 'raw' => $plain];
        $sent = InquiryMailer::current()->send($content,
            compact('inquiry', 'purpose', 'intro', 'body', 'hasGreeting', 'replyGuide', 'author'), function ($message) use ($inquiry, $replyTo, $subject) {
            InquiryThread::link($message->getSymfonyMessage(), $inquiry);
            $message->to($inquiry->email)->replyTo($replyTo)->subject($subject);
        });
        if (!$sent) {
            throw new \RuntimeException('Mail transport did not accept the message.');
        }
        return InquiryThread::messageId($sent->getMessageId());
    }

    public static function current()
    {
        $sender = DB::table('mail_senders')->find(1);

        if ($sender) {
            return self::gmail($sender->email, Crypt::decryptString($sender->password));
        }

        $default = config('mail.default');
        if (!app()->environment('testing') && in_array(config("mail.mailers.$default.transport"), ['log', 'array'], true)) {
            throw new \RuntimeException('Configure an outgoing mail account in Admin settings.');
        }

        return Mail::mailer();
    }

    public static function gmail(string $email, #[\SensitiveParameter] string $password)
    {
        $mailer = Mail::build([
            'transport' => 'smtp', 'scheme' => 'smtps', 'host' => 'smtp.gmail.com',
            'port' => 465, 'timeout' => 10, 'username' => $email, 'password' => $password,
        ]);
        $mailer->alwaysFrom($email, 'UP Cebu TTBDO');

        return $mailer;
    }
}
