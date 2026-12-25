<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fire_weight_measurements')) {
            Schema::table('fire_weight_measurements', function (Blueprint $table) {
                if (!Schema::hasColumn('fire_weight_measurements', 'items')) {
                    $table->json('items')->nullable()->after('materials');
                }
                if (!Schema::hasColumn('fire_weight_measurements', 'calculation_result')) {
                    $table->json('calculation_result')->nullable()->after('items');
                }
                if (!Schema::hasColumn('fire_weight_measurements', 'risk_nivel')) {
                    $table->unsignedTinyInteger('risk_nivel')->nullable()->after('risk_level');
                }
                if (!Schema::hasColumn('fire_weight_measurements', 'observations')) {
                    $table->text('observations')->nullable()->after('utm_northing');
                }
            });
        }

        if (Schema::hasTable('fire_activity_measurements')) {
            Schema::table('fire_activity_measurements', function (Blueprint $table) {
                if (!Schema::hasColumn('fire_activity_measurements', 'items')) {
                    $table->json('items')->nullable()->after('activities');
                }
                if (!Schema::hasColumn('fire_activity_measurements', 'calculation_result')) {
                    $table->json('calculation_result')->nullable()->after('items');
                }
                if (!Schema::hasColumn('fire_activity_measurements', 'risk_nivel')) {
                    $table->unsignedTinyInteger('risk_nivel')->nullable()->after('risk_level');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fire_weight_measurements')) {
            Schema::table('fire_weight_measurements', function (Blueprint $table) {
                foreach (['items', 'calculation_result', 'risk_nivel', 'observations'] as $col) {
                    if (Schema::hasColumn('fire_weight_measurements', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('fire_activity_measurements')) {
            Schema::table('fire_activity_measurements', function (Blueprint $table) {
                foreach (['items', 'calculation_result', 'risk_nivel'] as $col) {
                    if (Schema::hasColumn('fire_activity_measurements', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
