<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Inquiry;
use App\Models\News;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $currentAdmin = Auth::guard('admin')->user();
        $decisions = Inquiry::dashboardDecisionsFor($currentAdmin);

        $totalNews = News::count();
        $totalEvents = Event::where('status', '!=', 'cancelled')->count();
        $totalInquiries = Inquiry::count();
        $pendingInquiries = Inquiry::pending()->count();

        // Workflow Metrics
        $pendingEventsCount = Event::where('approval_status', 'pending_approval')->count();
        $reviewedEventsCount = Event::where('approval_status', 'reviewed')->count();
        $rejectedEventsCount = Event::where('approval_status', 'rejected')->count();
        $pendingInquiriesCount = $pendingInquiries;
        $needsRevisionInquiriesCount = Inquiry::where('review_status', 'needs_revision')->count();

        $recentInquiries = Inquiry::with('latestChange')->latest()->take(5)->get();
        $recentNewsList = News::latest('published_date')->take(3)->get(['id', 'title', 'category', 'is_featured', 'published_date']);
        $upcomingEventsList = Event::published()->upcoming()->orderBy('event_date', 'asc')->take(3)->get(['id', 'title', 'event_date', 'venue', 'status', 'approval_status']);

        return view('admin.dashboard', compact(
            'currentAdmin',
            'decisions',
            'totalNews',
            'totalEvents',
            'totalInquiries',
            'pendingInquiries',
            'pendingEventsCount',
            'reviewedEventsCount',
            'rejectedEventsCount',
            'pendingInquiriesCount',
            'needsRevisionInquiriesCount',
            'recentInquiries',
            'recentNewsList',
            'upcomingEventsList'
        ));
    }
}
