<?php

namespace App\Http\Controllers;

use App\Models\ColdStressMeasurement;
use App\Models\Company;
use App\Models\DosimetryMeasurement;
use App\Models\Equipment;
use App\Models\GasMeasurement;
use App\Models\HeatStressMeasurement;
use App\Models\IlluminationMeasurement;
use App\Models\MeasurementModule;
use App\Models\NoiseMeasurement;
use App\Models\OpacityMeasurement;
use App\Models\ParticulasAmbientalesMeasurement;
use App\Models\ParticulasMeasurement;
use App\Models\Project;
use App\Models\RebaMeasurement;
use App\Models\RosaMeasurement;
use App\Models\RuidoAmbientalMeasurement;
use App\Models\VentilationMeasurement;
use App\Services\SystemSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $userName = $currentUser ? $currentUser->name : 'Usuario';
        $timezone = SystemSetting::getTimezone();
        $now = Carbon::now($timezone);
        $today = $now->copy()->startOfDay();
        $currentDate = $now->copy()->locale('es')->isoFormat('D [de] MMMM, YYYY');
        $currentPeriodLabel = ucfirst($now->copy()->locale('es')->isoFormat('MMMM YYYY')) . ' (Ciclo Activo)';

        // 1. Empresas desde BD
        $companiesFromDb = Company::orderBy('name')->get();
        $companiesList = [
            ['id' => 'all', 'name' => 'Todas las Empresas (' . $companiesFromDb->count() . ')'],
        ];
        foreach ($companiesFromDb as $comp) {
            $companiesList[] = [
                'id' => strtolower((string) $comp->code),
                'name' => $comp->name,
            ];
        }

        // 2. Proyectos y módulos reales
        $projectsModels = Project::with(['company', 'modules'])->orderBy('id', 'desc')->get();
        $modulesModels = MeasurementModule::with('equipment')->get();

        // Sincronizar totales en proyectos cuya meta o conteo aún esté en 0 teniendo módulos
        foreach ($projectsModels as $prj) {
            $modTotal = (int) $prj->modules->sum('points_total');
            $modCompleted = (int) $prj->modules->sum('points_completed');
            if ($prj->modules->isNotEmpty() && ((int) $prj->points_total !== $modTotal || (int) $prj->points_completed !== $modCompleted)) {
                $prj->recalculateProgress();
            }
        }

        $totalProjects = $projectsModels->count();
        $totalPointsTarget = (int) $modulesModels->sum('points_total');
        $totalPointsDone = (int) $modulesModels->sum('points_completed');
        $avgCompliance = $totalProjects > 0
            ? round((float) $projectsModels->avg('compliance_pct'), 1)
            : 0.0;

        // 3. Inventario real de equipos y estado de calibración
        $allEquipments = Equipment::with('calibrations')->orderBy('name')->get();
        $totalEquipments = $allEquipments->count();
        $operativosCount = 0;
        $vigentesCount = 0;
        $porVencerCount = 0;
        $vencidosCount = 0;
        $sinCalibrarCount = 0;

        $equipmentInventory = $allEquipments->map(function ($eq) use (
            $today,
            &$operativosCount,
            &$vigentesCount,
            &$porVencerCount,
            &$vencidosCount,
            &$sinCalibrarCount
        ) {
            $opStatus = $eq->status ?: 'Operativo';
            $isOperativo = strtolower($opStatus) === 'operativo';
            if ($isOperativo) {
                $operativosCount++;
            }

            $calibState = $eq->evaluateCalibration($today);
            match ($calibState['status']) {
                'vigente' => $vigentesCount++,
                'por_vencer' => $porVencerCount++,
                'vencido' => $vencidosCount++,
                default => $sinCalibrarCount++,
            };

            $pillTheme = match ($calibState['status']) {
                'vigente' => $isOperativo ? 'done' : 'pending',
                'por_vencer' => 'in_progress',
                'vencido' => 'alert',
                default => 'pending',
            };

            $validityLabel = $calibState['next_date_formatted']
                ? ($calibState['status'] === 'vencido'
                    ? 'Vencida: ' . $calibState['next_date_formatted']
                    : 'Vigente: ' . $calibState['next_date_formatted'])
                : 'Sin certificado registrado';

            $brandModel = trim(($eq->brand ? $eq->brand . ' ' : '') . ($eq->model ?: ''));

            return [
                'id' => $eq->id,
                'name' => $eq->name . ($brandModel !== '' ? " ({$brandModel})" : ''),
                'status' => $opStatus,
                'calibration_status' => $calibState['status'],
                'calibration_label' => $calibState['label'],
                'validity' => $validityLabel,
                'theme' => $pillTheme,
            ];
        })->take(8)->values()->toArray();

        $calibCoveragePct = $totalEquipments > 0 ? round(($vigentesCount / $totalEquipments) * 100) : 0;

        $systemHealth = [
            'overall_compliance' => $avgCompliance,
            'compliance_label' => $totalProjects > 0
                ? "{$avgCompliance}% AVANCE GLOBAL ({$totalPointsDone}/{$totalPointsTarget} PTS)"
                : 'SIN PROYECTOS REGISTRADOS',
            'critical_alerts' => $vencidosCount,
            'active_sensors' => $totalPointsDone,
            'calibrated_instruments' => $vigentesCount,
            'total_instruments' => $totalEquipments,
            'operativos_instruments' => $operativosCount,
            'calib_coverage_pct' => $calibCoveragePct,
            'sin_calibrar' => $sinCalibrarCount,
            'vencidos' => $vencidosCount,
            'por_vencer' => $porVencerCount,
        ];

        // 4. Tarjetas de 5 Líneas de Monitoreo con lecturas reales de BD
        $modulesTelemetry = [
            $this->buildModuleTelemetryCard(
                key: 'dosimetria',
                name: 'Dosimetría de Ruido',
                unit: 'dB(A) Leq',
                limitText: 'LMP: 85 dB(A)',
                theme: 'cyan',
                avgValue: DosimetryMeasurement::avg('leq_t_db'),
                decimals: 1,
                nonCompliantCount: DosimetryMeasurement::where('cumple', 'NO')->count(),
                totalMeasurements: DosimetryMeasurement::count(),
                moduleKeys: ['dosimetria', 'dosimetry']
            ),
            $this->buildModuleTelemetryCard(
                key: 'ruido_ambiental',
                name: 'Ruido Ambiental',
                unit: 'dB(A) Leq',
                limitText: 'LMP: Según Zona',
                theme: 'lime',
                avgValue: RuidoAmbientalMeasurement::avg('leq_d'),
                decimals: 1,
                nonCompliantCount: RuidoAmbientalMeasurement::where('is_compliant', false)->count(),
                totalMeasurements: RuidoAmbientalMeasurement::count(),
                moduleKeys: ['ruido_ambiental']
            ),
            $this->buildModuleTelemetryCard(
                key: 'iluminacion',
                name: 'Iluminación',
                unit: 'Lux promedio',
                limitText: 'NB / NTS-001',
                theme: 'cyan',
                avgValue: IlluminationMeasurement::avg('measured_lux'),
                decimals: 0,
                nonCompliantCount: IlluminationMeasurement::whereColumn('measured_lux', '<', 'required_lux')->count(),
                totalMeasurements: IlluminationMeasurement::count(),
                moduleKeys: ['iluminacion', 'iluminación']
            ),
            $this->buildModuleTelemetryCard(
                key: 'opacidad',
                name: 'Opacidad (Humos)',
                unit: '% Opacidad',
                limitText: 'LMP: Altitud',
                theme: 'lime',
                avgValue: OpacityMeasurement::avg('opa_promedio'),
                decimals: 1,
                suffix: '%',
                nonCompliantCount: OpacityMeasurement::where('is_compliant', false)->count(),
                totalMeasurements: OpacityMeasurement::count(),
                moduleKeys: ['opacidad']
            ),
            $this->buildModuleTelemetryCard(
                key: 'particulas',
                name: 'Partículas (PM10)',
                unit: 'mg/m³ PM10',
                limitText: 'CMP: 3.0 mg/m³',
                theme: 'cyan',
                avgValue: ParticulasMeasurement::avg('pm10_prom'),
                decimals: 2,
                nonCompliantCount: 0,
                totalMeasurements: ParticulasMeasurement::count(),
                moduleKeys: ['particulas']
            ),
        ];

        // 5. Serie real de actividad de mediciones para el gráfico SVG (24H / 7D / 30D / 1A)
        $chartSeries = $this->buildRealChartSeries($now);

        // 6. Matriz real de proyectos
        $projects = $projectsModels->map(function ($prj, $index) {
            $mods = $prj->modules;
            $totalPoints = (int) $mods->sum('points_total');
            $completedPoints = (int) $mods->sum('points_completed');
            $effectiveCompleted = 0;
            foreach ($mods as $m) {
                $mt = max(0, (int) ($m->points_total ?? 0));
                $mc = max(0, (int) ($m->points_completed ?? 0));
                $effectiveCompleted += ($mt > 0) ? min($mc, $mt) : $mc;
            }
            $pct = $totalPoints > 0 ? (int) min(100, round(($effectiveCompleted / $totalPoints) * 100)) : 0;

            return [
                'id' => $prj->id,
                'num' => str_pad($index + 1, 2, '0', STR_PAD_LEFT),
                'company_key' => $prj->company ? strtolower((string) $prj->company->code) : 'all',
                'name' => $prj->name,
                'code' => $prj->code,
                'client' => $prj->company ? $prj->company->name : 'Sin empresa',
                'client_initial' => $prj->company ? strtoupper(substr($prj->company->name, 0, 1)) : 'S',
                'client_theme' => $prj->company ? ($prj->company->theme ?? 'cyan') : 'cyan',
                'modules_list' => $mods->pluck('name')->toArray(),
                'points_text' => "$completedPoints de $totalPoints pts",
                'points_pct' => $pct,
                'compliance_pct' => round((float) $prj->compliance_pct, 1) . '%',
                'status' => $prj->status,
                'status_type' => $prj->status_type ?? 'pending',
            ];
        })->toArray();

        // 7. Perfiles reales por empresa para el selector dinámico
        $companyProfiles = [
            'all' => [
                'badge' => $systemHealth['compliance_label'],
                'title' => 'Centro de Mando & Telemetría Ambiental',
                'desc' => "Supervisión centralizada de {$companiesFromDb->count()} empresas clientes, {$totalProjects} proyectos y {$totalPointsDone} puntos registrados.",
            ],
        ];
        foreach ($companiesFromDb as $comp) {
            $compCode = strtolower((string) $comp->code);
            $compProjects = $projectsModels->where('company_id', $comp->id);
            $compMods = $compProjects->flatMap->modules;
            $cTotalPts = (int) $compMods->sum('points_total');
            $cDonePts = (int) $compMods->sum('points_completed');
            $cAvg = $compProjects->count() > 0 ? round((float) $compProjects->avg('compliance_pct'), 1) : 0.0;

            $companyProfiles[$compCode] = [
                'badge' => strtoupper($comp->name) . ": {$cAvg}% AVANCE ({$cDonePts}/{$cTotalPts} PTS)",
                'title' => "Monitoreo Ambiental — {$comp->name}",
                'desc' => "{$compProjects->count()} proyectos vinculados y {$compMods->count()} módulos activos para {$comp->name}.",
            ];
        }

        return view('dashboard', compact(
            'companiesList',
            'systemHealth',
            'modulesTelemetry',
            'equipmentInventory',
            'projects',
            'totalProjects',
            'userName',
            'currentDate',
            'currentPeriodLabel',
            'chartSeries',
            'companyProfiles'
        ));
    }

    private function buildModuleTelemetryCard(
        string $key,
        string $name,
        string $unit,
        string $limitText,
        string $theme,
        mixed $avgValue,
        int $decimals,
        int $nonCompliantCount,
        int $totalMeasurements,
        array $moduleKeys,
        string $suffix = ''
    ): array {
        $mods = MeasurementModule::whereIn('key', $moduleKeys)->get();
        $totalPts = (int) $mods->sum('points_total');
        $donePts = (int) $mods->sum('points_completed');
        $progress = $totalPts > 0 ? min(100, (int) round(($donePts / $totalPts) * 100)) : 0;

        $equipmentName = $mods->pluck('calibration_equipment')->filter()->first() ?: 'Sin equipo asignado';
        $hasData = $totalMeasurements > 0 && $avgValue !== null;
        $metricValue = $hasData ? number_format((float) $avgValue, $decimals, '.', '') . $suffix : '—';

        if (!$hasData) {
            $status = 'Sin datos';
            $statusTheme = 'pending';
        } elseif ($nonCompliantCount > 0) {
            $status = "{$nonCompliantCount} Excede(n)";
            $statusTheme = 'alert';
        } else {
            $status = 'Conforme';
            $statusTheme = 'done';
        }

        return [
            'key' => $key,
            'name' => $name,
            'metric_value' => $metricValue,
            'metric_unit' => $unit,
            'limit_text' => $limitText,
            'points_count' => "{$donePts}/{$totalPts} Puntos",
            'progress' => $progress,
            'status' => $status,
            'status_theme' => $statusTheme,
            'equipment' => $equipmentName,
            'theme' => $theme,
        ];
    }

    private function buildRealChartSeries(Carbon $now): array
    {
        $models = [
            IlluminationMeasurement::class,
            NoiseMeasurement::class,
            RuidoAmbientalMeasurement::class,
            DosimetryMeasurement::class,
            VentilationMeasurement::class,
            HeatStressMeasurement::class,
            ColdStressMeasurement::class,
            GasMeasurement::class,
            OpacityMeasurement::class,
            ParticulasMeasurement::class,
            ParticulasAmbientalesMeasurement::class,
            RebaMeasurement::class,
            RosaMeasurement::class,
        ];

        $allDates = collect();
        foreach ($models as $cls) {
            try {
                $dates = $cls::where('created_at', '>=', $now->copy()->subYear())->pluck('created_at');
                $allDates = $allDates->merge($dates);
            } catch (\Throwable $e) {
            }
        }

        $activeModules = MeasurementModule::select('created_at', 'points_completed', 'points_total')->get();

        $buildRange = function (int $buckets, string $mode) use ($now, $allDates, $activeModules) {
            $labels = [];
            $measCounts = [];
            $cumPct = [];

            for ($i = $buckets - 1; $i >= 0; $i--) {
                if ($mode === '24H') {
                    $start = $now->copy()->subHours(($i + 1) * 4);
                    $end = $now->copy()->subHours($i * 4);
                    $labels[] = $end->format('H:00');
                } elseif ($mode === '7D') {
                    $start = $now->copy()->subDays($i)->startOfDay();
                    $end = $now->copy()->subDays($i)->endOfDay();
                    $labels[] = $start->locale('es')->isoFormat('DD MMM');
                } elseif ($mode === '30D') {
                    $start = $now->copy()->subDays(($i + 1) * 5)->startOfDay();
                    $end = $now->copy()->subDays($i * 5)->endOfDay();
                    $labels[] = $end->locale('es')->isoFormat('DD MMM');
                } else {
                    $start = $now->copy()->subMonths($i * 2 + 1)->startOfMonth();
                    $end = $now->copy()->subMonths($i * 2)->endOfMonth();
                    $labels[] = ucfirst($end->locale('es')->isoFormat('MMM'));
                }

                $cnt = $allDates->filter(function ($dt) use ($start, $end) {
                    if (!$dt) {
                        return false;
                    }
                    $c = Carbon::parse($dt);
                    return $c->betweenIncluded($start, $end);
                })->count();

                $measCounts[] = $cnt;
                $totalT = (int) $activeModules->where('created_at', '<=', $end)->sum('points_total');
                $totalC = (int) $activeModules->where('created_at', '<=', $end)->sum('points_completed');
                $cumPct[] = $totalT > 0 ? min(100, (int) round(($totalC / $totalT) * 100)) : 0;
            }

            return [
                'labels' => $labels,
                'measurements' => $measCounts,
                'progress_pct' => $cumPct,
            ];
        };

        return [
            '24H' => $buildRange(6, '24H'),
            '7D' => $buildRange(7, '7D'),
            '30D' => $buildRange(6, '30D'),
            '1A' => $buildRange(6, '1A'),
        ];
    }
}
