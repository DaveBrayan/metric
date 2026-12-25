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

        $moduleModels = MeasurementModule::with(self::MEASUREMENT_RELATIONS)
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
            'records' => $records->count(),
            'records_30d' => $records->filter(fn ($r) => $r->created_at && $r->created_at->gte($now->copy()->subDays(30)))->count(),
        ];

        $compliance = $this->compliance($moduleModels);
        $equipment = $this->equipment($now->copy()->startOfDay());
        $activity = $this->monthlyActivity($records, $now);
        $risks = $this->risks($moduleModels);
        $alerts = $this->alerts($summary, $compliance, $risks, $equipment);

        $staff = Staff::all()->keyBy('id');
        $projects = $projectModels->map(fn ($p) => $this->projectCard($p, $staff, $now));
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

        $curve = $this->progressCurve($moduleModels, $now);

        return view('dashboard', compact(
            'curve',
            'projects', 'team', 'personnel', 'states', 'equipment',
            'companies', 'companyId', 'summary', 'compliance', 'activity', 'alerts', 'now'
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

    /** Puntos terminados acumulados al cierre de cada mes (sin contar excedentes de la meta). */
    private function progressCurve(Collection $modules, Carbon $now): array
    {
        $dates = $modules->flatMap(function ($module) {
            $records = collect(self::MEASUREMENT_RELATIONS)->flatMap(fn ($rel) => $module->$rel)
                ->pluck('created_at')->filter()->sort()->values();

            return $records->take($this->moduleProgress($module)['done']);
        });

        $points = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->startOfMonth()->subMonths($i);
            $end = $month->copy()->endOfMonth();
            $points[] = [
                'label' => ucfirst($month->locale('es')->isoFormat('MMM')),
                'full' => ucfirst($month->locale('es')->isoFormat('MMMM YYYY')),
                'value' => $dates->filter(fn ($d) => $d->lte($end))->count(),
            ];
        }

        // Coordenadas en porcentaje, con margen superior para las etiquetas
        $max = max(1, ...array_column($points, 'value'));
        foreach ($points as $i => &$point) {
            $point['x'] = round(($i + 0.5) / count($points) * 100, 2);
            $point['y'] = round(100 - $point['value'] / $max * 80, 2);
        }
        unset($point);

        $line = 'M ' . $points[0]['x'] . ' ' . $points[0]['y'];
        for ($i = 1; $i < count($points); $i++) {
            $a = $points[$i - 1];
            $b = $points[$i];
            $mid = round(($a['x'] + $b['x']) / 2, 2);
            $line .= " C $mid {$a['y']}, $mid {$b['y']}, {$b['x']} {$b['y']}";
        }

        return [
            'points' => $points,
            'line' => $line,
            'area' => $line . ' L ' . end($points)['x'] . ' 100 L ' . $points[0]['x'] . ' 100 Z',
        ];
    }

    private function staffIds(MeasurementModule $module): array
    {
        $ids = $module->field_staff_ids ?: [$module->field_staff_id];

        return array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
    }

    private function projectCard(Project $project, Collection $staff, Carbon $now): array
    {
        $modules = $project->modules->map(fn ($m) => $this->moduleProgress($m));
        $total = $modules->sum('total');
        $done = $modules->sum('done');
        $start = $project->start_date ? Carbon::parse($project->start_date) : null;

        return [
            'id' => $project->id,
            'name' => $project->name,
            'code' => $project->code,
            'client' => $project->company?->name ?? 'Sin empresa',
            'status' => $project->status,
            'manager' => $project->manager?->name ?? 'Sin asignar',
            'staff' => $project->modules->flatMap(fn ($m) => $this->staffIds($m))->unique()
                ->map(fn ($id) => $staff->get($id)?->full_name)->filter()->values()->all(),
            'modules' => $modules->count(),
            'modules_done' => $modules->where('state', 'done')->count(),
            'equipment' => $project->modules->pluck('equipment_id')->filter()->unique()->count(),
            'total' => $total,
            'done' => $done,
            'pct' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'start' => $start?->format('d/m/Y'),
            'days' => $start ? max(0, (int) $start->diffInDays($now)) : null,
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
                $rows[$id] ??= ['name' => $staff[$id]->full_name, 'position' => $staff[$id]->position, 'modules' => 0, 'modules_done' => 0, 'total' => 0, 'done' => 0];
                $rows[$id]['modules']++;
                $rows[$id]['modules_done'] += $progress['state'] === 'done' ? 1 : 0;
                $rows[$id]['total'] += $progress['total'];
                $rows[$id]['done'] += $progress['done'];
            }
        }

        return collect($rows)->map(fn ($r) => $r + ['pct' => $r['total'] > 0 ? (int) round($r['done'] / $r['total'] * 100) : 0])
            ->sortByDesc('modules')->values()->all();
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
            'pct' => $ok + $fail > 0 ? (int) round($ok / ($ok + $fail) * 100) : null,
        ];
    }

    private function risks(Collection $modules): array
    {
        $sources = [
            'Ergonomía REBA' => 'rebaMeasurements',
            'Ergonomía ROSA' => 'rosaMeasurements',
            'Carga de fuego (actividad)' => 'fireActivityMeasurements',
            'Carga de fuego (peso)' => 'fireWeightMeasurements',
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
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->startOfMonth()->subMonths($i);
            $months[] = [
                'label' => ucfirst($month->locale('es')->isoFormat('MMM')),
                'full' => ucfirst($month->locale('es')->isoFormat('MMMM YYYY')),
                'count' => (int) ($byMonth[$month->format('Y-m')] ?? 0),
            ];
        }

        return ['months' => $months, 'max' => max(1, ...array_column($months, 'count'))];
    }
}
