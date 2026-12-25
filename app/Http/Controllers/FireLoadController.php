<?php

namespace App\Http\Controllers;

use App\Models\FireActivityMeasurement;
use App\Models\FireWeightMeasurement;
use App\Models\MeasurementModule;
use App\Models\Staff;
use App\Support\CargaFuego;
use App\Support\GeoUtmHelper;
use App\Support\ModuleReportHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FireLoadController extends Controller
{
    /**
     * Vista principal unificada de Carga de Fuego Ponderada por Área (Peso + Producción + Almacenamiento).
     */
    public function index($moduleId)
    {
        $currentUser = Auth::user();
        $userName = $currentUser ? $currentUser->name : 'Usuario';
        $userRole = $currentUser ? $currentUser->role : 'Superadministrador';

        $module = MeasurementModule::with(['project.company', 'equipment', 'fieldStaff'])->findOrFail($moduleId);

        $projectName = $module->project ? $module->project->name : 'Proyecto';
        $companyName = ($module->project && $module->project->company) ? $module->project->company->name : '';
        $defaultInstallation = $projectName . ($companyName ? " - {$companyName}" : '');
        $installationName = $module->installation_name ?: $defaultInstallation;

        $_dates = ModuleReportHelper::resolveDateRange($module);
        $startDateRaw = $_dates['startDateRaw'];
        $endDateRaw = $_dates['endDateRaw'];
        $startDateFormatted = $_dates['startDateFormatted'];
        $endDateFormatted = $_dates['endDateFormatted'];

        $monitoringType = $module->monitoring_type ?: 'Carga de Fuego Unificada por Área (NB 58005 / Doc. 4)';

        $equipment = $module->equipment;
        $equipmentName = $equipment ? $equipment->name : ($module->calibration_equipment ?: 'Balanza Digital & Distanciómetro Láser');
        $equipmentBrand = $equipment ? ($equipment->brand ?: 'Torrey / Bosch') : 'Torrey / Bosch';
        $equipmentModel = $equipment ? ($equipment->model ?: 'GLM 50-27 CG') : 'GLM 50-27 CG';
        $equipmentSerial = $equipment ? ($equipment->serial_number ?: 'S/N') : 'S/N';
        $equipmentImage = ($equipment && $equipment->image) ? asset($equipment->image) : null;

        $assignedStaff = method_exists($module, 'getAssignedStaffAttribute') ? $module->getAssignedStaffAttribute() : null;
        if ($assignedStaff && $assignedStaff->isNotEmpty()) {
            $registeredByHeader = $assignedStaff->pluck('name')->implode(', ');
            $staffList = $assignedStaff;
        } else {
            $registeredByHeader = $currentUser ? $currentUser->name : 'Técnico Evaluador';
            $staffList = Staff::orderBy('name')->get();
        }

        $measurements = $this->collectUnifiedMeasurements($module, $currentUser);
        $totalMeasurements = $measurements->count();
        $areasWithErrorsCount = $measurements->filter(fn ($m) => !empty($m['calc']['errores']))->count();

        $project = $module->project;
        $photoReportSettings = $module->photo_report_settings ?: [
            'grid' => '2x3',
            'selected_points' => [],
            'photo_indices' => [],
            'image_fit' => 'contain',
            'photo_fits' => [],
        ];

        $presetCatalogs = self::getPresetCatalogs();

        return view('measurements.carga_fuego.index', compact(
            'module',
            'project',
            'projectName',
            'companyName',
            'installationName',
            'startDateRaw',
            'endDateRaw',
            'startDateFormatted',
            'endDateFormatted',
            'monitoringType',
            'equipmentName',
            'equipmentBrand',
            'equipmentModel',
            'equipmentSerial',
            'equipmentImage',
            'registeredByHeader',
            'staffList',
            'measurements',
            'totalMeasurements',
            'areasWithErrorsCount',
            'photoReportSettings',
            'presetCatalogs',
            'userName',
            'userRole'
        ));
    }

    /**
     * Combina mediciones nuevas/peso (fire_weight_measurements) y legacy actividad (fire_activity_measurements)
     * recalibrando todas con CargaFuego::calcular() por área.
     */
    public function collectUnifiedMeasurements(MeasurementModule $module, $currentUser = null)
    {
        $weightRows = $module->fireWeightMeasurements()->with('staff')->get()
            ->map(fn ($item) => ['source' => 'fire_weight', 'row' => $item]);

        $activityRows = $module->fireActivityMeasurements()->with('staff')->get()
            ->map(fn ($item) => ['source' => 'fire_activity', 'row' => $item]);

        $combined = $weightRows->concat($activityRows)->values();

        return $combined->map(function ($entry, $index) use ($currentUser) {
            $source = $entry['source'];
            $item = $entry['row'];

            $rawImages = is_array($item->images) ? $item->images : (json_decode($item->images ?? '[]', true) ?: []);
            if (empty($rawImages) && !empty($item->image_path)) {
                $rawImages = [$item->image_path];
            }
            $imagesUrls = array_values(array_filter(array_map(function ($p) {
                if (!$p) {
                    return null;
                }
                return str_starts_with($p, 'http') ? $p : asset($p);
            }, $rawImages)));

            $dimensions = is_array($item->dimensions) ? $item->dimensions : (json_decode($item->dimensions ?? '[]', true) ?: []);
            $largo = isset($dimensions['yi_largo']) ? (float) $dimensions['yi_largo'] : (float) ($item->yi_largo ?? 0);
            $ancho = isset($dimensions['xi_ancho']) ? (float) $dimensions['xi_ancho'] : (float) ($item->xi_ancho ?? 0);
            $areaM2 = isset($dimensions['area_m2']) ? (float) $dimensions['area_m2'] : (float) ($item->area_m2 ?? round($largo * $ancho, 2));
            if ($areaM2 <= 0 && $largo > 0 && $ancho > 0) {
                $areaM2 = round($largo * $ancho, 2);
            }

            $rawItems = is_array($item->items) ? $item->items : (json_decode($item->items ?? '[]', true) ?: []);
            $rawMaterials = ($source === 'fire_weight')
                ? (is_array($item->materials) ? $item->materials : (json_decode($item->materials ?? '[]', true) ?: []))
                : [];
            $rawActivities = ($source === 'fire_activity')
                ? (is_array($item->activities) ? $item->activities : (json_decode($item->activities ?? '[]', true) ?: []))
                : [];

            $items = CargaFuego::normalizeLegacyItems($rawItems, $rawMaterials, $rawActivities);

            $codigo = $item->point_number ?: ('A-' . str_pad($index + 1, 2, '0', STR_PAD_LEFT));
            $calc = CargaFuego::calcular([
                'codigo' => $codigo,
                'nombre' => $item->sector_name ?: ('Área ' . ($index + 1)),
                'largo' => $largo,
                'ancho' => $ancho,
                'superficie_m2' => $areaM2 > 0 ? $areaM2 : null,
                'Ra' => empty($items) ? ($item->ra_value !== null ? (float) $item->ra_value : null) : null,
                'items' => $items,
            ]);

            $fireEquipments = is_array($item->fire_equipments) ? $item->fire_equipments : (json_decode($item->fire_equipments ?? '[]', true) ?: []);
            $registeredBy = $item->registered_by ?: ($item->staff ? ($item->staff->full_name ?: $item->staff->name) : ($currentUser ? $currentUser->name : 'Técnico Evaluador'));

            $qpMcal = $calc['Qp_Mcal_m2'] !== null ? round((float) $calc['Qp_Mcal_m2'], 2) : null;
            $qpMj = $calc['Qp_MJ_m2'] !== null ? round((float) $calc['Qp_MJ_m2'], 2) : null;
            $riesgoLabel = CargaFuego::formatRiskLabel($calc['riesgo']);
            $riesgoTheme = CargaFuego::riskTheme($calc['riesgo']);

            $countByType = ['peso' => 0, 'produccion' => 0, 'almacenamiento' => 0];
            foreach ($items as $it) {
                $t = $it['tipo'] ?? '';
                if (isset($countByType[$t])) {
                    $countByType[$t]++;
                }
            }

            return [
                'id' => $item->id,
                'uid' => $source . '_' . $item->id,
                'source_table' => $source,
                'num' => $codigo,
                'point_number' => $codigo,
                'date' => $item->measurement_date ? $item->measurement_date->format('d/m/Y') : date('d/m/Y'),
                'raw_date' => $item->measurement_date ? $item->measurement_date->format('Y-m-d') : date('Y-m-d'),
                'time' => $item->measurement_time ?: '09:00',
                'macroarea' => $item->macroarea ?: '',
                'sector_name' => $item->sector_name ?: 'Área sin nombre',
                'dimensions' => [
                    'yi_largo' => $largo,
                    'xi_ancho' => $ancho,
                    'area_m2' => $areaM2,
                ],
                'items' => $items,
                'calc' => $calc,
                'counts_by_type' => $countByType,
                'fire_equipments' => $fireEquipments,
                'ra_value' => $calc['Ra'],
                'energia_total_mcal' => round((float) ($calc['energia_Mcal']['total'] ?? 0), 2),
                'qs_mcal_m2' => $qpMcal ?? 0.0,
                'qs_mj_m2' => $qpMj ?? 0.0,
                'risk_nivel' => $calc['nivel'],
                'risk_level' => $riesgoLabel,
                'risk_riesgo_upper' => $calc['riesgo'] ?: 'SIN EVALUAR',
                'risk_theme' => $riesgoTheme,
                'errores' => $calc['errores'],
                'avisos' => $calc['avisos'],
                'image_path' => $imagesUrls[0] ?? null,
                'images' => $imagesUrls,
                'photo_paths' => $imagesUrls,
                'images_count' => count($imagesUrls),
                'location' => $item->location ?: '',
                'latitude' => $item->latitude !== null ? (float) $item->latitude : null,
                'longitude' => $item->longitude !== null ? (float) $item->longitude : null,
                'utm_zone' => GeoUtmHelper::resolveZone($item->utm_zone, $item->latitude !== null ? (float) $item->latitude : null, $item->longitude !== null ? (float) $item->longitude : null),
                'utm_easting' => $item->utm_easting !== null ? (float) $item->utm_easting : null,
                'utm_northing' => $item->utm_northing !== null ? (float) $item->utm_northing : null,
                'observations' => $item->observations ?? '',
                'registered_by' => $registeredBy,
                'staff_id' => $item->staff_id,
            ];
        });
    }

    /**
     * Registrar nueva Área de Carga de Fuego Unificada.
     */
    public function storeMeasurement($moduleId, Request $request)
    {
        $module = MeasurementModule::findOrFail($moduleId);

        $request->validate([
            'sector_name' => 'required|string|max:255',
            'yi_largo' => 'nullable|numeric|min:0',
            'xi_ancho' => 'nullable|numeric|min:0',
        ]);

        $payload = $this->parseAndCalculateAreaPayload($module, $request);

        $photoPaths = $this->handleUploadedPhotos($request, $module->id);

        $nextIndex = $this->collectUnifiedMeasurements($module)->count() + 1;
        $pointNumber = trim((string) ($request->input('point_number') ?: ('A-' . str_pad($nextIndex, 2, '0', STR_PAD_LEFT))));

        $staffId = $request->input('staff_id') ?: $module->field_staff_id;
        $staff = $staffId ? Staff::find($staffId) : null;
        $registeredBy = $staff ? $staff->name : (Auth::user() ? Auth::user()->name : 'Técnico Evaluador');

        $lat = $request->filled('latitude') ? (float) $request->input('latitude') : null;
        $lng = $request->filled('longitude') ? (float) $request->input('longitude') : null;
        $utmZone = GeoUtmHelper::resolveZone($request->input('utm_zone'), $lat, $lng);

        $measurement = FireWeightMeasurement::create([
            'module_id' => $module->id,
            'local_uuid' => $request->input('local_uuid') ?: (string) Str::uuid(),
            'point_number' => $pointNumber,
            'measurement_date' => $request->input('measurement_date') ?: date('Y-m-d'),
            'measurement_time' => $request->input('measurement_time') ?: date('H:i'),
            'macroarea' => trim((string) $request->input('macroarea', '')),
            'sector_name' => trim((string) $request->input('sector_name')),
            'dimensions' => $payload['dimensions'],
            'yi_largo' => $payload['dimensions']['yi_largo'],
            'xi_ancho' => $payload['dimensions']['xi_ancho'],
            'area_m2' => $payload['dimensions']['area_m2'],
            'materials' => array_values(array_filter($payload['items'], fn ($it) => ($it['tipo'] ?? '') === 'peso')),
            'items' => $payload['items'],
            'calculation_result' => $payload['calc'],
            'fire_equipments' => $payload['fire_equipments'],
            'qs_mcal_m2' => $payload['qs_mcal_m2'],
            'qs_mj_m2' => $payload['qs_mj_m2'],
            'risk_level' => $payload['risk_label'],
            'risk_nivel' => $payload['calc']['nivel'],
            'risk_color' => $payload['risk_theme'],
            'ra_value' => $payload['calc']['Ra'],
            'image_path' => $photoPaths[0] ?? null,
            'images' => $photoPaths,
            'location' => $request->input('location'),
            'latitude' => $lat,
            'longitude' => $lng,
            'utm_zone' => $utmZone,
            'utm_easting' => $request->filled('utm_easting') ? (float) $request->input('utm_easting') : null,
            'utm_northing' => $request->filled('utm_northing') ? (float) $request->input('utm_northing') : null,
            'observations' => $request->input('observations'),
            'registered_by' => $registeredBy,
            'staff_id' => $staffId,
        ]);

        $module->points_completed = $module->actualMeasurementsCount();
        $module->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Área de Carga de Fuego registrada correctamente.',
                'measurement' => $measurement,
                'calc' => $payload['calc'],
            ]);
        }

        return redirect()->route('modules.fire_load', $moduleId)
            ->with('success', 'Área de Carga de Fuego registrada correctamente.');
    }

    /**
     * Actualizar Área de Carga de Fuego existente (soporta fire_weight_measurements y legacy fire_activity_measurements).
     */
    public function updateMeasurement($moduleId, $measurementId, Request $request)
    {
        $module = MeasurementModule::findOrFail($moduleId);
        $sourceTable = $request->input('source_table', 'fire_weight');

        $measurement = null;
        if ($sourceTable === 'fire_activity') {
            $measurement = $module->fireActivityMeasurements()->find($measurementId);
        }
        if (!$measurement) {
            $measurement = $module->fireWeightMeasurements()->find($measurementId)
                ?: $module->fireActivityMeasurements()->findOrFail($measurementId);
        }

        $payload = $this->parseAndCalculateAreaPayload($module, $request);

        $existingImages = is_array($measurement->images) ? $measurement->images : (json_decode($measurement->images ?? '[]', true) ?: []);
        if (empty($existingImages) && !empty($measurement->image_path)) {
            $existingImages = [$measurement->image_path];
        }
        $keepImages = $request->input('existing_images');
        if (is_string($keepImages)) {
            $keepImages = json_decode($keepImages, true);
        }
        if (is_array($keepImages)) {
            $baseUrl = rtrim(asset(''), '/');
            $existingImages = array_values(array_map(function ($u) use ($baseUrl) {
                return str_starts_with($u, $baseUrl . '/') ? substr($u, strlen($baseUrl) + 1) : $u;
            }, $keepImages));
        }

        $newPhotos = $this->handleUploadedPhotos($request, $module->id);
        $allPhotos = array_values(array_unique(array_merge($existingImages, $newPhotos)));

        $staffId = $request->input('staff_id') ?: $measurement->staff_id;
        $staff = $staffId ? Staff::find($staffId) : null;
        $registeredBy = $staff ? $staff->name : $measurement->registered_by;

        $lat = $request->filled('latitude') ? (float) $request->input('latitude') : $measurement->latitude;
        $lng = $request->filled('longitude') ? (float) $request->input('longitude') : $measurement->longitude;
        $utmZone = GeoUtmHelper::resolveZone($request->input('utm_zone') ?: $measurement->utm_zone, $lat !== null ? (float) $lat : null, $lng !== null ? (float) $lng : null);

        $updateData = [
            'point_number' => trim((string) ($request->input('point_number') ?: $measurement->point_number)),
            'measurement_date' => $request->input('measurement_date') ?: $measurement->measurement_date,
            'measurement_time' => $request->input('measurement_time') ?: $measurement->measurement_time,
            'macroarea' => trim((string) $request->input('macroarea', $measurement->macroarea ?? '')),
            'sector_name' => trim((string) ($request->input('sector_name') ?: $measurement->sector_name)),
            'dimensions' => $payload['dimensions'],
            'yi_largo' => $payload['dimensions']['yi_largo'],
            'xi_ancho' => $payload['dimensions']['xi_ancho'],
            'area_m2' => $payload['dimensions']['area_m2'],
            'items' => $payload['items'],
            'calculation_result' => $payload['calc'],
            'fire_equipments' => $payload['fire_equipments'],
            'qs_mcal_m2' => $payload['qs_mcal_m2'],
            'qs_mj_m2' => $payload['qs_mj_m2'],
            'risk_level' => $payload['risk_label'],
            'risk_nivel' => $payload['calc']['nivel'],
            'risk_color' => $payload['risk_theme'],
            'ra_value' => $payload['calc']['Ra'],
            'image_path' => $allPhotos[0] ?? null,
            'images' => $allPhotos,
            'location' => $request->input('location', $measurement->location),
            'latitude' => $lat,
            'longitude' => $lng,
            'utm_zone' => $utmZone,
            'utm_easting' => $request->filled('utm_easting') ? (float) $request->input('utm_easting') : $measurement->utm_easting,
            'utm_northing' => $request->filled('utm_northing') ? (float) $request->input('utm_northing') : $measurement->utm_northing,
            'observations' => $request->input('observations', $measurement->observations),
            'registered_by' => $registeredBy,
            'staff_id' => $staffId,
        ];

        if ($measurement instanceof FireWeightMeasurement) {
            $updateData['materials'] = array_values(array_filter($payload['items'], fn ($it) => ($it['tipo'] ?? '') === 'peso'));
        }

        $measurement->update($updateData);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Área de Carga de Fuego actualizada correctamente.',
                'measurement' => $measurement,
                'calc' => $payload['calc'],
            ]);
        }

        return redirect()->route('modules.fire_load', $moduleId)
            ->with('success', 'Área de Carga de Fuego actualizada correctamente.');
    }

    /**
     * Eliminar Área de Carga de Fuego.
     */
    public function destroyMeasurement($moduleId, $measurementId, Request $request)
    {
        $module = MeasurementModule::findOrFail($moduleId);
        $sourceTable = $request->input('source_table', 'fire_weight');

        $measurement = null;
        if ($sourceTable === 'fire_activity') {
            $measurement = $module->fireActivityMeasurements()->find($measurementId);
        }
        if (!$measurement) {
            $measurement = $module->fireWeightMeasurements()->find($measurementId)
                ?: $module->fireActivityMeasurements()->find($measurementId);
        }
        if ($measurement) {
            $measurement->delete();
        }

        $module->points_completed = $module->actualMeasurementsCount();
        $module->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Área eliminada correctamente (enviada a Papelera).',
            ]);
        }

        return redirect()->route('modules.fire_load', $moduleId)
            ->with('success', 'Área eliminada correctamente.');
    }

    public function updateHeader($moduleId, Request $request)
    {
        $module = MeasurementModule::findOrFail($moduleId);
        if ($request->has('installation_name')) {
            $module->installation_name = $request->input('installation_name');
        }
        if ($request->filled('start_date')) {
            $module->start_date = Carbon::parse($request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $module->end_date = Carbon::parse($request->input('end_date'));
        }
        if ($request->has('monitoring_type')) {
            $module->monitoring_type = $request->input('monitoring_type');
        }
        $module->save();

        return response()->json([
            'success' => true,
            'message' => 'Encabezado técnico guardado correctamente.',
        ]);
    }

    public function savePhotoReportSettings($moduleId, Request $request)
    {
        $module = MeasurementModule::findOrFail($moduleId);
        $settings = $request->input('settings');
        if (is_string($settings)) {
            $settings = json_decode($settings, true);
        }
        if (is_array($settings)) {
            $module->photo_report_settings = $settings;
            $module->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Configuración del reporte fotográfico guardada.',
        ]);
    }

    /**
     * Informe Técnico Formal Unificado por Área (sin macroáreas).
     */
    public function showReport($moduleId, Request $request)
    {
        $currentUser = Auth::user();
        $module = MeasurementModule::with(['project.company', 'equipment', 'fieldStaff'])->findOrFail($moduleId);

        $projectName = $module->project ? $module->project->name : 'Proyecto';
        $companyName = ($module->project && $module->project->company) ? $module->project->company->name : '';
        $installationName = $module->installation_name ?: ($projectName . ($companyName ? " - {$companyName}" : ''));
        $_dates = ModuleReportHelper::resolveDateRange($module);

        $measurements = $this->collectUnifiedMeasurements($module, $currentUser);
        $hasErrors = $measurements->contains(fn ($m) => !empty($m['errores']));
        $hasWarnings = $measurements->contains(fn ($m) => !empty($m['avisos']));

        $extType = $request->query('ext_type', '9Kg ABC');
        $areasWithExtinguishers = $measurements->map(function ($m) use ($extType) {
            $areaSup = (float) ($m['dimensions']['area_m2'] ?? 0);
            $riskUpper = $m['risk_riesgo_upper'] ?? 'BAJO';
            $existingExt = 0;
            foreach ($m['fire_equipments'] ?? [] as $eq) {
                if (stripos((string) ($eq['tipo'] ?? ''), 'EXTINTOR') !== false) {
                    $existingExt += (int) ($eq['cantidad'] ?? 0);
                }
            }
            $m['extinguisher_calc'] = FireWeightController::calculateExtinguisherStatic(
                $extType,
                max(1.0, $areaSup),
                in_array($riskUpper, ['BAJO', 'MEDIO', 'ALTO']) ? $riskUpper : 'BAJO',
                $existingExt
            );
            return $m;
        });

        return view('measurements.carga_fuego.report', [
            'module' => $module,
            'projectName' => $projectName,
            'companyName' => $companyName,
            'installationName' => $installationName,
            'startDateFormatted' => $_dates['startDateFormatted'],
            'endDateFormatted' => $_dates['endDateFormatted'],
            'monitoringType' => $module->monitoring_type ?: 'Carga de Fuego Unificada por Área (NB 58005)',
            'equipment' => $module->equipment,
            'measurements' => $areasWithExtinguishers,
            'hasErrors' => $hasErrors,
            'hasWarnings' => $hasWarnings,
            'extType' => $extType,
        ]);
    }

    public function saveReportData($moduleId, Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Configuración de informe actualizada.',
        ]);
    }

    /**
     * Parsea entrada de área + ítems y calcula CargaFuego::calcular().
     */
    public function parseAndCalculateAreaPayload(MeasurementModule $module, Request $request): array
    {
        $largo = (float) ($request->input('yi_largo') ?? $request->input('largo') ?? 0);
        $ancho = (float) ($request->input('xi_ancho') ?? $request->input('ancho') ?? 0);
        $areaM2 = $request->filled('area_m2') ? (float) $request->input('area_m2') : round($largo * $ancho, 2);
        if ($areaM2 <= 0 && $largo > 0 && $ancho > 0) {
            $areaM2 = round($largo * $ancho, 2);
        }

        $dimensions = [
            'yi_largo' => $largo,
            'xi_ancho' => $ancho,
            'area_m2' => $areaM2,
        ];

        $rawItems = $request->input('items');
        if (is_string($rawItems)) {
            $rawItems = json_decode($rawItems, true) ?: [];
        }
        $rawItems = is_array($rawItems) ? $rawItems : [];
        $items = CargaFuego::normalizeLegacyItems($rawItems);

        $fireEquipments = $request->input('fire_equipments');
        if (is_string($fireEquipments)) {
            $fireEquipments = json_decode($fireEquipments, true) ?: [];
        }
        $fireEquipments = is_array($fireEquipments) ? array_values($fireEquipments) : [];

        $calc = CargaFuego::calcular([
            'codigo' => $request->input('point_number'),
            'nombre' => $request->input('sector_name'),
            'largo' => $largo,
            'ancho' => $ancho,
            'superficie_m2' => $areaM2 > 0 ? $areaM2 : null,
            'Ra' => $request->filled('ra_value') ? (float) $request->input('ra_value') : null,
            'items' => $items,
        ]);

        $qpMcal = $calc['Qp_Mcal_m2'] !== null ? round((float) $calc['Qp_Mcal_m2'], 2) : 0.0;
        $qpMj = $calc['Qp_MJ_m2'] !== null ? round((float) $calc['Qp_MJ_m2'], 2) : 0.0;

        return [
            'dimensions' => $dimensions,
            'items' => $items,
            'fire_equipments' => $fireEquipments,
            'calc' => $calc,
            'qs_mcal_m2' => $qpMcal,
            'qs_mj_m2' => $qpMj,
            'risk_label' => CargaFuego::formatRiskLabel($calc['riesgo']),
            'risk_theme' => CargaFuego::riskTheme($calc['riesgo']),
        ];
    }

    private function handleUploadedPhotos(Request $request, int $moduleId): array
    {
        $paths = [];
        $destPath = public_path('uploads/measurements/fire_load');
        if (!File::isDirectory($destPath)) {
            File::makeDirectory($destPath, 0755, true, true);
        }

        $files = [];
        if ($request->hasFile('photos')) {
            $f = $request->file('photos');
            $files = array_merge($files, is_array($f) ? $f : [$f]);
        }
        if ($request->hasFile('images')) {
            $f = $request->file('images');
            $files = array_merge($files, is_array($f) ? $f : [$f]);
        }
        if ($request->hasFile('image')) {
            $files[] = $request->file('image');
        }

        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $fn = 'fuego_' . $moduleId . '_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
                $file->move($destPath, $fn);
                $paths[] = 'uploads/measurements/fire_load/' . $fn;
            }
        }

        return $paths;
    }

    /**
     * Catálogos sugeridos por método (valores normalizados a tabla Ci: 1.0/1.3/1.6 y Ra: 1.0/1.5/3.0).
     */
    public static function getPresetCatalogs(): array
    {
        return [
            'peso' => [
                ['referencia' => 'Madera (pallets, estanterías, muebles)', 'valor' => 4.4, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Cartón corrugado y papel', 'valor' => 4.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Polietileno / plásticos de embalaje', 'valor' => 10.0, 'ci' => 1.6, 'ra' => 1.5],
                ['referencia' => 'Poliestireno / espuma aislante', 'valor' => 9.9, 'ci' => 1.6, 'ra' => 1.5],
                ['referencia' => 'Poliuretano', 'valor' => 6.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Caucho / neumáticos', 'valor' => 10.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Textiles / algodón / vestuario', 'valor' => 4.5, 'ci' => 1.3, 'ra' => 1.0],
                ['referencia' => 'Aceite mineral / lubricantes', 'valor' => 10.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Gasóleo / diésel / hidrocarburos', 'valor' => 10.5, 'ci' => 1.6, 'ra' => 3.0],
                ['referencia' => 'Alcohol etílico / solventes', 'valor' => 7.1, 'ci' => 1.6, 'ra' => 3.0],
                ['referencia' => 'Aguarrás / barnices / resinas', 'valor' => 10.0, 'ci' => 1.6, 'ra' => 3.0],
                ['referencia' => 'Carbón mineral / antracita', 'valor' => 8.0, 'ci' => 1.0, 'ra' => 1.0],
                ['referencia' => 'Azúcar / harinas / cereales', 'valor' => 4.0, 'ci' => 1.0, 'ra' => 1.5],
                ['referencia' => 'Cuero / calzado', 'valor' => 5.0, 'ci' => 1.0, 'ra' => 1.0],
            ],
            'produccion' => [
                ['referencia' => 'Oficina administrativa / escritorio', 'valor' => 168.0, 'ci' => 1.0, 'ra' => 1.0],
                ['referencia' => 'Archivos y documentación técnica', 'valor' => 287.0, 'ci' => 1.3, 'ra' => 1.0],
                ['referencia' => 'Taller mecánico / mantenimiento metalúrgico', 'valor' => 100.0, 'ci' => 1.0, 'ra' => 1.5],
                ['referencia' => 'Carpintería / ebanistería', 'valor' => 300.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Taller de pinturas / barnizado', 'valor' => 400.0, 'ci' => 1.6, 'ra' => 3.0],
                ['referencia' => 'Laboratorio químico / análisis', 'valor' => 144.0, 'ci' => 1.6, 'ra' => 1.5],
                ['referencia' => 'Cocina / comedor / casino', 'valor' => 96.0, 'ci' => 1.0, 'ra' => 1.5],
                ['referencia' => 'Sala eléctrica / tableros / transformadores', 'valor' => 72.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Envasado / empaque industrial', 'valor' => 215.0, 'ci' => 1.3, 'ra' => 1.5],
            ],
            'almacenamiento' => [
                ['referencia' => 'Almacén general / depósito mixto', 'valor' => 240.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Depósito de papelería y material de oficina', 'valor' => 311.0, 'ci' => 1.3, 'ra' => 1.0],
                ['referencia' => 'Depósito de madera / pallets', 'valor' => 500.0, 'ci' => 1.3, 'ra' => 1.5],
                ['referencia' => 'Almacén de plásticos / embalajes', 'valor' => 720.0, 'ci' => 1.6, 'ra' => 1.5],
                ['referencia' => 'Depósito de textiles y ropa', 'valor' => 311.0, 'ci' => 1.3, 'ra' => 1.0],
                ['referencia' => 'Bodega de solventes / pinturas / inflamables', 'valor' => 956.0, 'ci' => 1.6, 'ra' => 3.0],
                ['referencia' => 'Depósito de obra civil / ferretería', 'valor' => 160.0, 'ci' => 1.0, 'ra' => 1.0],
                ['referencia' => 'Cámara frigorífica / alimentos', 'valor' => 120.0, 'ci' => 1.0, 'ra' => 1.0],
            ],
        ];
    }
}
