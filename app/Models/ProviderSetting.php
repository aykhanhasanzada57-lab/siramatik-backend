<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderSetting extends Model
{
    protected $primaryKey = 'provider_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'provider_id',
        'max_advance_days',
        'early_arrival_minutes',
    ];

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }
}
