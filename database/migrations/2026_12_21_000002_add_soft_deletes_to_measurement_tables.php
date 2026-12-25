<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'illumination_measurements',
        'ventilation_measurements',
        'dosimetry_measurements',
        'ruido_ambiental_measurements',
        'noise_measurements',
        'opacity_measurements',
        'cold_stress_measurements',
        'heat_stress_measurements',
        'fire_activity_measurements',
        'fire_weight_measurements',
        'reba_measurements',
        'rosa_measurements',
        'gas_measurements',
        'photographic_inspections',
        'particulas_measurements',
        'particulas_ambientales_measurements',
        'vibracion_measurements',
        'contaminantes_quimicos_measurements',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
