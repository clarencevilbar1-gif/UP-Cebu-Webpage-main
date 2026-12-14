<?php

namespace Tests\Feature;

use App\Mail\InquiryApprovedMail;
use App\Mail\InquiryDeclinedMail;
use App\Models\Admin;
use App\Models\Event;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RoleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $staff;
    protected Admin $director;
    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = Admin::create([
            'username'  => 'staff_user',
            'full_name' => 'Staff Member',
            'email'     => 'staff@gmail.com',
            'password'  => Hash::make('password123'),
            'role'      => 'staff',
            'is_active' => true,
        ]);

        $this->director = Admin::create([
            'username'  => 'director_user',
            'full_name' => 'Director Person',
            'email'     => 'director@gmail.com',
            'password'  => Hash::make('password123'),
            'role'      => 'director',
            'is_active' => true,
        ]);

        $this->admin = Admin::create([
            'username'  => 'admin_user',
            'full_name' => 'Admin Manager',
            'email'     => 'admin@gmail.com',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_staff_conversation_reopens_and_notifies_only_its_owner(): void
    {
        $inquiry = Inquiry::create(['full_name' => 'Visitor', 'email' => 'visitor@example.org', 'subject' => 'Documents',
            'message' => 'What should I bring?', 'status' => 'pending', 'affiliation' => 'Campus']);
        $url = route('admin.conversation.show', $inquiry);
        $form = ['action' => 'reply', 'body' => 'Which service do you need?', 'request_key' => (string) \Illuminate\Support\Str::uuid(), 'last_message' => 0];
        $this->actingAs($this->director, 'admin')->post($url, $form)->assertForbidden();
        $this->actingAs($this->staff, 'admin')->get($url)->assertOk();
        $transport = Mail::mailer('array');
        \Illuminate\Support\Facades\DB::table('mail_senders')->insert(['id' => 1, 'email' => 'office@gmail.com',
            'password' => \Illuminate\Support\Facades\Crypt::encryptString('test')]);
        Mail::shouldReceive('build')->once()->andReturn($transport);
        $this->post($url, $form)->assertSessionHas('success_message');
        $this->post($url, $form)->assertRedirect();
        $this->assertDatabaseCount('inquiry_messages', 1);
        $message = \Illuminate\Support\Facades\DB::table('inquiry_messages')->first();
        $sent = $transport->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('visitor@example.org', $sent->getTo()[0]->getAddress());
        $this->assertSame("Request for information — UP Cebu TTBDO #{$inquiry->id}", $sent->getSubject());
        foreach ([$sent->getTextBody(), $sent->getHtmlBody()] as $version) {
            foreach (['Dear Visitor,', 'Documents', $form['body'], 'reply directly', $this->staff->full_name, 'University of the Philippines Cebu'] as $expected) {
                $this->assertStringContainsString($expected, $version);
            }
        }
        $this->assertSame("office+ttbdo-{$message->reply_token}@gmail.com", $sent->getReplyTo()[0]->getAddress());
        $this->assertSame('waiting_for_inquirer', $inquiry->fresh()->conversation_state);
        $this->post($url, ['action' => 'resolve', 'request_key' => (string) \Illuminate\Support\Str::uuid(), 'last_message' => $message->id]);
        $this->assertSame('resolved', $inquiry->fresh()->conversation_state);
        $reply = ['token' => $message->reply_token, 'sender' => $inquiry->email, 'key' => 'unique-id', 'body' => 'Patent consultation.'];
        $sync = app(\App\Console\Commands\SyncInquiryReplies::class);
        $sync->import(array_replace($reply, ['sender' => 'different@example.org']));
        $this->assertDatabaseCount('inquiry_messages', 1);
        $sync->import($reply);
        $sync->import($reply);
        $this->assertSame('needs_response', $inquiry->fresh()->conversation_state);
        $this->assertSame('pending', $inquiry->fresh()->status);
        $this->assertDatabaseCount('inquiry_messages', 2);
        $this->assertSame(1, $this->staff->unreadNotifications()->count());
        $this->assertSame(0, $this->admin->unreadNotifications()->count());
        $this->get($url)->assertSee('Patent consultation.');
        $this->getJson(route('admin.notifications.unread-count', ['decisions' => 1, 'dashboard' => 1]))
            ->assertOk()->assertJsonPath('unreadReplies', 1);
    }

    public function test_imported_visitor_replies_keep_staff_commitments_and_return_requested_information_to_staff(): void
    {
        $transport = Mail::mailer('array');
        \Illuminate\Support\Facades\DB::table('mail_senders')->insert(['id' => 1, 'email' => 'office@gmail.com',
            'password' => \Illuminate\Support\Facades\Crypt::encryptString('test')]);
        Mail::shouldReceive('build')->twice()->andReturn($transport);
        foreach ([
            ['I’ll check with our consultation team.', 'staff_follow_up', 'Good day. Thank you for your response. I look forward to hearing from you.', 'staff_follow_up'],
            ['Which service do you need?', 'waiting_for_inquirer', 'I need a patent consultation.', 'needs_response'],
        ] as [$outgoing, $before, $incoming, $after]) {
            $inquiry = Inquiry::create(['full_name' => 'Visitor', 'email' => 'visitor@example.org', 'subject' => 'Consultation',
                'message' => 'How can I arrange a consultation?', 'status' => 'pending', 'affiliation' => 'Campus']);
            $url = route('admin.conversation.show', $inquiry);
            $this->actingAs($this->staff, 'admin')->post($url, ['action' => 'reply', 'body' => $outgoing,
                'request_key' => (string) \Illuminate\Support\Str::uuid(), 'last_message' => 0])->assertSessionHas('success_message');
            $this->assertSame($before, $inquiry->fresh()->conversation_state);
            $address = $transport->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getReplyTo()[0]->getAddress();
            preg_match('/\+ttbdo-([a-f0-9]+)@/', $address, $match);
            $reply = ['token' => $match[1], 'sender' => $inquiry->email, 'body' => $incoming, 'key' => 'test-reply'];
            $sync = app(\App\Console\Commands\SyncInquiryReplies::class);
            $sync->import($reply);
            $sync->import($reply);
            $notification = $this->staff->unreadNotifications()->where('data->item_id', $inquiry->id)->sole();
            $this->getJson($url)->assertJsonPath('state', $after)
                ->assertJsonPath('unreadMessageIds.0', $notification->data['message_id']);
            $this->get($url)->assertOk()->assertSee($incoming)->assertSee('Unread reply')->assertSee('Mark resolved');
        }
    }

    public function test_final_answer_closes_after_send_and_only_substantive_replies_reopen_it(): void
    {
        $inquiry = Inquiry::create(['full_name' => 'Visitor', 'email' => 'visitor@example.org', 'subject' => 'Documents',
            'message' => 'What should I bring?', 'status' => 'pending', 'affiliation' => 'Campus']);
        $url = route('admin.conversation.show', $inquiry);
        $form = ['action' => 'reply_and_resolve', 'body' => 'Bring the documents listed in your appointment letter.',
            'request_key' => (string) \Illuminate\Support\Str::uuid(), 'last_message' => 0];
        $this->actingAs($this->staff, 'admin')->post($url, $form)->assertSessionHas('error_message');
        $this->assertSame('needs_response', $inquiry->fresh()->conversation_state);
        $history = \Illuminate\Support\Facades\DB::table('inquiry_messages')->where('inquiry_id', $inquiry->id);
        $form['last_message'] = $history->max('id');
        $form['request_key'] = (string) \Illuminate\Support\Str::uuid();
        $transport = Mail::mailer('array');
        \Illuminate\Support\Facades\DB::table('mail_senders')->insert(['id' => 1, 'email' => 'office@gmail.com',
            'password' => \Illuminate\Support\Facades\Crypt::encryptString('test')]);
        Mail::shouldReceive('build')->once()->andReturn($transport);
        $this->post($url, $form)->assertSessionHas('success_message');
        $this->post($url, $form)->assertRedirect();
        $this->assertSame('resolved', $inquiry->fresh()->conversation_state);
        $email = $transport->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        foreach ([$email->getTextBody(), $email->getHtmlBody()] as $body) {
            $this->assertStringContainsString($form['body'], $body);
            $this->assertStringContainsString("inquiry #{$inquiry->id} as resolved", $body);
        }
        $sync = app(\App\Console\Commands\SyncInquiryReplies::class);
        $reply = ['token' => $history->latest('id')->first()->reply_token, 'sender' => $inquiry->email,
            'key' => 'courtesy', 'body' => "Thank you, that answers my question.\n\nOn Friday, TTBDO wrote:\n> Do you have a question?"];
        $sync->import($reply);
        $this->assertSame('resolved', $inquiry->fresh()->conversation_state);
        $this->assertSame(0, $this->staff->unreadNotifications()->count());
        $this->get($url)->assertSee('Thank you, that answers my question.');
        foreach (['Thank you. Do I need originals?', 'There is something else.'] as $followup) {
            $this->post($url, ['action' => 'resolve', 'last_message' => $history->max('id'),
                'request_key' => (string) \Illuminate\Support\Str::uuid()])->assertRedirect();
            $sync->import(array_replace($reply, ['key' => $followup, 'body' => $followup]));
            $this->assertSame('needs_response', $inquiry->fresh()->conversation_state);
        }
        $this->assertSame(2, $this->staff->unreadNotifications()->count());
    }

    public function test_booking_change_suggestions(): void
    {
        foreach ([
            'Would it be possible for the three of us to meet at 2:00 p.m. on January 19 instead?' => 'time',
            'Could we meet online instead?' => 'format',
            'Can we add two participants?' => 'participants',
            'Could we switch to another room?' => 'location',
            'Can we add a projector?' => 'other',
            'Thank you for confirming.' => null,
        ] as $message => $kind) {
            $this->assertSame($kind, \App\Support\InquiryReplyStatus::suggestedChange($message));
        }
    }

    public function test_reply_status_follows_the_next_action(): void
    {
        $examples = [
            'I’ll follow up by email once we have a decision. There’s nothing else you need to send us in the meantime.' => 'staff_follow_up',
            'There is nothing else you need to send, but please confirm the date.' => 'waiting_for_inquirer',
            'Bring your ID. Could you also send your draft beforehand?' => 'waiting_for_inquirer',
            'Please attach the missing document.' => 'waiting_for_inquirer',
            'Bring your ID. Let us know if you have any questions.' => 'answered',
            'You can bring your ID. You do not need to send a copy.' => 'answered',
            'Bring your ID. I’ll check with the consultation team.' => 'staff_follow_up',
            'Thank you for the update.' => 'staff_follow_up',
        ];
        foreach ($examples as $body => $expected) {
            $this->assertSame($expected, \App\Support\InquiryReplyStatus::infer($body), $body);
        }
    }

    public function test_only_admin_can_change_the_mail_sender(): void
    {
        foreach ([$this->staff, $this->director] as $user) {
            $this->actingAs($user, 'admin')->get('/admin/settings/email')->assertForbidden();
            $this->post('/admin/settings/email')->assertForbidden();
        }
        $this->actingAs($this->admin, 'admin')->get('/admin/settings/email')->assertOk();
        $this->post('/admin/settings/email', ['email' => 'invalid', 'password' => 'short'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('mail_senders', 0);
    }

    public function test_staff_submission_needs_explicit_admin_approval(): void
    {
        $this->actingAs($this->staff, 'admin');
        $payload = [
            'title' => 'Workshop on IP Protection', 'category' => 'Workshop',
            'event_date' => today()->addDay()->toDateString(), 'approval_status' => 'approved',
        ];
        $this->post(route('admin.events.store'), array_merge($payload, ['event_date' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors('event_date');
        $this->post(route('admin.events.store'), $payload + ['historical' => 1])->assertSessionHasErrors('end_date');
        $this->post(route('admin.events.store'), $payload)->assertSessionHasNoErrors();
        $event = Event::where('title', $payload['title'])->firstOrFail();
        $this->assertSame('pending_approval', $event->approval_status);
        $this->assertNull($event->approved_by);
        $this->get('/')->assertDontSee($event->title);
        $this->getJson(route('api.search', ['q' => $event->title]))->assertJsonCount(0, 'results');
        $this->get(route('admin.events.index'))->assertViewHas('calendarData', fn ($events) => count($events) === 0);
        $this->post(route('admin.events.details.store', $event))->assertForbidden();
        $this->get(route('events.show', $event->slug))->assertNotFound();
        $this->get(route('admin.events.edit', $event))->assertForbidden();
        $this->put(route('admin.events.update', $event), $payload)->assertForbidden();
        $this->post(route('admin.events.review', $event))->assertForbidden();
        $this->actingAs($this->director, 'admin')->post(route('admin.events.store'), $payload)->assertForbidden();
        $this->actingAs($this->admin, 'admin')->post(route('admin.events.review', $event))->assertForbidden();
        $this->put(route('admin.events.update', $event), $payload + ['director_comments' => 'Example'])
            ->assertSessionHasNoErrors();
        $this->assertNull($event->fresh()->director_comments);
        $this->assertSame('pending_approval', $event->fresh()->approval_status);
        $this->post(route('admin.events.approve', $event))->assertRedirect();
        $this->assertEquals($this->admin->id, $event->fresh()->approved_by);
        $this->get('/')->assertSee($event->title);
    }

    public function test_event_schedule_follows_dates_and_preserves_confirmed_outcomes(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-09 00:01'));
        $event = new Event(['status' => 'upcoming', 'event_date' => '2026-12-10', 'end_date' => '2026-12-12']);
        $this->assertSame('upcoming', $event->schedule_status);
        $this->travel(1)->days();
        $this->assertSame('ongoing', $event->schedule_status);
        $this->travel(2)->days();
        $this->assertSame('ongoing', $event->schedule_status);
        $this->travel(1)->days();
        $this->assertSame('past', $event->schedule_status);
        $event->status = 'cancelled';
        $this->assertSame('cancelled', $event->schedule_status);
        $event->status = 'completed';
        $this->assertSame('completed', $event->schedule_status);
    }

    public function test_director_observes_published_event_and_leaves_quality_feedback(): void
    {
        // 1. Published event posted by staff
        $event = Event::create([
            'title'            => 'Incubation Orientation',
            'slug'             => 'incubation-orientation',
            'category'         => 'Incubation',
            'status'           => 'upcoming',
            'approval_status'  => 'approved',
            'event_date'       => '2026-10-20',
            'venue'            => 'Room 204',
            'enable_view_link' => true,
        ]);

        // 2. Director reviews the live event and leaves quality feedback / suggestions
        $this->actingAs($this->director, 'admin');

        $response = $this->post(route('admin.events.review', $event->id), [
            'director_comments' => 'Title is clear. Please expand description with speaker bio before next week.',
        ]);

        $response->assertRedirect();

        // 3. Comments are saved, and the event remains published on public calendar
        $this->assertDatabaseHas('events', [
            'id'                => $event->id,
            'approval_status'   => 'approved',
            'director_comments' => 'Title is clear. Please expand description with speaker bio before next week.',
            'reviewed_by'       => $this->director->id,
        ]);

        // Public visitor can still see the live event
        $publicResponse = $this->get('/');
        $publicResponse->assertSee('Incubation Orientation');
    }

    public function test_admin_makes_corrections_to_published_event(): void
    {
        $event = Event::create([
            'title'            => 'Startup Demo Day 2026 - Typpo in Title',
            'slug'             => 'startup-demo-day-2026',
            'category'         => 'Demo Day',
            'status'           => 'upcoming',
            'approval_status'  => 'approved',
            'event_date'       => '2026-11-05',
            'venue'            => 'Innovation Center',
            'enable_view_link' => true,
        ]);

        // Administrator corrects typo and updates event
        $this->actingAs($this->admin, 'admin');

        $response = $this->put(route('admin.events.update', $event->id), [
            'title'            => 'Startup Demo Day 2026 - Corrected Title',
            'category'         => 'Demo Day',
            'status'           => 'upcoming',
            'event_date'       => '2026-11-05',
            'venue'            => 'Innovation Center',
        ]);
        $response->assertRedirect(route('admin.events.index'));

        $this->assertDatabaseHas('events', [
            'id'              => $event->id,
            'title'           => 'Startup Demo Day 2026 - Corrected Title',
            'approval_status' => 'approved',
        ]);
    }

    public function test_director_cannot_delete_event(): void
    {
        $event = Event::create([
            'title'            => 'Important Protected Summit',
            'slug'             => 'important-protected-summit',
            'category'         => 'Summit',
            'status'           => 'upcoming',
            'approval_status'  => 'approved',
            'event_date'       => '2026-11-15',
            'venue'            => 'Auditorium',
            'enable_view_link' => true,
        ]);

        // Director cannot delete event
        $this->actingAs($this->director, 'admin');
        $response = $this->delete(route('admin.events.destroy', $event->id));
        $response->assertRedirect();
        $this->assertDatabaseHas('events', ['id' => $event->id]);

        // Admin has governance authority to delete
        $this->actingAs($this->admin, 'admin');
        $adminDeleteResponse = $this->delete(route('admin.events.destroy', $event->id));
        $adminDeleteResponse->assertRedirect(route('admin.events.index'));
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_director_reviews_inquiry_and_admin_approves_it(): void
    {
        $inquiry = Inquiry::create([
            'full_name'    => 'Juan Dela Cruz',
            'organization' => 'BioTech Ventures',
            'email'        => 'juan@biotech.ph',
            'phone'        => '09171234567',
            'category'     => 'Patent & IP Filing',
            'subject'      => 'Request for Patent Guidance',
            'message'      => 'We are looking for patent assessment on a novel biomedical device.',
            'status'       => 'pending',
        ]);

        // Director reviews inquiry
        $this->actingAs($this->director, 'admin');
        $response = $this->post(route('admin.inquiries.review', $inquiry->id), [
            'director_comments' => 'High commercialization value. Endorse to IP consultant.',
            'review_decision'   => 'reviewed',
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id'                => $inquiry->id,
            'status'            => 'pending',
            'review_status'     => 'reviewed',
            'director_comments' => 'High commercialization value. Endorse to IP consultant.',
            'reviewed_by'       => $this->director->id,
        ]);

        // Admin approves inquiry
        $this->actingAs($this->admin, 'admin');
        $response = $this->post(route('admin.inquiries.approve', $inquiry->id));
        $response->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id'          => $inquiry->id,
            'status'      => 'approved',
            'approved_by' => $this->admin->id,
        ]);
    }

    public function test_director_requesting_revision_does_not_change_inquiry_status(): void
    {
        $inquiry = Inquiry::create([
            'full_name'   => 'Revision Case',
            'affiliation' => 'Some Org',
            'email'       => 'revision@test.ph',
            'subject'     => 'Revision test',
            'message'     => 'Message body.',
            'status'      => 'pending',
        ]);

        $this->actingAs($this->director, 'admin');
        $this->post(route('admin.inquiries.review', $inquiry->id), [
            'director_comments' => 'Please clarify the requested visit schedule.',
            'review_decision'   => 'needs_revision',
        ])->assertRedirect();

        // The verdict is recorded separately; the inquiry is still waiting for the Admin
        $this->assertDatabaseHas('inquiries', [
            'id'                => $inquiry->id,
            'status'            => 'pending',
            'review_status'     => 'needs_revision',
            'director_comments' => 'Please clarify the requested visit schedule.',
            'reviewed_by'       => $this->director->id,
        ]);
    }

    public function test_admin_can_still_approve_inquiry_flagged_for_revision(): void
    {
        Mail::fake();

        $inquiry = Inquiry::create([
            'full_name'     => 'Flagged Case',
            'affiliation'   => 'Flag Org',
            'email'         => 'flagged@test.ph',
            'subject'       => 'Flagged test',
            'message'       => 'Message body.',
            'status'        => 'pending',
            'review_status' => 'needs_revision',
        ]);

        $this->actingAs($this->admin, 'admin');
        $this->post(route('admin.inquiries.approve', $inquiry->id))->assertRedirect();

        // The Admin's decision is saved and the Director's verdict stays on record
        $this->assertDatabaseHas('inquiries', [
            'id'            => $inquiry->id,
            'status'        => 'approved',
            'review_status' => 'needs_revision',
        ]);
        Mail::assertSent(InquiryApprovedMail::class);
    }

    public function test_director_can_comment_after_decision_without_changing_anything(): void
    {
        $inquiry = Inquiry::create([
            'full_name'         => 'Decided Case',
            'affiliation'       => 'Some Org',
            'email'             => 'decided@test.ph',
            'subject'           => 'Decided test',
            'message'           => 'Message body.',
            'status'            => 'approved',
            'review_status'     => 'needs_revision',
            'director_comments' => 'Original flag.',
        ]);

        $this->actingAs($this->director, 'admin');
        $this->post(route('admin.inquiries.review', $inquiry->id), [
            'director_comments' => 'Follow-up done, all clear.',
            'review_decision'   => 'reviewed',
        ])->assertRedirect();

        // The decision and the earlier flag stay as they were
        $this->assertDatabaseHas('inquiries', [
            'id'            => $inquiry->id,
            'status'        => 'approved',
            'review_status' => 'needs_revision',
        ]);

        // After a decision the new comment is added under the old one, with a date, never replacing it
        $comments = $inquiry->fresh()->director_comments;
        $this->assertStringStartsWith('Original flag.', $comments);
        $this->assertStringContainsString('Follow-up done, all clear.', $comments);
        $this->assertMatchesRegularExpression('/\[[A-Za-z]{3} \d{2}, \d{4} .+\] Follow-up done, all clear\./', $comments);
    }

    public function test_director_cannot_flag_a_decided_inquiry(): void
    {
        $inquiry = Inquiry::create([
            'full_name'         => 'Decided Case',
            'affiliation'       => 'Some Org',
            'email'             => 'decided2@test.ph',
            'subject'           => 'Decided test 2',
            'message'           => 'Message body.',
            'status'            => 'declined',
            'director_comments' => 'Old comment.',
        ]);

        $this->actingAs($this->director, 'admin');
        $this->post(route('admin.inquiries.review', $inquiry->id), [
            'director_comments' => 'Too late to flag.',
            'review_decision'   => 'needs_revision',
        ])->assertRedirect();

        $fresh = $inquiry->fresh();
        $this->assertNull($fresh->review_status);
        $this->assertEquals('Old comment.', $fresh->director_comments);
    }

    public function test_posting_a_comment_clears_the_follow_up_flag_while_pending(): void
    {
        $inquiry = Inquiry::create([
            'full_name'         => 'Flagged Case',
            'affiliation'       => 'Some Org',
            'email'             => 'flagged2@test.ph',
            'subject'           => 'Flag cleared test',
            'message'           => 'Message body.',
            'status'            => 'pending',
            'review_status'     => 'needs_revision',
            'director_comments' => 'Please confirm the schedule.',
        ]);

        $this->actingAs($this->director, 'admin');
        $this->post(route('admin.inquiries.review', $inquiry->id), [
            'director_comments' => 'Client confirmed the schedule.',
            'review_decision'   => 'reviewed',
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id'            => $inquiry->id,
            'status'        => 'pending',
            'review_status' => 'reviewed',
        ]);
    }

    public function test_director_review_requires_a_comment(): void
    {
        $inquiry = Inquiry::create([
            'full_name'   => 'No Comment Case',
            'affiliation' => 'Some Org',
            'email'       => 'nocomment@test.ph',
            'subject'     => 'Comment required test',
            'message'     => 'Message body.',
            'status'      => 'pending',
        ]);

        $this->actingAs($this->director, 'admin');
        $this->post(route('admin.inquiries.review', $inquiry->id), [
            'director_comments' => '',
            'review_decision'   => 'reviewed',
        ]);

        $this->assertNull($inquiry->fresh()->review_status);
    }

    public function test_only_director_can_submit_inquiry_review(): void
    {
        $inquiry = Inquiry::create([
            'full_name'   => 'Review Owner',
            'affiliation' => 'Some Org',
            'email'       => 'reviewowner@test.ph',
            'subject'     => 'Review permission test',
            'message'     => 'Message body.',
            'status'      => 'pending',
        ]);

        foreach ([$this->staff, $this->admin] as $user) {
            $this->actingAs($user, 'admin');
            $this->post(route('admin.inquiries.review', $inquiry->id), [
                'director_comments' => 'Not allowed.',
                'review_decision'   => 'reviewed',
            ])->assertRedirect();
        }

        $fresh = $inquiry->fresh();
        $this->assertNull($fresh->review_status);
        $this->assertNull($fresh->director_comments);
        $this->assertEquals('pending', $fresh->status);
    }

    public function test_staff_can_update_notes_but_not_status(): void
    {
        $inquiry = Inquiry::create([
            'full_name'      => 'Original Visitor',
            'affiliation'    => 'Old Startup Co',
            'email'          => 'original@startup.ph',
            'contact_number' => '09170000000',
            'inquiry_type'   => 'General Inquiry',
            'subject'        => 'Original Subject',
            'message'        => 'Original message inquiry.',
            'status'         => 'pending',
        ]);

        $this->actingAs($this->staff, 'admin');

        $response = $this->put(route('admin.inquiries.update', $inquiry->id), [
            'status'      => 'approved',
            'admin_notes' => 'Staff assigned coordinator and booked meeting room.',
        ]);

        $response->assertRedirect();

        // The note is saved together with its author, but only the Admin can change the status
        $this->assertDatabaseHas('inquiries', [
            'id'          => $inquiry->id,
            'full_name'   => 'Original Visitor',
            'email'       => 'original@startup.ph',
            'status'      => 'pending',
            'admin_notes' => 'Staff assigned coordinator and booked meeting room.',
            'notes_by'    => $this->staff->id,
        ]);
    }

    public function test_public_form_and_dashboard_deliver_each_decision_to_the_submitted_address(): void
    {
        $transport = Mail::mailer('array')->getSymfonyTransport();
        foreach (['approved', 'declined'] as $decision) {
            $email = "$decision@example.org";
            $id = $this->postJson('/inquiries', [
                'full_name' => 'Test Visitor', 'affiliation' => 'Test Organization', 'email' => $email,
                'inquiry_type' => 'Meeting', 'subject' => 'Campus visit', 'message' => 'Can we schedule a visit?',
            ])->assertOk()->json('inquiry_id');
            $this->assertDatabaseHas('inquiries', ['id' => $id, 'status' => 'not_requested']);
            Inquiry::whereKey($id)->update(['owner_id' => $this->staff->id, 'conversation_state' => 'staff_follow_up']);
            $this->actingAs($this->admin, 'admin')->put(route('admin.inquiries.update', $id), ['status' => $decision])
                ->assertSessionHas('success_message');
            $this->assertDatabaseHas('inquiries', ['id' => $id, 'status' => $decision]);
            $this->assertSame("Inquiry #$id $decision", $this->staff->unreadNotifications()
                ->where('data->item_id', $id)->where('data->type_label', 'Admin decision')->firstOrFail()->data['title']);
            $this->actingAs($this->staff, 'admin')->getJson(route('admin.notifications.unread-count', ['decisions' => 1]))
                ->assertJsonPath('count', $decision === 'approved' ? 1 : 2);
            $this->get(route('admin.dashboard'))->assertSee("Follow up on inquiry #$id");
            Inquiry::whereKey($id)->update(['conversation_state' => 'resolved']);
            $this->get(route('admin.dashboard'))->assertSee("View inquiry #$id")->assertDontSee("Follow up on inquiry #$id");
            $this->assertStringNotContainsString("Follow up on inquiry #$id", $this->getJson(
                route('admin.notifications.unread-count', ['decisions' => 1, 'dashboard' => 1])
            )->assertOk()->json('followUps'));
            $messages = $transport->messages()->map(fn ($sent) => $sent->getOriginalMessage())
                ->filter(fn ($message) => $message->getTo()[0]->getAddress() === $email)->values();
            $this->assertCount(2, $messages);
            $this->assertSame("UP Cebu TTBDO received your inquiry #$id", $messages[0]->getSubject());
            $this->assertStringContainsString($decision === 'approved' ? 'Approved' : 'Regarding your inquiry', $messages[1]->getSubject());
            $this->assertStringContainsString('Campus visit', $messages[1]->getHtmlBody());
        }
    }

    public function test_resolved_conversation_transfers_in_both_directions_independently_of_admin_decision(): void
    {
        $record = Inquiry::create(['full_name' => 'Visitor', 'email' => 'visitor@example.org', 'subject' => 'Room booking',
            'message' => 'Book a room', 'affiliation' => 'Campus']);
        $record->forceFill(['owner_id' => $this->admin->id, 'conversation_state' => 'resolved'])->save();
        $url = route('admin.conversation.coordinate', $record);
        $this->actingAs($this->director, 'admin')->post($url, ['operation' => 'request'])->assertForbidden();
        $this->actingAs($this->admin, 'admin')->post($url, ['operation' => 'transfer', 'recipient' => $this->staff->id,
            'previous_owner' => $this->admin->id])->assertSessionHas('success_message');
        $this->assertSame(1, $this->staff->unreadNotifications()->count());
        $this->actingAs($this->staff, 'admin')->post($url, ['operation' => 'request'])->assertSessionHas('success_message');
        $this->post($url, ['operation' => 'request'])->assertSessionHas('error_message');
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
        $this->post($url, ['operation' => 'transfer', 'recipient' => $this->director->id,
            'previous_owner' => $this->staff->id])->assertSessionHasErrors('recipient');
        $this->post($url, ['operation' => 'transfer', 'recipient' => $this->admin->id,
            'previous_owner' => $this->staff->id])->assertSessionHas('success_message');
        $this->assertDatabaseHas('inquiries', ['id' => $record->id, 'owner_id' => $this->admin->id,
            'conversation_state' => 'resolved', 'status' => 'requested']);
        $this->get(route('admin.conversation.show', $record))->assertSee('Awaiting Admin decision');
    }

    public function test_schedule_change_preserves_booking_until_admin_decides(): void
    {
        $transport = Mail::mailer('array');
        \Illuminate\Support\Facades\DB::table('mail_senders')->insert(['id' => 1, 'email' => 'office@gmail.com',
            'password' => \Illuminate\Support\Facades\Crypt::encryptString('test')]);
        Mail::shouldReceive('build')->times(2)->andReturn($transport);
        $record = Inquiry::create(['full_name' => 'Visitor', 'email' => 'visitor@example.org', 'subject' => 'Consultation',
            'message' => 'Please reschedule', 'affiliation' => 'Campus', 'status' => 'approved']);
        $record->forceFill(['owner_id' => $this->staff->id])->save();
        $url = route('admin.conversation.schedule', $record);
        $original = now()->addWeek()->format('Y-m-d') . 'T10:00';
        $new = substr($original, 0, 11) . '14:00';
        $day = substr($original, 0, 10);
        $record->update(['preferred_date' => $day]);
        $this->actingAs($this->staff, 'admin')->get(route('admin.conversation.show', $record))
            ->assertSee('name="original_date" value="' . $day . '"', false)
            ->assertSee('name="proposed_date" value="' . $day . '"', false)
            ->assertSee('name="original_time" value=""', false);
        $last = 0;
        foreach (['decline', 'approve'] as $decision) {
            $form = ['operation' => 'request', 'last_change' => $last, 'original_date' => $day, 'original_time' => '10:00', 'proposed_date' => $day, 'proposed_time' => '14:00'];
            $this->actingAs($this->staff, 'admin')->post($url, $form)->assertSessionHas('success_message');
            $this->post($url, $form)->assertSessionHas('error_message');
            $last = \Illuminate\Support\Facades\DB::table('inquiry_schedule_changes')->max('id');
            $form = ['operation' => $decision, 'last_change' => $last];
            $this->post($url, $form)->assertForbidden();
            $this->actingAs($this->admin, 'admin')->post($url, $form)->assertSessionHas('success_message');
            $this->post($url, $form)->assertSessionHas('error_message');
            $this->assertSame('approved', $record->fresh()->status);
            $this->get(route('admin.conversation.show', $record))->assertOk()->assertSee('value="' .
                ($decision === 'approve' ? '14:00' : '10:00') . '"', false);
        }
    }

    public function test_booking_format_change_keeps_confirmed_terms_visible_to_staff_and_admin(): void
    {
        $transport = Mail::mailer('array');
        \Illuminate\Support\Facades\DB::table('mail_senders')->insert(['id' => 1, 'email' => 'office@gmail.com',
            'password' => \Illuminate\Support\Facades\Crypt::encryptString('test')]);
        Mail::shouldReceive('build')->times(1)->andReturn($transport);
        $record = Inquiry::create(['full_name' => 'Visitor', 'email' => 'visitor@example.org', 'subject' => 'Consultation',
            'message' => 'Can we meet online?', 'affiliation' => 'Campus', 'status' => 'approved']);
        $record->forceFill(['owner_id' => $this->staff->id])->save();
        $url = route('admin.conversation.schedule', $record);
        $this->actingAs($this->staff, 'admin')->post($url, ['operation' => 'request', 'kind' => 'format',
            'last_change' => 0, 'original_terms' => 'In person', 'proposed_terms' => 'Video call'])->assertSessionHas('success_message');
        $notice = $transport->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('visitor@example.org', $notice->getTo()[0]->getAddress());
        $this->assertStringContainsString('Currently confirmed: In person', $notice->getTextBody());
        $this->assertStringContainsString('Requested change: Video call', $notice->getTextBody());
        $this->assertDatabaseHas('inquiry_messages', ['inquiry_id' => $record->id, 'delivery' => 'sent']);
        $this->get(route('admin.dashboard'))->assertSee('Change awaiting Admin approval')->assertSee('Video call');
        $this->actingAs($this->admin, 'admin')->get(route('admin.inquiries.index', ['status' => 'pending']))
            ->assertSee('Change awaiting Admin approval')->assertSee('In person')->assertSee('Video call');
        $noticeId = $this->admin->unreadNotifications()->sole()->id;
        $this->get(route('admin.conversation.show', $record))->assertSee('Approve proposed change')
            ->assertViewHas('reviewNoticeIds', [$noticeId]);
        $this->get(route('admin.dashboard'))->assertSee("Review change for inquiry #$record->id")
            ->assertSee('In person')->assertSee('Video call');
        $this->assertStringContainsString('Still confirmed: In person. Requested: Video call.', $this->admin->unreadNotifications()->firstOrFail()->data['message']);
        $this->postJson(route('admin.notifications.read', $noticeId))->assertOk();
        $this->assertSame('pending', $record->latestChange->status);
        $this->get(route('admin.dashboard'))->assertSee("Review change for inquiry #$record->id");
        $this->post($url, ['operation' => 'decline', 'last_change' => $record->latestChange->id])->assertSessionHas('success_message');
        $this->assertSame('approved', $record->fresh()->status);
        $this->get(route('admin.dashboard'))->assertDontSee('Booking changes awaiting your decision');
        $this->get(route('admin.conversation.show', $record))->assertSee('Change declined')->assertSee('In person');
    }

    public function test_legacy_pending_stays_in_queue_until_admin_reviews_it(): void
    {
        $record = Inquiry::create(['full_name' => 'Visitor', 'email' => 'visitor@example.org', 'subject' => 'Prototype booking',
            'message' => 'Can I book?', 'affiliation' => 'Campus', 'status' => 'pending']);
        $url = route('admin.conversation.coordinate', $record);
        $this->actingAs($this->staff, 'admin')->post($url, ['operation' => 'clear_legacy'])->assertForbidden();
        $this->assertTrue(Inquiry::pending()->whereKey($record->id)->exists());
        $this->actingAs($this->admin, 'admin')->get(route('admin.inquiries.index', ['status' => 'legacy']))->assertSee('Prototype booking');
        $this->post($url, ['operation' => 'clear_legacy'])->assertSessionHas('success_message');
        $this->assertFalse(Inquiry::pending()->whereKey($record->id)->exists());
        $this->post($url, ['operation' => 'request'])->assertSessionHas('success_message');
        $this->assertTrue(Inquiry::pending()->whereKey($record->id)->exists());
    }

    public function test_only_admin_can_approve_and_decline_inquiries(): void
    {
        Mail::fake();

        $inquiry = Inquiry::create([
            'full_name'      => 'Test Applicant',
            'affiliation'    => 'Applicant Org',
            'email'          => 'applicant@test.ph',
            'subject'        => 'Applicant Request',
            'message'        => 'Applicant content message.',
            'status'         => 'pending',
        ]);

        // Staff and Director cannot approve or decline
        foreach ([$this->staff, $this->director] as $user) {
            $this->actingAs($user, 'admin');
            $this->post(route('admin.inquiries.approve', $inquiry->id))->assertRedirect();
            $this->post(route('admin.inquiries.decline', $inquiry->id))->assertRedirect();
        }
        $this->assertDatabaseHas('inquiries', [
            'id'     => $inquiry->id,
            'status' => 'pending',
        ]);
        Mail::assertNothingSent();

        // Admin approves
        $this->actingAs($this->admin, 'admin');
        $approveRes = $this->post(route('admin.inquiries.approve', $inquiry->id));
        $approveRes->assertRedirect();
        $this->assertDatabaseHas('inquiries', [
            'id'     => $inquiry->id,
            'status' => 'approved',
        ]);
        Mail::assertSent(InquiryApprovedMail::class, function ($mail) {
            return $mail->hasTo('applicant@test.ph') && $mail->organizationName === 'Applicant Org';
        });

        // Admin declines
        $declineRes = $this->post(route('admin.inquiries.decline', $inquiry->id));
        $declineRes->assertRedirect();
        $this->assertDatabaseHas('inquiries', [
            'id'     => $inquiry->id,
            'status' => 'declined',
        ]);
        Mail::assertSent(InquiryDeclinedMail::class, function ($mail) {
            return $mail->hasTo('applicant@test.ph') && $mail->organizationName === 'Applicant Org';
        });
    }

    public function test_only_staff_can_delete_staff_note(): void
    {
        $inquiry = Inquiry::create([
            'full_name'         => 'Note Owner',
            'affiliation'       => 'Some Org',
            'email'             => 'owner@test.ph',
            'subject'           => 'Notes test',
            'message'           => 'Message body.',
            'status'            => 'pending',
            'admin_notes'       => 'Staff note to remove.',
            'notes_by'          => $this->staff->id,
            'notes_at'          => now(),
            'director_comments' => 'Director feedback to keep.',
            'reviewed_by'       => $this->director->id,
        ]);

        // Director and Admin cannot delete the Staff note
        foreach ([$this->director, $this->admin] as $user) {
            $this->actingAs($user, 'admin');
            $this->delete(route('admin.inquiries.staff-note.destroy', $inquiry->id))->assertRedirect();
        }
        $this->assertEquals('Staff note to remove.', $inquiry->fresh()->admin_notes);

        // Staff can
        $this->actingAs($this->staff, 'admin');
        $this->delete(route('admin.inquiries.staff-note.destroy', $inquiry->id))->assertRedirect();

        $fresh = $inquiry->fresh();
        $this->assertNull($fresh->admin_notes);
        $this->assertNull($fresh->notes_by);
        $this->assertNull($fresh->notes_at);
        $this->assertEquals('Director feedback to keep.', $fresh->director_comments);
    }

    public function test_only_director_can_delete_director_feedback(): void
    {
        $inquiry = Inquiry::create([
            'full_name'         => 'Feedback Owner',
            'affiliation'       => 'Some Org',
            'email'             => 'feedback@test.ph',
            'subject'           => 'Feedback test',
            'message'           => 'Message body.',
            'status'            => 'pending',
            'review_status'     => 'reviewed',
            'admin_notes'       => 'Staff note to keep.',
            'notes_by'          => $this->staff->id,
            'notes_at'          => now(),
            'director_comments' => 'Director feedback to remove.',
            'reviewed_by'       => $this->director->id,
        ]);

        // Staff and Admin cannot delete the Director feedback
        foreach ([$this->staff, $this->admin] as $user) {
            $this->actingAs($user, 'admin');
            $this->delete(route('admin.inquiries.director-comment.destroy', $inquiry->id))->assertRedirect();
        }
        $this->assertEquals('Director feedback to remove.', $inquiry->fresh()->director_comments);

        // Director can
        $this->actingAs($this->director, 'admin');
        $this->delete(route('admin.inquiries.director-comment.destroy', $inquiry->id))->assertRedirect();

        $fresh = $inquiry->fresh();
        $this->assertNull($fresh->director_comments);
        $this->assertEquals('Staff note to keep.', $fresh->admin_notes);
    }

    public function test_approved_inquiry_sends_email_with_organization_name(): void
    {
        Mail::fake();

        $inquiry = Inquiry::create([
            'full_name'   => 'Elena Ramos',
            'affiliation' => 'Cebu Robotics Hub',
            'email'       => 'elena@robotics.ph',
            'subject'     => 'Lab Facility Booking Request',
            'message'     => 'We would like to book the maker space for 3 days.',
            'status'      => 'pending',
        ]);

        $this->actingAs($this->admin, 'admin');

        $response = $this->put(route('admin.inquiries.update', $inquiry->id), [
            'status'      => 'approved',
        ]);

        $response->assertRedirect();

        Mail::assertSent(InquiryApprovedMail::class, function ($mail) use ($inquiry) {
            return $mail->hasTo('elena@robotics.ph') &&
                   $mail->organizationName === 'Cebu Robotics Hub' &&
                   $mail->inquiry->id === $inquiry->id;
        });

        Mail::assertNotSent(InquiryDeclinedMail::class);

        // Render and check content
        $mailable = new InquiryApprovedMail($inquiry);
        $mailable->assertSeeInHtml('Dear Elena Ramos,');
        $mailable->assertSeeInHtml('We have approved your request');
    }

    public function test_declined_inquiry_sends_empathetic_email_with_organization_name(): void
    {
        Mail::fake();

        $inquiry = Inquiry::create([
            'full_name'   => 'Mark Santos',
            'affiliation' => 'GreenTech Startups',
            'email'       => 'mark@greentech.ph',
            'subject'     => 'Solar Dryer Grant Partnership',
            'message'     => 'Seeking joint IP development grant.',
            'status'      => 'pending',
        ]);

        $this->actingAs($this->admin, 'admin');

        $response = $this->put(route('admin.inquiries.update', $inquiry->id), [
            'status'      => 'declined',
        ]);

        $response->assertRedirect();

        Mail::assertSent(InquiryDeclinedMail::class, function ($mail) use ($inquiry) {
            return $mail->hasTo('mark@greentech.ph') &&
                   $mail->organizationName === 'GreenTech Startups' &&
                   $mail->inquiry->id === $inquiry->id;
        });

        Mail::assertNotSent(InquiryApprovedMail::class);

        // Render and check empathetic content
        $mailable = new InquiryDeclinedMail($inquiry);
        $mailable->assertSeeInHtml('Dear Mark Santos,');
        $mailable->assertSeeInHtml('We understand the time, passion, and meticulous thought');
        $mailable->assertSeeInHtml('Please be assured that this outcome is by no means a reflection of the merit');
    }

    public function test_updating_notes_without_status_change_does_not_retrigger_email(): void
    {
        Mail::fake();

        $inquiry = Inquiry::create([
            'full_name'   => 'Already Approved Org Person',
            'affiliation' => 'Verified Innovations',
            'email'       => 'verified@innovations.ph',
            'subject'     => 'Incubation Query',
            'message'     => 'Details here',
            'status'      => 'approved',
        ]);

        $this->actingAs($this->staff, 'admin');

        $response = $this->put(route('admin.inquiries.update', $inquiry->id), [
            'status'      => 'approved',
            'admin_notes' => 'Just updating coordinator notes.',
        ]);

        $response->assertRedirect();
        Mail::assertNothingSent();
    }

    public function test_staff_can_view_director_feedback_and_notes_on_events_and_inquiries(): void
    {
        // 1. Event with director comments
        $event = Event::create([
            'title'             => 'IP Commercialization Summit',
            'slug'              => 'ip-commercialization-summit',
            'category'          => 'Summit',
            'status'            => 'upcoming',
            'approval_status'   => 'approved',
            'event_date'        => '2026-11-20',
            'venue'             => 'Auditorium Hall',
            'director_comments' => 'Please coordinate audio-visual crew ahead of time.',
            'reviewed_by'       => $this->director->id,
            'reviewed_at'       => now(),
        ]);

        $this->actingAs($this->staff, 'admin');

        $eventPage = $this->get(route('admin.events.index'));
        $eventPage->assertStatus(200);
        $eventPage->assertSee('Please coordinate audio-visual crew ahead of time.');
        $eventPage->assertSee('View Feedback');

        // 2. Inquiry with director comments and staff/admin notes
        $inquiry = Inquiry::create([
            'full_name'         => 'Test Inquirer',
            'affiliation'       => 'Test Org',
            'email'             => 'inquirer@test.ph',
            'subject'           => 'Technology Transfer Inquiry',
            'message'           => 'Proposal message.',
            'status'            => 'pending',
            'review_status'     => 'reviewed',
            'director_comments' => 'Director recommends faculty meeting.',
            'admin_notes'       => 'Staff has drafted response.',
            'reviewed_by'       => $this->director->id,
            'reviewed_at'       => now(),
        ]);

        $inquiryPage = $this->get(route('admin.inquiries.index'));
        $inquiryPage->assertStatus(200);
        $inquiryPage->assertSee('Director recommends faculty meeting.');
        $inquiryPage->assertSee('Staff has drafted response.');
        $inquiryPage->assertSee($this->director->full_name);
    }
}
