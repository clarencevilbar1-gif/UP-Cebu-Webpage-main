<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Inquiry extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inquiries';

    protected $attributes = ['status' => 'not_requested'];

    public function handOffAfterDecision(Admin $decider): void
    {
        // A reservation ends with review, even when no Staff account exists.
        $this->setReservation(false);
        if ($this->owner?->isStaff()) {
            return;
        }

        $staff = Admin::where('role', 'staff')
            ->orderBy(self::query()->selectRaw('count(*)')->whereColumn('owner_id', 'admins.id')
                ->where('conversation_state', '!=', 'resolved'))
            ->orderBy('id')->first();
        $this->assignHandler($staff ?? $decider, $decider, 'Decision handoff');
    }

    public function ownershipEvents()
    {
        return DB::table('inquiry_ownership_events')->where('inquiry_id', $this->id)->latest('id');
    }

    public function setReservation(bool $reserved): void
    {
        $this->admin_reserved = $reserved;
        $this->admin_reserved_at = $reserved ? now() : null;
    }

    public function isReserved(): bool
    {
        return $this->admin_reserved && $this->owner?->isAdminRole();
    }

    public function takeoverHours(): int
    {
        return config($this->owner?->isAdminRole() ? 'inquiries.admin_takeover_hours' : 'inquiries.takeover_hours');
    }

    public function staffTakeoverAt(): ?\Illuminate\Support\Carbon
    {
        if ((!$this->owner?->isStaff() && !$this->owner?->isAdminRole()) || $this->isReserved() || $this->status === 'requested'
            || !in_array($this->conversation_state, ['needs_response', 'staff_follow_up'], true)
            || $this->latestChange?->status === 'pending') {
            return null;
        }
        if (DB::table('inquiry_messages')->where('inquiry_id', $this->id)->where('delivery', 'sending')->exists()) {
            return null;
        }
        // Older conversations predate the dedicated clock.
        $since = $this->attention_since ?? $this->getRawOriginal('updated_at');
        return \Illuminate\Support\Carbon::parse($since)->addHours($this->takeoverHours());
    }

    // Call with the inquiry locked. Read history stays with the previous handler.
    public function assignHandler(Admin $next, Admin $actor, string $action): void
    {
        $id = $next->id;
        if ($this->owner_id == $id) {
            return;
        }
        DB::table('inquiry_ownership_events')->insert([
            'inquiry_id' => $this->id, 'action' => $action, 'created_at' => now(),
            'actor_id' => $actor->id, 'actor_name' => $actor->full_name,
            'previous_id' => $this->owner_id, 'previous_name' => $this->owner?->full_name,
            'next_id' => $id, 'next_name' => $next->full_name,
        ]);
        if (!$this->owner_id) {
            // The claim ends shared triage. Keep the claimant's own read state.
            DB::table('notifications')->where('notifiable_type', (new Admin)->getMorphClass())
                ->where('notifiable_id', '!=', $id)->whereNull('read_at')
                ->where('data->type_label', 'Inquirer reply')->where('data->item_type', 'inquiry')
                ->where('data->item_id', $this->id)->update(['read_at' => now(), 'updated_at' => now()]);
        } else {
            $this->owner?->unreadNotifications()->where('data->type_label', 'Inquirer reply')
                ->where('data->item_id', $this->id)->update(['notifiable_id' => $id]);
        }
        $this->owner_id = $id;
        $this->setReservation(false);
        $this->attention_since = now();
        $this->unsetRelation('owner');
    }

    public function latestChange()
    {
        return $this->hasOne(BookingChange::class)->latestOfMany();
    }

    public function decisionLabel(): string
    {
        return match ($this->status) {
            'not_requested' => 'No decision requested',
            'requested' => 'Awaiting Admin decision',
            'pending' => 'Check if a decision is needed',
            default => ucfirst($this->status),
        };
    }

    protected $fillable = [
        'full_name',
        'email',
        'contact_number',
        'affiliation',
        'inquiry_type',
        'preferred_date',
        'subject',
        'message',
        'status',
        'admin_notes',
        'notes_by',
        'notes_at',
        'director_comments',
        'review_status',
        'reviewed_by',
        'approved_by',
        'reviewed_at',
        'approved_at',
        'responded_at',
        'ip_address',
        'submission_key',
    ];

    protected $hidden = ['submission_key', 'trash_version', 'reply_token'];

    public function owner()
    {
        return $this->belongsTo(Admin::class, 'owner_id');
    }

    protected $appends = [
        'response_turnaround',
        'time_since_moved',
        'visit_countdown',
    ];

    protected function casts(): array
    {
        return [
            'admin_reserved_at' => 'datetime',
            'preferred_date' => 'date',
            'notes_at'       => 'datetime',
            'reviewed_at'    => 'datetime',
            'approved_at'    => 'datetime',
            'responded_at'   => 'datetime',
        ];
    }

    /**
     * How many days before staff actioned in the approval/response of the booking.
     * Calculated strictly by days (if actioned right away/same day, renders 0 days).
     */
    public function getResponseTurnaroundAttribute(): array
    {
        $createdDate = ($this->created_at ?? now())->copy()->startOfDay();
        $actionTimestamp = $this->approved_at ?? $this->responded_at ?? $this->reviewed_at;

        if (!$actionTimestamp && !in_array($this->status, ['pending', 'requested', 'not_requested'], true) && $this->updated_at && $this->created_at && $this->updated_at->gt($this->created_at)) {
            $actionTimestamp = $this->updated_at;
        }

        if ($actionTimestamp) {
            $actionDate = $actionTimestamp->copy()->startOfDay();
            $days = (int) $createdDate->diffInDays($actionDate);
            $daysText = $days === 1 ? '1 day' : "{$days} days";

            return [
                'responded' => true,
                'days'      => $days,
                'short'     => "Last actioned: {$daysText}",
                'label'     => "Staff actioned approval in {$daysText}",
                'badge'     => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            ];
        }

        // Still pending response
        $today = now()->startOfDay();
        $days = (int) $createdDate->diffInDays($today);
        $daysText = $days === 1 ? '1 day' : "{$days} days";

        return [
            'responded' => false,
            'days'      => $days,
            'short'     => "Pending: {$daysText}",
            'label'     => "Awaiting staff action ({$daysText})",
            'badge'     => $days >= 2 ? 'bg-red-50 text-red-800 border-red-300 font-semibold' : ($days === 1 ? 'bg-amber-50 text-amber-800 border-amber-300' : 'bg-blue-50 text-blue-800 border-blue-200'),
        ];
    }

    /**
     * How many days since the inquiry was moved or responded.
     * Calculated strictly by days (0 days if moved today).
     */
    public function getTimeSinceMovedAttribute(): array
    {
        $lastAction = $this->responded_at ?? $this->approved_at ?? $this->reviewed_at ?? $this->updated_at;

        if (!$this->responded_at && !$this->approved_at && !$this->reviewed_at && $this->updated_at && $this->created_at && $this->updated_at->equalTo($this->created_at)) {
            return [
                'has_moved' => false,
                'days'      => 0,
                'label'     => 'Unmoved (Pending action)',
                'short'     => 'Unmoved',
            ];
        }

        $ref = ($lastAction ?? now())->copy()->startOfDay();
        $days = (int) $ref->diffInDays(now()->startOfDay());
        $daysText = $days === 1 ? '1 day' : "{$days} days";

        if ($days === 0) {
            $label = "Moved today (0 days ago)";
            $short = "Moved today (0d)";
        } else {
            $label = "Moved {$daysText} ago";
            $short = "Moved {$days}d ago";
        }

        return [
            'has_moved' => true,
            'days'      => $days,
            'label'     => $label,
            'short'     => $short,
        ];
    }

    /**
     * Countdown monitoring for the requested visit/consultation date.
     */
    public function getVisitCountdownAttribute(): ?array
    {
        if (!$this->preferred_date) {
            return null;
        }

        $today = now()->startOfDay();
        $target = $this->preferred_date->copy()->startOfDay();
        $days = (int) $today->diffInDays($target, false);

        if ($days > 1) {
            return [
                'days'       => $days,
                'status'     => 'upcoming',
                'label'      => "In {$days} days",
                'subtext'    => "{$days} days left until requested visit",
                'badge'      => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'dot'        => 'bg-emerald-500',
            ];
        }

        if ($days === 1) {
            return [
                'days'       => 1,
                'status'     => 'tomorrow',
                'label'      => 'Tomorrow (1 day left)',
                'subtext'    => 'Visit is scheduled for tomorrow',
                'badge'      => 'bg-amber-100 text-amber-900 border-amber-300 font-semibold',
                'dot'        => 'bg-amber-500',
            ];
        }

        if ($days === 0) {
            return [
                'days'       => 0,
                'status'     => 'today',
                'label'      => 'Today! (Visit Day)',
                'subtext'    => 'Requested visit is today',
                'badge'      => 'bg-rose-100 text-rose-800 border-rose-400 font-bold',
                'dot'        => 'bg-rose-600 animate-pulse',
            ];
        }

        $passed = abs($days);
        if ($passed === 1) {
            return [
                'days'       => $days,
                'status'     => 'past',
                'label'      => 'Yesterday',
                'subtext'    => 'Visit date was yesterday',
                'badge'      => 'bg-gray-100 text-gray-700 border-gray-300',
                'dot'        => 'bg-gray-400',
            ];
        }

        return [
            'days'       => $days,
            'status'     => 'past',
            'label'      => "Passed ({$passed} days ago)",
            'subtext'    => "Visit date was {$passed} days ago",
            'badge'      => 'bg-gray-100 text-gray-600 border-gray-300',
            'dot'        => 'bg-gray-400',
        ];
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /**
     * The Staff member who wrote the internal staff note.
     */
    public function notesAuthor()
    {
        return $this->belongsTo(Admin::class, 'notes_by');
    }

    public static function dashboardDecisionsFor(Admin $user): array
    {
        $ownerId = $user->id;
        $columns = ['id', 'status', 'subject', 'full_name', 'conversation_state'];
        $decisionAlerts = $user->unreadNotifications()->where('data->type_label', 'Admin decision')->get();
        $requests = $user->isAdminRole()
            ? static::where('status', 'requested')->oldest('updated_at')->orderBy('id')->get($columns)
            : collect();
        $requestAlerts = $requests->isEmpty() ? collect() : $user->unreadNotifications()
            ->where('data->type_label', 'Decision requested')
            ->whereIn('data->item_id', $requests->modelKeys())
            ->get()->unique('data.item_id')->keyBy('data.item_id');
        return [
            'decisionRequests' => $requests,
            'requestAlerts' => $requestAlerts,
            'decisionUnread' => $decisionAlerts->count(),
            'decisionLinks' => $decisionAlerts->unique('data.item_id')->keyBy('data.item_id'),
            'pendingChanges' => $user->isAdminRole()
                ? static::with('latestChange')->where('status', 'approved')
                    ->whereHas('latestChange', fn ($change) => $change->where('status', 'pending'))
                    ->orderBy('updated_at')->orderBy('id')->get($columns)
                : collect(),
            'followUps' => static::decisionFollowUpsFor($ownerId)->with('latestChange')->get($columns),
            'recentDecisions' => static::with('latestChange')->where('owner_id', $ownerId)->whereIn('status', ['approved', 'declined'])
                ->where('conversation_state', '!=', 'staff_follow_up')
                ->latest('updated_at')->orderByDesc('id')->limit(5)->get($columns),
        ];
    }

    public function scopeDecisionFollowUpsFor($query, $ownerId)
    {
        return $query->where('owner_id', $ownerId)->whereIn('status', ['approved', 'declined'])
            ->where('conversation_state', 'staff_follow_up')
            ->orderByDesc('updated_at')->orderByDesc('id');
    }

    public function scopePending($query)
    {
        return $query->where(fn ($q) => $q->whereIn('status', ['pending', 'requested'])->orWhere(fn ($q) => $q->where('status', 'approved')->whereHas('latestChange', fn ($c) => $c->where('status', 'pending'))));
    }

    public function scopeFilterByStatus($query, $status)
    {
        // "Needs revision" is the Director's review verdict, not an inquiry status
        if ($status === 'needs_revision') {
            return $query->where('review_status', 'needs_revision');
        }

        if ($status && in_array($status, ['pending', 'approved', 'declined', 'resolved', 'archived'])) {
            return $query->where('status', $status);
        }
        return $query;
    }
}
