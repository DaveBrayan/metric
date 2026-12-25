<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Equipment;
use App\Models\MeasurementModule;
use App\Models\Project;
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

        $projectModels = Project::with(['company', 'modules'])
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

        $modules = $moduleModels->map(fn ($m) => $this->moduleRow($m, $projectModels))
            ->sortBy([['pct', 'desc'], ['records', 'desc'], ['name', 'asc']])
            ->values();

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
            'modules_idle' => $modules->where('state', 'idle')->count(),
            'records' => $records->count(),
            'records_30d' => $records->filter(fn ($r) => $r->created_at && $r->created_at->gte($now->copy()->subDays(30)))->count(),
            'last_record' => $records->max('created_at'),
        ];

        $compliance = $this->compliance($moduleModels);
        $equipment = $this->equipment($now->copy()->startOfDay());
        $activity = $this->monthlyActivity($records, $now);
        $risks = $this->risks($moduleModels);
        $projects = $projectModels->map(fn ($p) => $this->projectRow($p, $now));

        return view('dashboard', compact(
            'companies', 'companyId', 'summary', 'modules', 'projects',
            'compliance', 'equipment', 'activity', 'risks', 'now'
        ));
    }

    private function moduleRow(MeasurementModule $module, Collection $projects): array
    {
        $total = max(0, (int) $module->points_total);
        $done = max(0, (int) $module->points_completed);
        $done = $total > 0 ? min($done, $total) : $done;
        $records = collect(self::MEASUREMENT_RELATIONS)->sum(fn ($rel) => $module->$rel->count());

        return [
            'name' => $module->name,
            'project' => $projects->firstWhere('id', $module->project_id)?->name,
            'project_id' => $module->project_id,
            'total' => $total,
            'done' => $done,
            'pct' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'records' => $records,
            'state' => $total > 0 && $done >= $total ? 'done' : ($done > 0 ? 'active' : 'idle'),
        ];
    }

    private function projectRow(Project $project, Carbon $now): array
    {
        $total = (int) $project->modules->sum('points_total');
        $done = (int) $project->modules->sum(
            fn ($m) => (int) $m->points_total > 0 ? min((int) $m->points_completed, (int) $m->points_total) : (int) $m->points_completed
        );
        $start = $project->start_date ? Carbon::parse($project->start_date) : null;

        return [
            'id' => $project->id,
            'name' => $project->name,
            'code' => $project->code,
            'client' => $project->company?->name ?? 'Sin empresa',
            'status' => $project->status,
            'total' => $total,
            'done' => $done,
            'pct' => $total > 0 ? (int) min(100, round($done / $total * 100)) : 0,
            'modules' => $project->modules->count(),
            'start' => $start?->format('d/m/Y'),
            'days' => $start ? max(0, (int) $start->diffInDays($now)) : null,
        ];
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
        $priority = ['vencido' => 0, 'por_vencer' => 1, 'sin_calibrar' => 2, 'vigente' => 3];

        $items = Equipment::orderBy('name')->get()->map(function ($eq) use ($today, &$counts) {
            $state = $eq->evaluateCalibration($today);
            $counts[$state['status']]++;

            return [
                'name' => $eq->name,
                'detail' => trim($eq->brand . ' ' . $eq->model),
                'status' => $state['status'],
                'label' => $state['label'],
                'next' => $state['next_date_formatted'],
            ];
        });

        return [
            'total' => $items->count(),
            'counts' => $counts,
            'items' => $items->sortBy(fn ($i) => $priority[$i['status']])->take(6)->values()->all(),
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
