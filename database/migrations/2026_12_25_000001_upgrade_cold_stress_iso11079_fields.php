<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cold_stress_measurements')) {
            return;
        }

        Schema::table('cold_stress_measurements', function (Blueprint $table) {
            $cols = [
                'tr_c' => fn () => $table->decimal('tr_c', 8, 2)->nullable()->after('temp_c'),
                'tg_c' => fn () => $table->decimal('tg_c', 8, 2)->nullable()->after('tr_c'),
                'metabolismo_wm2' => fn () => $table->decimal('metabolismo_wm2', 8, 2)->nullable()->after('metabolismo'),
                'aislamiento_clo' => fn () => $table->decimal('aislamiento_clo', 6, 2)->nullable()->after('aislamiento'),
                'aclimatado' => fn () => $table->string('aclimatado', 30)->nullable()->after('aislamiento_clo'),
                'interior_exterior' => fn () => $table->string('interior_exterior', 30)->nullable()->after('aclimatado'),
                'ireq_min_clo' => fn () => $table->decimal('ireq_min_clo', 6, 2)->nullable()->after('tiempo_limite_exposicion'),
                'ireq_neu_clo' => fn () => $table->decimal('ireq_neu_clo', 6, 2)->nullable()->after('ireq_min_clo'),
                'ropa_resultante_clo' => fn () => $table->decimal('ropa_resultante_clo', 6, 2)->nullable()->after('ireq_neu_clo'),
                'ropa_req_min_clo' => fn () => $table->decimal('ropa_req_min_clo', 6, 2)->nullable()->after('ropa_resultante_clo'),
                'ropa_req_neu_clo' => fn () => $table->decimal('ropa_req_neu_clo', 6, 2)->nullable()->after('ropa_req_min_clo'),
                'dle_min_min' => fn () => $table->integer('dle_min_min')->nullable()->after('ropa_req_neu_clo'),
                'dle_neu_min' => fn () => $table->integer('dle_neu_min')->nullable()->after('dle_min_min'),
                'drec_min' => fn () => $table->integer('drec_min')->nullable()->after('dle_neu_min'),
                'riesgo_viento' => fn () => $table->string('riesgo_viento', 120)->nullable()->after('drec_min'),
                'riesgo_respiratorio' => fn () => $table->string('riesgo_respiratorio', 120)->nullable()->after('riesgo_viento'),
                'pa_kpa' => fn () => $table->decimal('pa_kpa', 8, 4)->nullable()->after('riesgo_respiratorio'),
                'hum_abs_gm3' => fn () => $table->decimal('hum_abs_gm3', 8, 2)->nullable()->after('pa_kpa'),
                'iso_accion' => fn () => $table->text('iso_accion')->nullable()->after('hum_abs_gm3'),
                'iso_avisos' => fn () => $table->json('iso_avisos')->nullable()->after('iso_accion'),
            ];

            foreach ($cols as $name => $def) {
                if (!Schema::hasColumn('cold_stress_measurements', $name)) {
                    $def();
                }
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('cold_stress_measurements')) {
            return;
        }
        $names = [
            'tr_c', 'tg_c', 'metabolismo_wm2', 'aislamiento_clo', 'aclimatado', 'interior_exterior',
            'ireq_min_clo', 'ireq_neu_clo', 'ropa_resultante_clo', 'ropa_req_min_clo', 'ropa_req_neu_clo',
            'dle_min_min', 'dle_neu_min', 'drec_min', 'riesgo_viento', 'riesgo_respiratorio',
            'pa_kpa', 'hum_abs_gm3', 'iso_accion', 'iso_avisos',
        ];
        Schema::table('cold_stress_measurements', function (Blueprint $table) use ($names) {
            foreach ($names as $n) {
                if (Schema::hasColumn('cold_stress_measurements', $n)) {
                    $table->dropColumn($n);
                }
            }
        });
    }
};
