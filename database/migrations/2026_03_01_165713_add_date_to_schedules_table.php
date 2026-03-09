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
        Schema::table('schedules', function (Blueprint $table) {
            $table->date('date')->nullable()->after('provider_id');
            $table->tinyInteger('day_of_week')->nullable()->change();

            // Unique index to prevent duplicate recurring or date-specific schedules
            $table->unique(['provider_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropUnique(['provider_id', 'date']);
            $table->dropColumn('date');
            $table->tinyInteger('day_of_week')->nullable(false)->change();
        });
    }
};
