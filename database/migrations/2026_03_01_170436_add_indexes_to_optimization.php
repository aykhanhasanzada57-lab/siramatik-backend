<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['provider_id', 'booking_date', 'status'], 'idx_apt_provider_date_status');
            $table->index('booking_date');
            $table->index('status');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->index('day_of_week');
            // 'date' is already added in previous migration with unique constraint (index implicitly)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('idx_apt_provider_date_status');
            $table->dropIndex(['booking_date']);
            $table->dropIndex(['status']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex(['day_of_week']);
        });
    }
};
