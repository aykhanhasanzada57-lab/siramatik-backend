<?php

namespace App\Repositories\Eloquent;

use App\Models\Appointment;
use App\Repositories\Contracts\AppointmentRepositoryInterface;
use Illuminate\Support\Facades\DB;

class AppointmentRepository implements AppointmentRepositoryInterface
{
    public function createAppointment(array $data)
    {
        return Appointment::create($data);
    }

    public function getAppointmentsForDate(string $providerId, string $date)
    {
        return Appointment::where('provider_id', $providerId)
            ->where('booking_date', $date)
            ->whereIn('status', ['confirmed', 'pending'])
            ->get();
    }

    public function getProviderAppointments(string $providerId)
    {
        // Automatically cleanup and archive before fetching
        $this->archiveAndCleanup($providerId);

        return Appointment::where('provider_id', $providerId)
            ->where('status', '!=', 'archived')
            ->orderBy('booking_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->get();
    }

    public function isSlotAvailable(string $providerId, string $date, string $startTime, string $endTime): bool
    {
        // Check if there is any overlapping confirmed/pending appointment
        $overlapping = Appointment::where('provider_id', $providerId)
            ->where('booking_date', $date)
            ->whereIn('status', ['confirmed', 'pending'])
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
                });
            })
            ->exists();

        return !$overlapping;
    }

    public function deleteAppointment(string $id): bool
    {
        return (bool) Appointment::destroy($id);
    }

    public function archiveAndCleanup(string $providerId): void
    {
        $today = now()->toDateString();
        $cleanupDate = now()->subDays(35)->toDateString();

        // 1. Delete appointments older than 35 days
        Appointment::where('provider_id', $providerId)
            ->where('booking_date', '<', $cleanupDate)
            ->delete();

        // 2. Archive past appointments (before today) that are not already archived/cancelled
        Appointment::where('provider_id', $providerId)
            ->where('booking_date', '<', $today)
            ->whereNotIn('status', ['archived', 'cancelled'])
            ->update(['status' => 'archived']);
    }
}
