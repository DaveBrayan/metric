<?php

namespace App\Console\Commands;

use App\Models\MeasurementModule;
use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditProjectsAndModules extends Command
{
    protected $signature = 'metric:audit-data {--fix-empty-modules : Elimina módulos duplicados que tienen 0 mediciones reales y mantiene los que contienen datos}';
    protected $description = 'Audita inconsistencias proyecto-empresa y módulos duplicados por (project_id, key) sin eliminar mediciones reales.';

    public function handle(): int
    {
        $this->info('=== Auditoría de Proyectos, Clientes y Módulos Duplicados ===');

        // 1. Proyectos vs Empresas
        $projects = Project::with('company')->orderBy('id')->get();
        $orphanProjects = $projects->filter(fn ($p) => !$p->company);
        $this->line("Proyectos totales: {$projects->count()} | Sin empresa válida: {$orphanProjects->count()}");
        foreach ($orphanProjects as $p) {
            $this->warn("  [Proyecto #{$p->id}] '{$p->name}' ({$p->code}) tiene company_id={$p->company_id} inexistente.");
        }

        $mismatchNames = $projects->filter(function ($p) {
            if (!$p->company) return false;
            $comp = mb_strtolower(trim((string) $p->company->name));
            $razon = mb_strtolower(trim((string) ($p->razon_social ?? '')));
            return $razon !== '' && !str_contains($razon, $comp) && !str_contains($comp, $razon);
        });
        if ($mismatchNames->count() > 0) {
            $this->warn("Proyectos donde razón social difiere de la empresa asignada:");
            foreach ($mismatchNames as $p) {
                $this->line("  - Proyecto #{$p->id} '{$p->name}': Empresa='{$p->company->name}' vs Razón Social='{$p->razon_social}'");
            }
        }

        // 2. Módulos duplicados (project_id, key)
        $duplicates = MeasurementModule::query()
            ->select('project_id', 'key', DB::raw('COUNT(*) as total'))
            ->groupBy('project_id', 'key')
            ->having('total', '>', 1)
            ->get();

        if ($duplicates->isEmpty()) {
            $this->info('No se encontraron módulos duplicados por (project_id, key).');
        } else {
            $this->warn("Se detectaron {$duplicates->count()} grupos de módulos duplicados:");
            $removedCount = 0;

            foreach ($duplicates as $dup) {
                $project = $projects->firstWhere('id', $dup->project_id);
                $projectLabel = $project ? "{$project->name} ({$project->code})" : "Proyecto #{$dup->project_id}";
                $mods = MeasurementModule::where('project_id', $dup->project_id)
                    ->where('key', $dup->key)
                    ->orderBy('id')
                    ->get();

                $this->line("  * {$projectLabel} | key='{$dup->key}' ({$mods->count()} registros):");

                $withData = [];
                $empty = [];
                foreach ($mods as $m) {
                    $realCount = $m->actualMeasurementsCount();
                    $desc = $m->description ?: '(sin descripción)';
                    $this->line("      - Módulo #{$m->id}: '{$m->name}' | Mediciones reales={$realCount} | pts={$m->points_completed}/{$m->points_total} | Desc={$desc}");
                    if ($realCount > 0) {
                        $withData[] = $m;
                    } else {
                        $empty[] = $m;
                    }
                }

                if ($this->option('fix-empty-modules') && count($empty) > 0) {
                    // Conservar al menos un módulo si todos están vacíos
                    $toKeep = count($withData) > 0 ? null : array_shift($empty);
                    foreach ($empty as $emptyMod) {
                        $emptyMod->delete();
                        $removedCount++;
                        $this->info("        -> Eliminado duplicado vacío #{$emptyMod->id}");
                    }
                }
            }

            if ($this->option('fix-empty-modules')) {
                $this->info("Duplicados vacíos eliminados de forma segura: {$removedCount}");
            } else {
                $this->line('Sugerencia: ejecute `php artisan metric:audit-data --fix-empty-modules` para limpiar duplicados sin mediciones.');
            }
        }

        // 3. Sincronización de contadores y estados
        $synced = 0;
        MeasurementModule::all()->each(function (MeasurementModule $mod) use (&$synced) {
            $actual = $mod->actualMeasurementsCount();
            if ((int) $mod->points_completed !== $actual) {
                $mod->points_completed = $actual;
                $mod->save();
                $synced++;
            }
        });
        $projects->each(fn (Project $p) => $p->recalculateProgress());
        $this->info("Contadores sincronizados en módulos: {$synced}. Proyectos recalculados: {$projects->count()}.");

        return self::SUCCESS;
    }
}
