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

    public function test_staff_posts_event_and_it_is_immediately_visible_on_public_calendar(): void
    {
        $this->actingAs($this->staff, 'admin');

        $payload = [
            'title'            => 'Workshop on IP Protection',
            'summary'          => 'Workshop covering patent basics.',
            'category'         => 'Workshop',
            'status'           => 'upcoming',
            'event_date'       => '2026-10-15',
            'venue'            => 'Conference Hall 1',
            'venue_type'       => 'in-person',
            'enable_view_link' => 1,
        ];

        // 1. Staff creates event
        $response = $this->post(route('admin.events.store'), $payload);
        $response->assertRedirect(route('admin.events.index'));

        // Event is immediately approved & published
        $this->assertDatabaseHas('events', [
            'title'           => 'Workshop on IP Protection',
            'approval_status' => 'approved',
        ]);

        // 2. Immediately visible to public visitors without waiting for approval
        $publicResponse = $this->get('/');
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('Workshop on IP Protection');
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
        $mailable->assertSeeInHtml('Hello! Cebu Robotics Hub');
        $mailable->assertSeeInHtml('You are approved');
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
        $mailable->assertSeeInHtml('Hello! GreenTech Startups');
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