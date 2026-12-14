<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BookingChange extends Model
{
    protected $table = 'inquiry_schedule_changes';

    public const KINDS = ['time' => 'Date or time', 'location' => 'Location', 'format' => 'Meeting format',
        'participants' => 'Participants', 'other' => 'Other booking terms'];

    public function terms(bool $proposed): string
    {
        if ($this->kind === 'time') {
            return Carbon::parse($proposed ? $this->proposed_slot : $this->original_slot)->format('M j, Y · g:i A') . ' PHT';
        }
        return $proposed ? $this->proposed_terms : $this->original_terms;
    }

    public function headline(): string
    {
        return match ($this->status) {
            'pending' => 'Change awaiting Admin approval',
            'approved' => 'Booking change approved',
            default => 'Change declined · original terms retained',
        };
    }
}
