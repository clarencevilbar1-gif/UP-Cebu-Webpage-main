<?php

namespace App\Console\Commands;

use App\Mail\InquiryThread;
use App\Models\Admin;
use App\Models\Inquiry;
use App\Support\InquiryReplyStatus;
use App\Notifications\FeedbackNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Process\Process;

class SyncInquiryReplies extends Command
{
    protected $signature = 'inquiries:sync-replies {--check : Check read-only mailbox connectivity}';
    protected $description = 'Import Gmail replies addressed to inquiry conversations';

    public function handle(): int
    {
        $sender = DB::table('mail_senders')->find(1);
        if (!$sender && $this->option('check')) {
            $this->error('Connect the Gmail sender first.');
            return self::FAILURE;
        }
        if (!$sender || (!$this->option('check')
            && !DB::table('inquiries')->whereNotNull('reply_token')->exists()
            && !DB::table('inquiry_messages')->whereNotNull('reply_token')->exists())) {
            return self::SUCCESS;
        }
        $key = 'inquiry-mail:' . hash('sha256', strtolower($sender->email));
        $cursor = Cache::get($key, ['uid' => 0, 'validity' => '']);
        $process = new Process(['python3', base_path('scripts/inquiry_mailbox.py')]);
        $process->setTimeout(120);
        $process->setInput(json_encode($cursor + ['email' => $sender->email, 'password' => Crypt::decryptString($sender->password),
            'check' => $this->option('check')], JSON_THROW_ON_ERROR));
        $process->run();
        if (!$process->isSuccessful()) {
            throw new \RuntimeException('Inquiry reply sync failed. Check Gmail IMAP access, the App Password, and the network.');
        }
        $batch = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        if ($this->option('check')) {
            $this->info('Read-only Gmail connection verified.');
            return self::SUCCESS;
        }
        foreach ($batch['replies'] as $reply) {
            $this->import($reply);
        }
        Cache::forever($key, ['uid' => $batch['uid'], 'validity' => $batch['validity']]);
        return self::SUCCESS;
    }

    public function import(array $reply): void
    {
        $token = $reply['token'] ?? null;
        if (!is_string($token) || $token === '') {
            return;
        }
        // Older mail has a separate address per outbound message.
        $inquiryId = DB::table('inquiries')->where('reply_token', $token)->value('id')
            ?? DB::table('inquiry_messages')->where('direction', 'out')->where('reply_token', $token)->value('inquiry_id');
        if (!$inquiryId) {
            return;
        }
        DB::transaction(function () use ($inquiryId, $reply) {
            $record = Inquiry::withTrashed()->lockForUpdate()->find($inquiryId);
            if (!$record || strcasecmp($record->email, $reply['sender']) !== 0) {
                return;
            }
            $key = hash('sha256', $record->id . ':' . $reply['key']);
            if (DB::table('inquiry_messages')->where('source_key', $key)->exists()) {
                return;
            }
            $messageId = DB::table('inquiry_messages')->insertGetId([
                'inquiry_id' => $record->id, 'direction' => 'in', 'delivery' => 'received',
                'email_message_id' => InquiryThread::messageId($reply['key']),
                'body' => $reply['body'], 'source_key' => $key, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($record->trashed()) {
                // Invalidate permanent deletion forms opened before this reply arrived.
                $record->trash_version = (string) \Illuminate\Support\Str::uuid();
                $record->save();
            }
            // An incoming message does not discharge a commitment the office already made.
            if ($record->conversation_state === 'resolved' && (InquiryReplyStatus::isCourtesyOnly($reply['body'])
                || ($record->status === 'approved' && InquiryReplyStatus::confirmsAttendance($reply['body'], true)))) {
                return;
            }
            // A reopened thread starts a new wait. Reminders don't extend it.
            if (!in_array($record->conversation_state, ['needs_response', 'staff_follow_up'], true)) {
                $record->attention_since = now();
            }
            if ($record->conversation_state !== 'staff_follow_up') {
                $record->conversation_state = 'needs_response';
            }
            $record->save();
            $recipients = $record->owner;
            if (!$recipients) {
                $recipients = Admin::where('role', 'staff')->get();
                if ($recipients->isEmpty()) {
                    $recipients = Admin::where('role', 'admin')->get();
                }
            }
            Notification::send($recipients, new FeedbackNotification([
                'title' => "New reply to inquiry #{$record->id}", 'message' => 'The inquirer replied by email.',
                'reviewer_name' => $record->full_name, 'reviewer_role' => 'Inquirer',
                'item_type' => 'inquiry', 'item_id' => $record->id, 'item_title' => $record->subject, 'message_id' => $messageId,
                'type_label' => 'Inquirer reply', 'action_url' => route('admin.conversation.show', $record, false),
            ]));
        });
    }
}
