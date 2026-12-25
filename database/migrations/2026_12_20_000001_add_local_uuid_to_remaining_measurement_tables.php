<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'illumination_measurements',
        'heat_stress_measurements',
        'reba_measurements',
        'rosa_measurements',
        'opacity_measurements',
        'photographic_inspections',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'local_uuid')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('local_uuid', 100)->nullable()->index()->after('id');
                    $table->index(['module_id', 'local_uuid']);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'local_uuid')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $indexName = $tableName . '_module_id_local_uuid_index';
                    try {
                        $table->dropIndex($indexName);
                    } catch (\Throwable $e) {
                    }
                    $table->dropColumn('local_uuid');
                });
            }
        }
    }
};
