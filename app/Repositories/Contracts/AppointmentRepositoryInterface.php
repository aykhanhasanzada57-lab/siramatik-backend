<?php

namespace App\Repositories\Contracts;

interface AppointmentRepositoryInterface
{
    public function createAppointment(array $data);

    public function getAppointmentsForDate(string $providerId, string $date);

    public function getProviderAppointments(string $providerId);

    public function isSlotAvailable(string $providerId, string $date, string $startTime, string $endTime): bool;
}
