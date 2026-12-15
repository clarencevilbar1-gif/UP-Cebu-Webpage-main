<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Inquiry;
use App\Support\InquiryReplyStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Display a listing of system feedback and operational notifications.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        $filter = $request->query('filter', 'all');

        if (!in_array($filter, ['all', 'unread', 'event', 'inquiry', 'decisions', 'replies', 'read'], true)) {
            $filter = 'all';
        }
        $query = $user->notifications();

        if ($filter === 'replies') {
            $query->whereNull('read_at')->where('data->type_label', 'Inquirer reply');
        } elseif ($filter === 'decisions') {
            $query->whereNull('read_at')->where('data->type_label', 'Admin decision');
        } elseif ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        } elseif ($filter === 'event') {
            $query->where('data->item_type', 'event');
        } elseif ($filter === 'inquiry') {
            $query->where('data->item_type', 'inquiry');
        }

        $notifications = $query->orderByDesc('id')->paginate(12)->withQueryString();
        if ($notifications->currentPage() > $notifications->lastPage()) {
            return redirect($notifications->url($notifications->lastPage()));
        }

        $stats = [
            'total'          => $user->notifications()->count(),
            'unread'         => $user->unreadNotifications()->count(),
            'event_feedback' => $user->notifications()->where('data->item_type', 'event')->count(),
            'decisions' => $user->unreadNotifications()->where('data->type_label', 'Admin decision')->count(),
            'replies' => $user->unreadNotifications()->where('data->type_label', 'Inquirer reply')->count(),
            'inquiry_feedback' => $user->notifications()->where('data->item_type', 'inquiry')->count(),
        ];

        // Resolve only the specific incoming messages on this page, including older alerts.
        $replyIds = $notifications->getCollection()
            ->where('data.type_label', 'Inquirer reply')->pluck('data.message_id')->filter();
        $previews = [];
        $unclaimed = [];
        if ($user->canEdit() && $replyIds->isNotEmpty()) {
            $messages = DB::table('inquiry_messages as m')
                ->join('inquiries as i', 'i.id', '=', 'm.inquiry_id')->whereNull('i.deleted_at')
                ->whereIn('m.id', $replyIds)->where('m.direction', 'in')
                ->get(['m.id', 'm.inquiry_id', 'm.body', 'i.owner_id']);
            foreach ($messages as $message) {
                $previews[$message->inquiry_id][$message->id] = InquiryReplyStatus::preview($message->body);
                $unclaimed[$message->inquiry_id] = $message->owner_id === null;
            }
        }

        return view('admin.notifications.index', compact('notifications', 'filter', 'stats', 'previews', 'unclaimed'));
    }

    /**
     * Get JSON of unread count and latest notifications for dynamic header updates.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = Auth::guard('admin')->user();
        if (!$user) {
            return response()->json(['count' => 0, 'notifications' => []]);
        }

        if ($request->boolean('decisions')) {
            $payload = ['count' => $user->unreadNotifications()->where('data->type_label', 'Admin decision')->count()];
            $payload['totalUnread'] = $user->unreadNotifications()->count();
            $payload['unreadReplies'] = $user->unreadNotifications()->where('data->type_label', 'Inquirer reply')->count();
            if ($request->boolean('dashboard') && $user->canEdit()) {
                $decisions = \App\Models\Inquiry::dashboardDecisionsFor($user);
                $payload['followUps'] = view('partials.decision-follow-ups', $decisions)->render();
            }
            return response()->json($payload)->header('Cache-Control', 'no-store');
        }
        $unreadCount = $user->unreadNotifications()->count();
        $recent = $user->notifications()->take(7)->get()->map(function ($item) {
            $data = is_array($item->data) ? $item->data : (json_decode($item->data, true) ?? []);
            return [
                'id'               => $item->id,
                'title'            => $data['title'] ?? 'System Notification',
                'message'          => $data['message'] ?? '',
                'reviewer_name'    => $data['reviewer_name'] ?? 'System',
                'reviewer_role'    => $data['reviewer_role'] ?? 'admin',
                'item_type'        => $data['item_type'] ?? 'general',
                'item_title'       => $data['item_title'] ?? '',
                'action_url'       => $data['action_url'] ?? '#',
                'type_label'       => $data['type_label'] ?? 'Feedback',
                'is_read'          => $item->read_at !== null,
                'created_at_human' => $item->created_at?->diffForHumans() ?? 'Just now',
            ];
        });

        return response()->json([
            'count'         => $unreadCount,
            'notifications' => $recent,
        ]);
    }

    /**
     * Mark a specific notification as read.
     */
    public function open(string $id): RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        $notification = $user->notifications()->findOrFail($id);
        $data = $notification->data;
        $itemId = $data['item_id'] ?? null;
        $type = $data['item_type'] ?? '';
        $path = parse_url($data['action_url'] ?? '', PHP_URL_PATH);
        $notification->markAsRead();
        if ($type === 'inquiry' && $user->canEdit() && Inquiry::onlyTrashed()->whereKey($itemId)->exists()) {
            return redirect()->route('admin.inquiries.trash', ['id' => $itemId]);
        }
        if ($type === 'inquiry' && Inquiry::whereKey($itemId)->exists()) {
            // Earlier decision alerts linked to the summary modal instead of the thread.
            if ($user->canEdit() && ($path === "/admin/inquiries/$itemId/conversation"
                || ($data['type_label'] ?? '') === 'Decision requested')) {
                $thread = redirect()->route('admin.conversation.show', $itemId);
                return ($data['type_label'] ?? '') === 'Decision requested' && empty($data['booking_change_id'])
                    ? $thread->withFragment('decision-review') : $thread;
            }
            return redirect()->route('admin.inquiries.index', ['highlight_inquiry' => $itemId]);
        }
        if ($type === 'event' && Event::whereKey($itemId)->exists()) {
            return redirect()->route('admin.events.index', ['highlight_event' => $itemId, 'open_feedback' => 1]);
        }
        return back()->with('error_message', 'The linked record is no longer available.');
    }

    public function markAsRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        $notification = $user->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'count'   => $user->unreadNotifications()->count(),
                'unreadReplies' => $user->unreadNotifications()->where('data->type_label', 'Inquirer reply')->count(),
            ]);
        }

        return redirect()->back()->with('success_message', 'Notification marked as read.');
    }

    /**
     * Mark a specific notification as unread.
     */
    public function markAsUnread(Request $request, string $id): RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        $notification = $user->notifications()->where('id', $id)->firstOrFail();
        $notification->update(['read_at' => null]);

        return redirect()->back()->with('success_message', 'Notification marked as unread.');
    }

    /**
     * Mark all notifications as read for current user.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'count'   => $user->unreadNotifications()->count(),
                'unreadReplies' => $user->unreadNotifications()->where('data->type_label', 'Inquirer reply')->count(),
            ]);
        }

        return redirect()->back()->with('success_message', 'All notifications marked as read.');
    }

    /**
     * Delete a specific notification.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        $notification = $user->notifications()->where('id', $id)->firstOrFail();
        $notification->delete();

        return redirect()->back()->with('success_message', 'Notification removed.');
    }

    /**
     * Delete all read notifications for current user.
     */
    public function clearRead(Request $request): RedirectResponse
    {
        $user = Auth::guard('admin')->user();
        $user->readNotifications()->delete();

        return redirect()->back()->with('success_message', 'All read notifications have been cleared.');
    }
}
