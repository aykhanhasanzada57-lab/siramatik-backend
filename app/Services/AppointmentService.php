<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Appointment;
use App\Repositories\Contracts\ProviderRepositoryInterface;
use App\Repositories\Contracts\AppointmentRepositoryInterface;
use Exception;

class AppointmentService
{
    protected $providerRepo;
    protected $appointmentRepo;

    public function __construct(
        ProviderRepositoryInterface $providerRepo,
        AppointmentRepositoryInterface $appointmentRepo
    ) {
        $this->providerRepo = $providerRepo;
        $this->appointmentRepo = $appointmentRepo;
    }

    /**
     * Create a new appointment after validating all rules.
     *
     * @param string $providerSlug
     * @param array $data (customer_name, customer_phone, date, time)
     * @param bool $isAdmin
     * @return Appointment
     * @throws Exception
     */
    public function bookAppointment(string $providerSlug, array $data, bool $isAdmin = false): Appointment
    {
        $provider = $this->providerRepo->findBySlug($providerSlug);

        $bookingDate = Carbon::parse($data['date']);

        // 1. Get Provider Schedule & Settings
        $schedule = $this->providerRepo->getProviderSchedule($provider->id, $data['date']);
        if (!$schedule) {
            throw new Exception("Provider does not work on this date.");
        }

        $settings = $this->providerRepo->getProviderSettings($provider->id);
        $maxAdvanceDays = $settings ? $settings->max_advance_days : 7;

        // 2. Validate max advance days
        if ($bookingDate->startOfDay()->diffInDays(Carbon::now()->startOfDay(), false) < -$maxAdvanceDays) {
            throw new Exception("Cannot book more than {$maxAdvanceDays} days in advance.");
        }

        // 3. Dynamic Early Arrival Check (Skip for Admin)
        $earlyArrivalMinutes = $settings ? (int) $settings->early_arrival_minutes : 20;
        $appointmentTime = Carbon::parse($data['date'] . ' ' . $data['time']);
        $mustArriveBy = $appointmentTime->copy()->subMinutes($earlyArrivalMinutes);

        if (!$isAdmin && $appointmentTime->isToday() && now()->gt($mustArriveBy)) {
            throw new Exception("Bu növbə üçün çox gecdir. Qaydaya görə {$earlyArrivalMinutes} dəqiqə əvvəl məkanda olmalısınız.");
        }

        // 4. Calculate slot end time based on schedule interval
        $startTime = Carbon::parse($data['date'] . ' ' . $data['time']);
        $endTime = $startTime->copy()->addMinutes($schedule->slot_interval);

        // 4. Concurrency check: Ensure slot is still available
        $isAvailable = $this->appointmentRepo->isSlotAvailable(
            $provider->id,
            $data['date'],
            $startTime->format('H:i:s'),
            $endTime->format('H:i:s')
        );

        if (!$isAvailable) {
            throw new Exception("This time slot is no longer available.");
        }

        // 5. Create Appointment
        return $this->appointmentRepo->createAppointment([
            'provider_id' => $provider->id,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'booking_date' => $data['date'],
            'start_time' => $startTime->format('H:i:s'),
            'end_time' => $endTime->format('H:i:s'),
            'status' => 'pending'
        ]);
    }
}
