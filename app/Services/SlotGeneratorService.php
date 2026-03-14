<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Schedule;
use App\Models\ProviderSetting;
use Illuminate\Database\Eloquent\Collection;

class SlotGeneratorService
{
    /**
     * Generate available time slots based on a schedule, breaks, and booked appointments.
     *
     * @param Schedule $schedule
     * @param Collection $bookedAppointments
     * @param ProviderSetting|null $setting
     * @param string $date (Y-m-d format)
     * @return array
     */
    public function generateSlots(Schedule $schedule, Collection $bookedAppointments, ?ProviderSetting $setting, string $date): array
    {
        $slots = [];
        $interval = (int) $schedule->slot_interval;

        // Parse date once
        $targetDate = Carbon::parse($date);
        $earlyArrivalMinutes = $setting ? (int) $setting->early_arrival_minutes : 0;

        // Parse start and end times
        $currentTime = Carbon::parse($date . ' ' . $schedule->start_time);
        $endTime = Carbon::parse($date . ' ' . $schedule->end_time);

        // Pre-parse breaks for this date
        $parsedBreaks = $schedule->breaks->map(function ($break) use ($date) {
            return [
                'start' => Carbon::parse($date . ' ' . $break->break_start),
                'end' => Carbon::parse($date . ' ' . $break->break_end),
            ];
        });

        // Pre-parse booked appointments
        $parsedBooked = $bookedAppointments->map(function ($apt) use ($date) {
            return [
                'start' => Carbon::parse($date . ' ' . $apt->start_time),
                'end' => Carbon::parse($date . ' ' . $apt->end_time),
            ];
        });

        $now = Carbon::now();
        $isToday = $targetDate->isToday();

        while ($currentTime->copy()->addMinutes($interval)->lte($endTime)) {
            $slotStart = $currentTime->copy();
            $slotEnd = $currentTime->copy()->addMinutes($interval);

            // A slot is "past" if the current time is beyond the "must arrive by" time
            // (e.g., if you must arrive 20 mins early, a 11:35 slot is past at 11:15)
            $mustArriveBy = $slotStart->copy()->subMinutes($earlyArrivalMinutes);
            $isPast = $isToday && ($slotStart->lt($now) || $now->gt($mustArriveBy));
            $isInBreak = false;

            // 1. Break Check
            foreach ($parsedBreaks as $break) {
                if ($slotStart->lt($break['end']) && $slotEnd->gt($break['start'])) {
                    $currentTime = $break['end']->copy();
                    $isInBreak = true;
                    break;
                }
            }

            if ($isInBreak)
                continue;

            // 2. Booking Check
            $isBooked = false;
            foreach ($parsedBooked as $apt) {
                if ($slotStart->lt($apt['end']) && $slotEnd->gt($apt['start'])) {
                    $isBooked = true;
                    break;
                }
            }

            $slots[] = [
                'time' => $slotStart->format('H:i'),
                'is_available' => !$isPast && !$isBooked,
                'status' => $isPast ? 'past' : ($isBooked ? 'booked' : 'available'),
            ];

            $currentTime->addMinutes($interval);
        }

        return $slots;
    }
}
