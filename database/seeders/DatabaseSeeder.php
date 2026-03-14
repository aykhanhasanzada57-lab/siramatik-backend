<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Provider;
use App\Models\ProviderSetting;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 0. Foreign key-ləri söndürürük ki, bütün cədvəlləri təmizləyə bilək
        Schema::disableForeignKeyConstraints();

        // 0. Bütün cədvəlləri təmizləyirik (Truncate)
        DB::table('appointments')->truncate();
        DB::table('schedule_breaks')->truncate();
        DB::table('schedules')->truncate();
        DB::table('provider_settings')->truncate();
        DB::table('providers')->truncate();
        DB::table('users')->truncate();

        // 0. Foreign key-ləri yenidən aktiv edirik
        Schema::enableForeignKeyConstraints();

        // 1. Aydın üçün User yaradırıq
        $user = User::create([
            'name' => 'Aydın Məmmədov',
            'email' => 'aydin@siramatik.com',
            'password' => bcrypt('Aydin1234@.')
        ]);

        // 2. Aydın üçün Provider (Bərbər) yaradırıq
        $provider = Provider::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $user->id,
            'full_name' => 'Aydın (Bərbər)',
            'email' => 'aydin@siramatik.com',
            'phone' => '+994701234567',
            'slug' => 'berber-aydin'
        ]);

        // 3. Provider Settings (Hazırkı tənzimləmələr)
        ProviderSetting::create([
            'provider_id' => $provider->id,
            'max_advance_days' => 2,
            'early_arrival_minutes' => 10
        ]);

        // İş günləri (schedules) və randevular boş qalır
    }
}
