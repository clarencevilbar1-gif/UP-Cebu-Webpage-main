<?php

namespace App\Mail;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InquiryMailer
{
    public static function sendConversation(\App\Models\Inquiry $inquiry, string $token, string $purpose, string $intro, string $body, string $replyGuide, string $author): void
    {
        $subject = "{$purpose} — UP Cebu TTBDO #{$inquiry->id}";
        $sender = DB::table('mail_senders')->where('id', 1)->value('email');
        if (!$sender) {
            throw new \RuntimeException('Connect the Gmail sender first.');
        }
        [$local, $domain] = explode('@', $sender, 2);
        $replyTo = explode('+', $local, 2)[0] . '+ttbdo-' . $token . '@' . $domain;
        $plain = "Dear {$inquiry->full_name},\n\n{$intro}\n\n{$body}\n\n{$replyGuide}\n\nKind regards,\n{$author}\nTechnology Transfer & Business Development Office\nUniversity of the Philippines Cebu";
        $sent = InquiryMailer::current()->send(['html' => 'emails.inquiries.correspondence', 'raw' => $plain],
            compact('inquiry', 'purpose', 'intro', 'body', 'replyGuide', 'author'), function ($message) use ($inquiry, $replyTo, $subject) {
            $message->to($inquiry->email)->replyTo($replyTo)->subject($subject);
        });
        if (!$sent) {
            throw new \RuntimeException('Mail transport did not accept the message.');
        }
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
