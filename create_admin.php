<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Provider;
use App\Models\ProviderSetting;
use App\Models\Schedule;
use Illuminate\Support\Facades\DB;

DB::beginTransaction();
try {
    // 1. Create User (Aydın)
    $user = User::updateOrCreate(
        ['email' => 'aydin@siramatik.com'],
        ['name' => 'Aydın', 'password' => bcrypt('Aydin1234@.')]
    );

    // 2. Create Provider (Bərbər Aydın)
    $provider = Provider::updateOrCreate(
        ['slug' => 'berber-aydin'],
        [
            'user_id' => $user->id,
            'full_name' => 'Bərbər Aydın',
            'email' => 'aydin@siramatik.com',
            'phone' => '0550000000',
        ]
    );

    // 3. Create Settings
    ProviderSetting::updateOrCreate(
        ['provider_id' => $provider->id],
        [
            'max_advance_days' => 7,
            'early_arrival_minutes' => 10,
        ]
    );

    // 4. No default schedule creation (Provider will set it up manually)


    DB::commit();
    echo "Uğurlu! 'Aydın' istifadəçisi və ona bağlı 'berber-aydin' profili yaradıldı.\n";
    echo "Login: aydin@siramatik.com\n";
    echo "Parol: Aydin1234@.\n";

} catch (\Exception $e) {
    DB::rollBack();
    echo "Xəta baş verdi: " . $e->getMessage() . "\n";
}
