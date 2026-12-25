<?php

namespace App\Http\Controllers;

use App\Models\ColdStressMeasurement;
use App\Models\ContaminantesQuimicosMeasurement;
use App\Models\DosimetryMeasurement;
use App\Models\FireActivityMeasurement;
use App\Models\FireWeightMeasurement;
use App\Models\GasMeasurement;
use App\Models\HeatStressMeasurement;
use App\Models\IlluminationMeasurement;
use App\Models\MeasurementModule;
use App\Models\NoiseMeasurement;
use App\Models\OpacityMeasurement;
use App\Models\ParticulasAmbientalesMeasurement;
use App\Models\ParticulasMeasurement;
use App\Models\PhotographicInspection;
use App\Models\RebaMeasurement;
use App\Models\RosaMeasurement;
use App\Models\RuidoAmbientalMeasurement;
use App\Models\VentilationMeasurement;
use App\Models\VibracionMeasurement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrashController extends Controller
{
    public static function registry(): array
    {
        return [
            'iluminacion' => ['label' => 'Iluminación', 'model' => IlluminationMeasurement::class],
            'ventilacion' => ['label' => 'Ventilación', 'model' => VentilationMeasurement::class],
            'dosimetria' => ['label' => 'Dosimetría', 'model' => DosimetryMeasurement::class],
            'ruido_ambiental' => ['label' => 'Ruido Ambiental', 'model' => RuidoAmbientalMeasurement::class],
            'ruido_ocupacional' => ['label' => 'Ruido Ocupacional', 'model' => NoiseMeasurement::class],
            'opacidad' => ['label' => 'Opacidad', 'model' => OpacityMeasurement::class],
            'estres_frio' => ['label' => 'Estrés por Frío', 'model' => ColdStressMeasurement::class],
            'estres_calor' => ['label' => 'Estrés por Calor', 'model' => HeatStressMeasurement::class],
            'carga_fuego' => ['label' => 'Carga de Fuego Unificada', 'model' => FireWeightMeasurement::class],
            'fuego_actividad' => ['label' => 'Carga de Fuego (Actividad legacy)', 'model' => FireActivityMeasurement::class],
            'fuego_peso' => ['label' => 'Carga de Fuego (Peso legacy)', 'model' => FireWeightMeasurement::class],
            'ergonomia_reba' => ['label' => 'Ergonomía REBA', 'model' => RebaMeasurement::class],
            'ergonomia_rosa' => ['label' => 'Ergonomía ROSA', 'model' => RosaMeasurement::class],
            'gases' => ['label' => 'Gases', 'model' => GasMeasurement::class],
            'inspeccion_fotografica' => ['label' => 'Inspección Fotográfica', 'model' => PhotographicInspection::class],
            'particulas' => ['label' => 'Partículas Ocupacionales', 'model' => ParticulasMeasurement::class],
            'particulas_ambientales' => ['label' => 'Partículas Ambientales', 'model' => ParticulasAmbientalesMeasurement::class],
            'vibracion' => ['label' => 'Vibraciones', 'model' => VibracionMeasurement::class],
            'contaminantes_quimicos' => ['label' => 'Contaminantes Químicos', 'model' => ContaminantesQuimicosMeasurement::class],
        ];
    }

    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $userName = $currentUser ? $currentUser->name : 'Usuario';
        $userRole = $currentUser ? $currentUser->role : 'Superadministrador';

        $selectedType = $request->query('tipo', 'todos');
        $moduleIdFilter = $request->query('module_id');
        $registry = self::registry();

        $modulesById = MeasurementModule::with('project.company')->get()->keyBy('id');
        $items = collect();

        foreach ($registry as $typeKey => $meta) {
            if ($selectedType !== 'todos' && $selectedType !== $typeKey) {
                continue;
            }
            $modelClass = $meta['model'];
            $query = $modelClass::onlyTrashed()->orderByDesc('deleted_at');
            if ($moduleIdFilter) {
                $query->where('module_id', (int) $moduleIdFilter);
            }
            foreach ($query->get() as $row) {
                $mod = $modulesById->get($row->module_id);
                $items->push([
                    'type_key' => $typeKey,
                    'type_label' => $meta['label'],
                    'id' => $row->id,
                    'module_id' => $row->module_id,
                    'module_name' => $mod ? $mod->name : "Módulo #{$row->module_id}",
                    'project_name' => ($mod && $mod->project) ? $mod->project->name : '—',
                    'point_label' => $row->point_number ?? $row->codigo ?? $row->sector_name ?? $row->puesto_trabajo ?? ('#' . $row->id),
                    'area_label' => $row->area ?? $row->area_sector ?? $row->puesto_trabajo ?? $row->macroarea ?? '—',
                    'deleted_at' => $row->deleted_at ? Carbon::parse($row->deleted_at)->format('d/m/Y H:i') : '—',
                    'deleted_ts' => $row->deleted_at ? Carbon::parse($row->deleted_at)->timestamp : 0,
                ]);
            }
        }

        $items = $items->sortByDesc('deleted_ts')->values();

        return view('trash.index', compact(
            'userName',
            'userRole',
            'items',
            'registry',
            'selectedType',
            'moduleIdFilter'
        ));
    }

    public function restore(string $type, int $id)
    {
        $registry = self::registry();
        if (!isset($registry[$type])) {
            return redirect()->route('trash.index')->with('error', 'Tipo de monitoreo no válido.');
        }

        $modelClass = $registry[$type]['model'];
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $moduleId = $record->module_id ?? null;
        $record->restore();

        if ($moduleId) {
            $mod = MeasurementModule::find($moduleId);
            if ($mod) {
                $mod->points_completed = $mod->actualMeasurementsCount();
                $mod->save();
            }
        }

        return redirect()->route('trash.index')->with('success', 'Registro restaurado correctamente al módulo.');
    }

    public function forceDelete(string $type, int $id)
    {
        $registry = self::registry();
        if (!isset($registry[$type])) {
            return redirect()->route('trash.index')->with('error', 'Tipo de monitoreo no válido.');
        }

        $modelClass = $registry[$type]['model'];
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $record->forceDelete();

        return redirect()->route('trash.index')->with('success', 'Registro eliminado definitivamente.');
    }

    public static function totalTrashedCount(): int
    {
        $count = 0;
        foreach (self::registry() as $meta) {
            try {
                $count += $meta['model']::onlyTrashed()->count();
            } catch (\Throwable $e) {
                // Ignorar si la tabla aún no fue migrada
            }
        }
        return $count;
    }
}
