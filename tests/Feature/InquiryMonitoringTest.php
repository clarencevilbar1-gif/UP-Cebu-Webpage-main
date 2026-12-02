<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Event;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_inquiry_calculates_waiting_hours_and_turnaround(): void
    {
        $inquiry = Inquiry::create([
            'full_name'      => 'Dr. Jose Rizal',
            'email'          => 'jrizal@up.edu.ph',
            'contact_number' => '09171234567',
            'affiliation'    => 'College of Science',
            'inquiry_type'   => 'University Visit',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'subject'        => 'Faculty Benchmarking Visit',
            'message'        => 'We would like to visit the TTBDO facility with 20 faculty members.',
            'status'         => 'pending',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // 1. Verify pending days (submitted today = 0 days)
        $turnaround = $inquiry->response_turnaround;
        $this->assertFalse($turnaround['responded']);
        $this->assertEquals(0, $turnaround['days']);
        $this->assertEquals('Pending: 0 days', $turnaround['short']);

        // 2. Verify visit countdown monitoring
        $countdown = $inquiry->visit_countdown;
        $this->assertNotNull($countdown);
        $this->assertEquals(3, $countdown['days']);
        $this->assertEquals('In 3 days', $countdown['label']);
        $this->assertEquals('upcoming', $countdown['status']);

        // 3. Admin responds right away on the same day -> renders 0 days
        $admin = Admin::create([
            'username'  => 'admin_test',
            'email'     => 'admin_test@gmail.com',
            'password'  => \Illuminate\Support\Facades\Hash::make('password'),
            'full_name' => 'Admin Officer',
            'role'      => 'admin',
        ]);

        $this->actingAs($admin, 'admin')->put(route('admin.inquiries.update', $inquiry->id), [
            'status'         => 'approved',
            'admin_notes'    => 'Approved and scheduled conference room.',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
        ]);

        $inquiry->refresh();
        $this->assertEquals('approved', $inquiry->status);
        $this->assertNotNull($inquiry->responded_at);

        $newTurnaround = $inquiry->response_turnaround;
        $this->assertTrue($newTurnaround['responded']);
        $this->assertEquals(0, $newTurnaround['days']);
        $this->assertEquals('Last actioned: 0 days', $newTurnaround['short']);
        $this->assertStringContainsString('0 days', $newTurnaround['label']);

        $moved = $inquiry->time_since_moved;
        $this->assertTrue($moved['has_moved']);
        $this->assertEquals(0, $moved['days']);
        $this->assertStringContainsString('0 days', $moved['label']);

        // 4. If submitted 2 days earlier and actioned today -> renders 2 days
        $olderInquiry = Inquiry::create([
            'full_name'      => 'Prof. Plaridel',
            'email'          => 'plaridel@up.edu.ph',
            'affiliation'    => 'Research Team',
            'inquiry_type'   => 'Meeting',
            'subject'        => 'IP Consultation',
            'message'        => 'Patent discussion.',
            'status'         => 'approved',
            'approved_at'    => now(),
            'responded_at'   => now(),
        ]);
        $olderInquiry->created_at = now()->subDays(2);
        $olderInquiry->saveQuietly();
        $olderInquiry->refresh();

        $olderTurnaround = $olderInquiry->response_turnaround;
        $this->assertEquals(2, $olderTurnaround['days']);
        $this->assertEquals('Last actioned: 2 days', $olderTurnaround['short']);
    }

    public function test_event_countdown_monitoring_calculates_days_left(): void
    {
        $upcomingVisit = Event::create([
            'title'           => 'WVSU Student Tour & Visit',
            'slug'            => 'wvsu-student-tour-visit',
            'category'        => 'University Visit',
            'event_date'      => now()->addDays(2)->format('Y-m-d'),
            'start_time'      => '09:00 AM',
            'end_time'        => '12:00 PM',
            'venue'           => 'UP Cebu TTBDO Hub',
            'venue_type'      => 'in-person',
            'summary'         => 'Visit of student delegates.',
            'status'          => 'upcoming',
            'approval_status' => 'approved',
        ]);

        $countdown = $upcomingVisit->countdown;
        $this->assertNotNull($countdown);
        $this->assertEquals(2, $countdown['days']);
        $this->assertEquals('In 2 days', $countdown['label']);
        $this->assertEquals('upcoming', $countdown['status']);
    }

    public function test_public_booking_modal_submits_preferred_visit_date(): void
    {
        $response = $this->post(route('inquiries.store'), [
            'full_name'      => 'Maria Clara',
            'email'          => 'mclara@agency.gov.ph',
            'contact_number' => '09181234567',
            'affiliation'    => 'Regional Innovation Center',
            'inquiry_type'   => 'Meeting',
            'preferred_date' => now()->addDays(5)->format('Y-m-d'),
            'subject'        => 'Consultation on Incubation Facility',
            'message'        => 'Inquiring regarding our incubation space requirements.',
        ]);

        $saved = Inquiry::where('email', 'mclara@agency.gov.ph')->first();
        $this->assertNotNull($saved);
        $this->assertEquals(now()->addDays(5)->format('Y-m-d'), $saved->preferred_date->format('Y-m-d'));
    }
}
