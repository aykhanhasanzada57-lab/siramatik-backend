<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ScheduleBreak extends Model
{
    use HasUuids;

    protected $fillable = [
        'schedule_id',
        'break_start',
        'break_end',
    ];

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }
}
