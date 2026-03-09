<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Schedule extends Model
{
    use HasUuids;

    protected $fillable = [
        'provider_id',
        'date',
        'day_of_week',
        'start_time',
        'end_time',
        'slot_interval',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    public function breaks()
    {
        return $this->hasMany(ScheduleBreak::class);
    }
}
