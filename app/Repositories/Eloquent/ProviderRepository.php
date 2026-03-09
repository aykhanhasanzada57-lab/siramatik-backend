<?php

namespace App\Repositories\Eloquent;

use App\Models\Provider;
use App\Models\Schedule;
use App\Models\ProviderSetting;
use App\Repositories\Contracts\ProviderRepositoryInterface;

class ProviderRepository implements ProviderRepositoryInterface
{
    public function findBySlug(string $slug)
    {
        return Provider::where('slug', $slug)->firstOrFail();
    }

    public function getProviderSchedule(string $providerId, string $date)
    {
        $dayOfWeek = \Carbon\Carbon::parse($date)->dayOfWeekIso;

        // 1. Check for specific date override
        $override = Schedule::with('breaks')
            ->where('provider_id', $providerId)
            ->where('date', $date)
            ->first();

        if ($override)
            return $override;

        // 2. Otherwise return recurring weekly schedule
        return Schedule::with('breaks')
            ->where('provider_id', $providerId)
            ->where('day_of_week', $dayOfWeek)
            ->whereNull('date')
            ->where('is_active', true)
            ->first();
    }

    public function getProviderSettings(string $providerId)
    {
        return ProviderSetting::where('provider_id', $providerId)->first();
    }
}
