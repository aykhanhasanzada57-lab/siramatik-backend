<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface ProviderRepositoryInterface
{
    public function findBySlug(string $slug);

    public function getProviderSchedule(string $providerId, string $date);

    public function getProviderSettings(string $providerId);
}
