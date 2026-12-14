<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $table = 'events';

    protected $fillable = [
        'title',
        'slug',
        'category',
        'badge_label',
        'event_date',
        'end_date',
        'start_time',
        'end_time',
        'venue',
        'venue_type',
        'summary',
        'image_url',
        'description',
        'registration_url',
        'is_featured',
        'status',
        'approval_status',
        'director_comments',
        'reviewed_by',
        'approved_by',
        'reviewed_at',
        'approved_at',
        'news_id',
        'enable_view_link',
    ];

    protected function casts(): array
    {
        return [
            'is_featured'      => 'boolean',
            'enable_view_link' => 'boolean',
            'event_date'       => 'date',
            'end_date'         => 'date',
            'reviewed_at'      => 'datetime',
            'approved_at'      => 'datetime',
            'news_id'          => 'integer',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /**
     * The optional related News article for this event.
     */
    public function relatedNews(): BelongsTo
    {
        return $this->belongsTo(News::class, 'news_id');
    }

    /**
     * Daily activity log entries for this event.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(EventLog::class)->orderBy('log_date', 'asc')->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    public function dailyDetails(): HasMany
    {
        return $this->logs();
    }

    public function getFormattedDateRangeAttribute(): string
    {
        if (!$this->event_date) {
            return '';
        }
        if (!$this->end_date || $this->event_date->isSameDay($this->end_date)) {
            return $this->event_date->format('F d, Y');
        }
        if ($this->event_date->format('Y-m') === $this->end_date->format('Y-m')) {
            return $this->event_date->format('F d') . '–' . $this->end_date->format('d, Y');
        }
        if ($this->event_date->format('Y') === $this->end_date->format('Y')) {
            return $this->event_date->format('F d') . ' – ' . $this->end_date->format('F d, Y');
        }
        return $this->event_date->format('F d, Y') . ' – ' . $this->end_date->format('F d, Y');
    }

    /**
     * Live monitoring countdown for scheduled activities, meetings, and visits.
     */
    public function getCountdownAttribute(): ?array
    {
        if (!$this->event_date) {
            return null;
        }

        $today = now()->startOfDay();
        $target = $this->event_date->copy()->startOfDay();
        $days = (int) $today->diffInDays($target, false);

        if ($days > 1) {
            return [
                'days'       => $days,
                'status'     => 'upcoming',
                'label'      => "In {$days} days",
                'subtext'    => "{$days} days left until scheduled event/visit",
                'badge'      => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'dot'        => 'bg-emerald-500',
            ];
        }

        if ($days === 1) {
            return [
                'days'       => 1,
                'status'     => 'tomorrow',
                'label'      => 'Tomorrow (1 day left)',
                'subtext'    => 'Event/visit is scheduled for tomorrow',
                'badge'      => 'bg-amber-100 text-amber-900 border-amber-300 font-semibold',
                'dot'        => 'bg-amber-500',
            ];
        }

        if ($days === 0) {
            return [
                'days'       => 0,
                'status'     => 'today',
                'label'      => 'Today! (Event / Visit Day)',
                'subtext'    => 'Happening today',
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
                'subtext'    => 'Event was yesterday',
                'badge'      => 'bg-gray-100 text-gray-700 border-gray-300',
                'dot'        => 'bg-gray-400',
            ];
        }

        return [
            'days'       => $days,
            'status'     => 'past',
            'label'      => "Passed ({$passed} days ago)",
            'subtext'    => "Event was {$passed} days ago",
            'badge'      => 'bg-gray-100 text-gray-600 border-gray-300',
            'dot'        => 'bg-gray-400',
        ];
    }

    public function getStartDateAttribute()
    {
        return $this->event_date;
    }

    public function getEnableViewDetailsAttribute(): bool
    {
        return (bool) $this->enable_view_link;
    }

    public function setEnableViewDetailsAttribute($value): void
    {
        $this->enable_view_link = (bool) $value;
    }

    public function getScheduleStatusAttribute(): string
    {
        if (in_array($this->status, ['cancelled', 'completed'], true)) {
            return $this->status;
        }

        $today = today();
        if ($this->event_date->gt($today)) {
            return 'upcoming';
        }

        return ($this->end_date ?? $this->event_date)->lt($today) ? 'past' : 'ongoing';
    }

    public function scopePublished($query)
    {
        return $query->where('approval_status', 'approved');
    }

    public function scopeWithScheduleStatus($query, string $status)
    {
        $today = today()->toDateString();

        return match ($status) {
            'cancelled', 'completed' => $query->where('status', $status),
            'upcoming' => $query->where('status', 'upcoming')->where('event_date', '>', $today),
            'ongoing' => $query->where('status', 'upcoming')->where('event_date', '<=', $today)
                ->whereRaw('COALESCE(end_date, event_date) >= ?', [$today]),
            'past' => $query->where('status', 'upcoming')->whereRaw('COALESCE(end_date, event_date) < ?', [$today]),
            default => $query,
        };
    }

    public function scopeUpcoming($query)
    {
        return $query->withScheduleStatus('upcoming');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
        if (empty($slug)) {
            $slug = 'event-' . time();
        }

        $original = $slug;
        $count = 1;

        while (static::where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$original}-{$count}";
            $count++;
        }

        return $slug;
    }
}

