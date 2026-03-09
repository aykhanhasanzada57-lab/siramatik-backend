<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Provider;
use App\Models\Schedule;
use App\Models\ScheduleBreak;
use App\Models\ProviderSetting;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create a User for login
        $user = \App\Models\User::factory()->create([
            'name' => 'Aydın Məmmədov',
            'email' => 'aydin@siramatik.com',
            'password' => bcrypt('Aydin1234@.')
        ]);

        // 2. Create a Provider linked to the user
        $doc = Provider::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $user->id,
            'full_name' => 'Aydın (Bərbər)',
            'email' => 'aydin@siramatik.com',
            'phone' => '+994701234567',
            'slug' => 'berber-aydin'
        ]);

        // Add Provider Settings (e.g., max 7 days advance, 20 mins prior)
        ProviderSetting::create([
            'provider_id' => $doc->id,
            'max_advance_days' => 7,
            'early_arrival_minutes' => 20
        ]);

        // Create Schedules for Monday to Friday
        for ($day = 1; $day <= 5; $day++) {
            $schedule = Schedule::create([
                'id' => Str::uuid()->toString(),
                'provider_id' => $doc->id,
                'day_of_week' => $day,
                'start_time' => '10:00:00',
                'end_time' => '22:00:00',
                'slot_interval' => 40,
                'is_active' => true
            ]);

            // Add exactly one break to each work day (13:00 to 14:00)
            ScheduleBreak::create([
                'id' => Str::uuid()->toString(),
                'schedule_id' => $schedule->id,
                'break_start' => '13:00:00',
                'break_end' => '14:00:00'
            ]);
        }

        // Saturday Schedule (Short Day, 10:00 to 14:00, no breaks)
        Schedule::create([
            'id' => Str::uuid()->toString(),
            'provider_id' => $doc->id,
            'day_of_week' => 6,
            'start_time' => '10:00:00',
            'end_time' => '14:00:00',
            'slot_interval' => 40,
            'is_active' => true
        ]);

        // Sunday Schedule (Off day)
        Schedule::create([
            'id' => Str::uuid()->toString(),
            'provider_id' => $doc->id,
            'day_of_week' => 7,
            'start_time' => '10:00:00',
            'end_time' => '10:00:00', // Time doesn’t matter if inactive
            'slot_interval' => 40,
            'is_active' => false
        ]);
    }
}
