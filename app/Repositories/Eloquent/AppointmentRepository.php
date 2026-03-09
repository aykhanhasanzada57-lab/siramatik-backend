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
        return Appointment::where('provider_id', $providerId)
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
                // Starts within existing appointment
                $query->whereBetween('start_time', [$startTime, $endTime])
                    // Ends within existing appointment
                    ->orWhereBetween('end_time', [$startTime, $endTime])
                    // Completely engulfs existing appointment
                    ->orWhere(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<=', $startTime)
                        ->where('end_time', '>=', $endTime);
                });
            })
            ->exists();

        return !$overlapping;
    }
}
