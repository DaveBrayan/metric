<?php

use App\Models\Equipment;
use App\Models\Project;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Saneamiento idempotente de marcas reportadas en catálogo de equipos
        if (class_exists(Equipment::class)) {
            Equipment::where('model', 'LIKE', '%Lux Test Master%')->update(['brand' => 'LASERLINE']);
            Equipment::where('model', 'LIKE', '%AirflowTes%')->update(['brand' => 'LASERLINE']);
            Equipment::where('model', 'LIKE', '%SoundTestMaster%')->update(['brand' => 'LASERLINE']);
            Equipment::where('model', 'LIKE', '%BA16%')->update(['brand' => 'TROTEC']);
            Equipment::where('model', 'LIKE', '%SL400%')->update(['brand' => 'TROTEC']);
            Equipment::where('model', 'LIKE', '%TC100%')->update(['brand' => 'TROTEC']);
            Equipment::where('model', 'LIKE', '%PCE-174%')->update(['brand' => 'PCE Instruments']);
            Equipment::where('model', 'LIKE', '%AN100%')->update(['brand' => 'EXTECH']);
            Equipment::where(function ($q) {
                $q->where('model', 'LIKE', '%Itemp%')->orWhere('model', 'LIKE', '%Inlite%');
            })->update(['brand' => 'INLITE']);
        }

        // 2. Recalcular progreso y estados reales de todos los proyectos existentes
        if (class_exists(Project::class)) {
            Project::all()->each(function (Project $project) {
                $project->recalculateProgress();
            });
        }
    }

    public function down(): void
    {
        // No revertir saneamiento de catálogo ni recalculo de progreso
    }
};
