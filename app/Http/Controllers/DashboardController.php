<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Equipment;
use App\Models\MeasurementModule;
use App\Models\Project;
use App\Models\Staff;
use App\Services\SystemSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /** Relación de mediciones de cada tipo de módulo. */
    private const MEASUREMENT_RELATIONS = [
        'illuminationMeasurements', 'ventilationMeasurements', 'dosimetryMeasurements',
        'noiseMeasurements', 'ruidoAmbientalMeasurements', 'opacityMeasurements',
        'coldStressMeasurements', 'heatStressMeasurements', 'rebaMeasurements',
        'rosaMeasurements', 'fireActivityMeasurements', 'fireWeightMeasurements',
        'gasMeasurements', 'photographicInspections', 'particulasMeasurements',
        'particulasAmbientalesMeasurements', 'vibracionMeasurements',
        'contaminantesQuimicosMeasurements',
    ];

    public function index(Request $request)
    {
        $now = Carbon::now(SystemSetting::getTimezone());

        $companies = Company::orderBy('name')->get(['id', 'name']);
        $companyId = $companies->firstWhere('id', (int) $request->query('empresa'))?->id;

        $projectModels = Project::with(['company', 'manager', 'modules'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderByDesc('id')
            ->get();

        // Sincronizar totales de proyectos con sus módulos
        foreach ($projectModels as $project) {
            if ($project->modules->isNotEmpty()
                && ((int) $project->points_total !== (int) $project->modules->sum('points_total')
                    || (int) $project->points_completed !== (int) $project->modules->sum('points_completed'))) {
                $project->recalculateProgress();
            }
        }

        $moduleModels = MeasurementModule::with(array_merge(['project'], self::MEASUREMENT_RELATIONS))
            ->whereIn('project_id', $projectModels->pluck('id'))
            ->get();

        $modules = $moduleModels->map(fn ($m) => $this->moduleProgress($m));

        $records = $moduleModels->flatMap(
            fn ($m) => collect(self::MEASUREMENT_RELATIONS)->flatMap(fn ($rel) => $m->$rel)
        );

        $total = (int) $modules->sum('total');
        $done = (int) $modules->sum('done');

        $summary = [
            'total' => $total,
            'done' => $done,
            'pending' => max(0, $total - $done),
            'pct' => $total > 0 ? round($done / $total * 100, 1) : 0,
            'projects' => $projectModels->count(),
            'projects_done' => $projectModels->where('status', 'Completado')->count(),
            'modules' => $modules->count(),
            'modules_done' => $modules->where('state', 'done')->count(),
            'modules_active' => $modules->where('state', 'active')->count(),
            'records' => $records->count(),
            'records_30d' => $records->filter(fn ($r) => $r->created_at && $r->created_at->gte($now->copy()->subDays(30)))->count(),
        ];

        $compliance = $this->compliance($moduleModels);
        $equipment = $this->equipment($now->copy()->startOfDay());
        $activity = $this->monthlyActivity($records, $now);
        $risks = $this->risks($moduleModels);
        $riskSummary = $this->riskSummary($risks);
        $alerts = $this->alerts($summary, $compliance, $risks, $equipment);
        $moduleBreakdown = $this->moduleBreakdown($moduleModels);
        $recentActivity = $this->recentActivity($moduleModels, $now);

        $staff = Staff::all()->keyBy('id');
        $recentProjects = $moduleModels->filter(
            fn ($m) => collect(self::MEASUREMENT_RELATIONS)->contains(
                fn ($rel) => $m->$rel->contains(fn ($r) => $r->created_at && $r->created_at->gte($now->copy()->subDays(30)))
            )
        )->pluck('project_id')->unique();

        $projects = $projectModels->map(fn ($p) => $this->projectCard($p, $now, $recentProjects->contains($p->id)));
        $team = $this->team($moduleModels, $staff);
        $personnel = [
            'staff' => $staff->count(),
            'assigned' => count($team),
            'managers' => $projectModels->pluck('manager_id')->filter()->unique()->count(),
            'equipment_used' => $moduleModels->pluck('equipment_id')->filter()->unique()->count(),
        ];
        $states = [
            'done' => $summary['modules_done'],
            'active' => $modules->where('state', 'active')->count(),
            'idle' => $modules->where('state', 'idle')->count(),
        ];

        $chartData = [
            'monthly' => $activity['months'],
            'cumulative' => $activity['cumulative'],
            'complianceTotal' => [
                'ok' => $compliance['ok'],
                'fail' => $compliance['fail'],
                'pct' => $compliance['pct'],
            ],
            'complianceByModule' => $compliance['rows'],
            'equipment' => $equipment['counts'],
            'states' => $states,
            'risks' => $riskSummary,
            'moduleBreakdown' => $moduleBreakdown,
        ];

        return view('dashboard', compact(
            'projects', 'team', 'personnel', 'states', 'equipment',
            'companies', 'companyId', 'summary', 'compliance', 'activity',
            'riskSummary', 'alerts', 'moduleBreakdown', 'recentActivity',
            'chartData', 'now'
        ));
    }

    private function moduleProgress(MeasurementModule $module): array
    {
        $total = max(0, (int) $module->points_total);
        $done = max(0, (int) $module->points_completed);
        $done = $total > 0 ? min($done, $total) : $done;

        return [
            'total' => $total,
            'done' => $done,
            'state' => $total > 0 && $done >= $total ? 'done' : ($done > 0 ? 'active' : 'idle'),
        ];
    }

    private function staffIds(MeasurementModule $module): array
    {
        $ids = $module->field_staff_ids ?: [$module->field_staff_id];

        return array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
    }

    private function projectCard(Project $project, Carbon $now, bool $active): array
    {
        $modules = $project->modules->map(fn ($m) => $this->moduleProgress($m));
        $total = $modules->sum('total');
        $done = $modules->sum('done');
        $pct = $total > 0 ? (int) round($done / $total * 100) : 0;

        [$signal, $tone] = match (true) {
            $total > 0 && $done >= $total => ['Completado', 'good'],
            $project->end_date && Carbon::parse($project->end_date)->endOfDay()->lt($now) => ['Atrasado', 'bad'],
            !$active => ['Sin actividad', 'warn'],
            default => ['Al día', 'good'],
        };

        return [
            'id' => $project->id,
            'name' => $project->name,
            'client' => $project->company?->name ?? 'Sin empresa',
            'manager' => $project->manager?->name ?? 'Sin responsable',
            'modules' => $modules->count(),
            'modules_done' => $modules->where('state', 'done')->count(),
            'done' => $done,
            'total' => $total,
            'pct' => min(100, $pct),
            'signal' => $signal,
            'tone' => $tone,
            'start' => $project->start_date ? Carbon::parse($project->start_date)->format('d/m/Y') : null,
        ];
    }

    /** Carga y avance de cada técnico según los módulos que tiene asignados. */
    private function team(Collection $modules, Collection $staff): array
    {
        $rows = [];
        foreach ($modules as $module) {
            $progress = $this->moduleProgress($module);
            foreach ($this->staffIds($module) as $id) {
                if (!$staff->has($id)) {
                    continue;
                }
                $name = $staff[$id]->full_name ?: $staff[$id]->name;
                $parts = preg_split('/\s+/', trim((string) $name));
                $initials = strtoupper(substr($parts[0] ?? 'T', 0, 1) . substr($parts[1] ?? '', 0, 1));
                $rows[$id] ??= [
                    'name' => $name,
                    'initials' => $initials,
                    'position' => $staff[$id]->position ?: 'Técnico de Campo',
                    'modules' => 0,
                    'modules_done' => 0,
                    'total' => 0,
                    'done' => 0,
                ];
                $rows[$id]['modules']++;
                $rows[$id]['modules_done'] += $progress['state'] === 'done' ? 1 : 0;
                $rows[$id]['total'] += $progress['total'];
                $rows[$id]['done'] += $progress['done'];
            }
        }

        return collect($rows)->map(fn ($r) => $r + [
            'pct' => $r['total'] > 0 ? min(100, (int) round($r['done'] / $r['total'] * 100)) : 0,
        ])->sortByDesc('modules')->values()->all();
    }

    /** Solo lo que necesita una decisión; lo que está en cero no se muestra. */
    private function alerts(array $summary, array $compliance, array $risks, array $equipment): array
    {
        $high = collect($risks)->where('severity', 'bad');
        $counts = $equipment['counts'];
        $projects = route('projects.index');
        $equipments = route('equipment.index');

        $alerts = [
            ['bad', $compliance['fail'], 'Resultados fuera de norma', collect($compliance['rows'])->where('fail', '>', 0)->pluck('name')->implode(', '), $projects],
            ['bad', $high->sum('count'), 'Evaluaciones con riesgo alto', $high->pluck('name')->unique()->implode(', '), $projects],
            ['bad', $counts['vencido'], 'Equipos con calibración vencida', 'Recalibrar antes de usar en campo', $equipments],
            ['warn', $counts['por_vencer'], 'Calibraciones por vencer', 'En los próximos 30 días', $equipments],
            ['warn', $counts['sin_calibrar'], 'Equipos sin calibración registrada', 'De ' . $equipment['total'] . ' equipos en inventario', $equipments],
            ['warn', $summary['records_30d'] === 0 ? $summary['pending'] : 0, 'Puntos pendientes sin actividad', 'No hay mediciones en los últimos 30 días', $projects],
        ];

        return collect($alerts)
            ->filter(fn ($a) => $a[1] > 0)
            ->map(fn ($a) => array_combine(['severity', 'count', 'title', 'detail', 'url'], $a))
            ->values()
            ->all();
    }

    /** Resultados frente a norma, solo en los módulos que guardan un veredicto. */
    private function compliance(Collection $modules): array
    {
        $flag = fn ($r) => $r->is_compliant === null ? null : (bool) $r->is_compliant;
        $text = function ($r) {
            $v = strtoupper(trim((string) $r->cumple));

            return $v === '' ? null : in_array($v, ['SI', 'SÍ', 'CUMPLE', '1'], true);
        };

        $rules = [
            'Iluminación' => ['illuminationMeasurements', fn ($r) => $r->measured_lux === null || $r->required_lux === null ? null : (float) $r->measured_lux >= (float) $r->required_lux],
            'Ruido ocupacional' => ['noiseMeasurements', $text],
            'Dosimetría' => ['dosimetryMeasurements', $text],
            'Ruido ambiental' => ['ruidoAmbientalMeasurements', $flag],
            'Ventilación' => ['ventilationMeasurements', $text],
            'Estrés por calor' => ['heatStressMeasurements', $flag],
            'Estrés por frío' => ['coldStressMeasurements', $flag],
            'Opacidad' => ['opacityMeasurements', $flag],
        ];

        $rows = [];
        foreach ($rules as $name => [$relation, $evaluate]) {
            $results = $modules->flatMap(fn ($m) => $m->$relation)
                ->map($evaluate)
                ->filter(fn ($v) => $v !== null);
            if ($results->isEmpty()) {
                continue;
            }
            $ok = $results->filter()->count();
            $rows[] = ['name' => $name, 'ok' => $ok, 'fail' => $results->count() - $ok];
        }

        $ok = array_sum(array_column($rows, 'ok'));
        $fail = array_sum(array_column($rows, 'fail'));

        return [
            'rows' => collect($rows)->sortByDesc('fail')->values()->all(),
            'ok' => $ok,
            'fail' => $fail,
            'pct' => $ok + $fail > 0 ? round($ok / ($ok + $fail) * 100, 1) : null,
        ];
    }

    private function risks(Collection $modules): array
    {
        $sources = [
            'Ergonomía REBA' => 'rebaMeasurements',
            'Ergonomía ROSA' => 'rosaMeasurements',
            'Carga de fuego' => 'fireWeightMeasurements',
            'Carga de fuego (hist.)' => 'fireActivityMeasurements',
        ];

        $rows = [];
        foreach ($sources as $name => $relation) {
            foreach ($modules->flatMap(fn ($m) => $m->$relation)->whereNotNull('risk_level')->countBy('risk_level') as $level => $count) {
                $key = mb_strtolower((string) $level);
                $severity = str_contains($key, 'alto') ? 'bad' : (str_contains($key, 'medio') ? 'warn' : 'good');
                $rows[] = ['name' => $name, 'level' => $level, 'count' => $count, 'severity' => $severity];
            }
        }

        return collect($rows)->sortBy(fn ($r) => ['bad' => 0, 'warn' => 1, 'good' => 2][$r['severity']])->values()->all();
    }

    private function riskSummary(array $risks): array
    {
        $out = ['alto' => 0, 'medio' => 0, 'bajo' => 0];
        foreach ($risks as $r) {
            if ($r['severity'] === 'bad') {
                $out['alto'] += $r['count'];
            } elseif ($r['severity'] === 'warn') {
                $out['medio'] += $r['count'];
            } else {
                $out['bajo'] += $r['count'];
            }
        }
        return $out;
    }

    private function moduleBreakdown(Collection $modules): array
    {
        $map = [
            'Iluminación' => ['illuminationMeasurements', '#f59e0b'],
            'Ventilación' => ['ventilationMeasurements', '#06b6d4'],
            'Ruido ocup.' => ['noiseMeasurements', '#3b82f6'],
            'Dosimetría' => ['dosimetryMeasurements', '#6366f1'],
            'Ruido amb.' => ['ruidoAmbientalMeasurements', '#0ea5e9'],
            'Calor (TGBH)' => ['heatStressMeasurements', '#ef4444'],
            'Frío (IREQ)' => ['coldStressMeasurements', '#0284c7'],
            'Ergonomía REBA' => ['rebaMeasurements', '#8b5cf6'],
            'Ergonomía ROSA' => ['rosaMeasurements', '#ec4899'],
            'Carga de Fuego' => ['fireWeightMeasurements', '#ea580c'],
            'Opacidad' => ['opacityMeasurements', '#64748b'],
            'Gases' => ['gasMeasurements', '#10b981'],
            'Partículas' => ['particulasMeasurements', '#14b8a6'],
            'Vibraciones' => ['vibracionMeasurements', '#a855f7'],
            'Químicos' => ['contaminantesQuimicosMeasurements', '#0d9488'],
            'Insp. Foto' => ['photographicInspections', '#0284c7'],
        ];

        $rows = [];
        foreach ($map as $label => [$rel, $color]) {
            $count = $modules->sum(fn ($m) => $m->$rel->count());
            if ($rel === 'fireWeightMeasurements') {
                $count += $modules->sum(fn ($m) => $m->fireActivityMeasurements->count());
            }
            if ($count > 0) {
                $rows[] = ['label' => $label, 'count' => $count, 'color' => $color];
            }
        }

        return collect($rows)->sortByDesc('count')->values()->take(8)->all();
    }

    private function recentActivity(Collection $modules, Carbon $now): array
    {
        $relColors = [
            'illuminationMeasurements' => ['Iluminación', '#f59e0b'],
            'ventilationMeasurements' => ['Ventilación', '#06b6d4'],
            'dosimetryMeasurements' => ['Dosimetría', '#6366f1'],
            'noiseMeasurements' => ['Ruido ocup.', '#3b82f6'],
            'ruidoAmbientalMeasurements' => ['Ruido amb.', '#0ea5e9'],
            'opacityMeasurements' => ['Opacidad', '#64748b'],
            'coldStressMeasurements' => ['Estrés frío', '#0284c7'],
            'heatStressMeasurements' => ['Estrés calor', '#ef4444'],
            'rebaMeasurements' => ['REBA', '#8b5cf6'],
            'rosaMeasurements' => ['ROSA', '#ec4899'],
            'fireActivityMeasurements' => ['Carga fuego', '#ea580c'],
            'fireWeightMeasurements' => ['Carga fuego', '#ea580c'],
            'gasMeasurements' => ['Gases', '#10b981'],
            'photographicInspections' => ['Insp. foto', '#0284c7'],
            'particulasMeasurements' => ['Partículas', '#14b8a6'],
            'particulasAmbientalesMeasurements' => ['Part. amb.', '#0891b2'],
            'vibracionMeasurements' => ['Vibración', '#a855f7'],
            'contaminantesQuimicosMeasurements' => ['Químicos', '#0d9488'],
        ];

        $feed = collect();
        foreach ($modules as $mod) {
            foreach (self::MEASUREMENT_RELATIONS as $rel) {
                [$label, $color] = $relColors[$rel] ?? [$mod->name, '#0ea5e9'];
                foreach ($mod->$rel as $rec) {
                    if (!$rec->created_at) {
                        continue;
                    }
                    $pointTitle = $rec->sector_name
                        ?? $rec->puesto_trabajo
                        ?? $rec->workstation
                        ?? $rec->area
                        ?? $rec->measurement_point
                        ?? ('Registro #' . $rec->id);
                    $feed->push([
                        'module' => $label,
                        'color' => $color,
                        'title' => (string) $pointTitle,
                        'project' => $mod->project?->name ?? 'Proyecto',
                        'time' => $rec->created_at->copy()->setTimezone($now->timezone),
                        'ago' => $rec->created_at->copy()->locale('es')->diffForHumans($now),
                        'url' => route('modules.index', ['project_id' => $mod->project_id]),
                    ]);
                }
            }
        }

        return $feed->sortByDesc('time')->take(7)->values()->all();
    }

    private function equipment(Carbon $today): array
    {
        $counts = ['vigente' => 0, 'por_vencer' => 0, 'vencido' => 0, 'sin_calibrar' => 0];

        $items = Equipment::get();
        foreach ($items as $eq) {
            $counts[$eq->evaluateCalibration($today)['status']]++;
        }

        return [
            'total' => $items->count(),
            'counts' => $counts,
        ];
    }

    private function monthlyActivity(Collection $records, Carbon $now): array
    {
        $byMonth = $records->filter(fn ($r) => $r->created_at)->countBy(fn ($r) => $r->created_at->format('Y-m'));

        $months = [];
        $cumulative = [];
        $running = 0;
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->startOfMonth()->subMonths($i);
            $count = (int) ($byMonth[$month->format('Y-m')] ?? 0);
            $running += $count;
            $months[] = [
                'label' => ucfirst($month->locale('es')->isoFormat('MMM')),
                'full' => ucfirst($month->locale('es')->isoFormat('MMMM YYYY')),
                'count' => $count,
            ];
            $cumulative[] = $running;
        }

        return [
            'months' => $months,
            'cumulative' => $cumulative,
            'max' => max(1, ...array_column($months, 'count')),
        ];
    }
}
