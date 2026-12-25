<?php

namespace App\Support;

use App\Models\MeasurementModule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class ModuleReportHelper
{
    /**
     * Resuelve el rango consistente de fechas (Y-m-d y d/m/Y) para la cabecera e informes del módulo.
     * Si start_date/end_date están vacíos en BD, los deriva de las mediciones reales, proyecto o creación.
     */
    public static function resolveDateRange(MeasurementModule $module): array
    {
        $startRaw = $module->start_date ? Carbon::parse($module->start_date)->format('Y-m-d') : null;
        $endRaw = $module->end_date ? Carbon::parse($module->end_date)->format('Y-m-d') : null;

        if (!$startRaw || !$endRaw) {
            $key = strtolower(trim((string) ($module->key ?? '')));
            $relation = match (true) {
                str_contains($key, 'iluminac') => [$module->illuminationMeasurements(), 'measurement_date'],
                str_contains($key, 'dosimetr') => [$module->dosimetryMeasurements(), 'measurement_date'],
                str_contains($key, 'ruido_ambiental') => [$module->ruidoAmbientalMeasurements(), 'measurement_date'],
                str_contains($key, 'ruido') => [$module->noiseMeasurements(), 'measurement_date'],
                str_contains($key, 'ventilac') => [$module->ventilationMeasurements(), 'measurement_date'],
                str_contains($key, 'calor') => [$module->heatStressMeasurements(), 'measurement_date'],
                str_contains($key, 'frio') || str_contains($key, 'frío') => [$module->coldStressMeasurements(), 'measurement_date'],
                str_contains($key, 'opacidad') => [$module->opacityMeasurements(), 'measurement_date'],
                str_contains($key, 'rosa') => [$module->rosaMeasurements(), 'measurement_date'],
                str_contains($key, 'ergonomia') || str_contains($key, 'reba') => [$module->rebaMeasurements(), 'measurement_date'],
                str_contains($key, 'fuego_actividad') => [$module->fireActivityMeasurements(), 'measurement_date'],
                str_contains($key, 'fuego') => [$module->fireWeightMeasurements(), 'measurement_date'],
                str_contains($key, 'gas') => [$module->gasMeasurements(), 'measurement_date'],
                str_contains($key, 'fotograf') => [$module->photographicInspections(), 'inspection_date'],
                str_contains($key, 'particulas_amb') => [$module->particulasAmbientalesMeasurements(), 'measurement_date'],
                str_contains($key, 'particulas') => [$module->particulasMeasurements(), 'measurement_date'],
                str_contains($key, 'vibrac') => [$module->vibracionMeasurements(), 'measurement_date'],
                str_contains($key, 'quimic') => [$module->contaminantesQuimicosMeasurements(), 'measurement_date'],
                default => null,
            };

            if ($relation) {
                [$query, $dateCol] = $relation;
                $minDate = (clone $query)->whereNotNull($dateCol)->min($dateCol);
                $maxDate = (clone $query)->whereNotNull($dateCol)->max($dateCol);
                if (!$startRaw && $minDate) {
                    $startRaw = Carbon::parse($minDate)->format('Y-m-d');
                }
                if (!$endRaw && $maxDate) {
                    $endRaw = Carbon::parse($maxDate)->format('Y-m-d');
                }
            }
        }

        if (!$startRaw) {
            if ($module->project && !empty($module->project->start_date)) {
                $startRaw = Carbon::parse($module->project->start_date)->format('Y-m-d');
            } elseif (!empty($module->created_at)) {
                $startRaw = Carbon::parse($module->created_at)->format('Y-m-d');
            } else {
                $startRaw = Carbon::today()->format('Y-m-d');
            }
        }

        if (!$endRaw) {
            $endRaw = $startRaw;
        }

        return [
            'startDateRaw' => $startRaw,
            'endDateRaw' => $endRaw,
            'startDateFormatted' => Carbon::parse($startRaw)->format('d/m/Y'),
            'endDateFormatted' => Carbon::parse($endRaw)->format('d/m/Y'),
        ];
    }

    public static function resolveHeaderContext(MeasurementModule $module): array
    {
        $project = $module->project;
        $company = $project ? $project->company : null;

        $razonSocial = '';
        if ($project) {
            if (!empty($project->razon_social)) {
                $razonSocial = $project->razon_social;
            } elseif ($company && !empty($company->legal_name)) {
                $razonSocial = $company->legal_name;
            } elseif ($company && !empty($company->name)) {
                $razonSocial = $company->name;
            } else {
                $razonSocial = $project->name;
            }
        }

        $installationName = $module->installation_name ?: ($razonSocial ?: 'Proyecto General');
        $dates = self::resolveDateRange($module);
        $startDateRaw = $dates['startDateRaw'];
        $endDateRaw = $dates['endDateRaw'];
        $startDateFormatted = $dates['startDateFormatted'];
        $endDateFormatted = $dates['endDateFormatted'];
        $monitoringType = $module->monitoring_type ?: 'Rutinario';

        $eq = $module->equipment;
        $settings = is_array($module->photo_report_settings) ? $module->photo_report_settings : [];
        $equipmentName = $settings['equipment_name'] ?? ($eq ? $eq->name : ($module->calibration_equipment ?: '—'));
        $equipmentBrand = $settings['equipment_brand'] ?? ($eq ? ($eq->brand ?: '—') : '—');
        $equipmentModel = $settings['equipment_model'] ?? ($eq ? ($eq->model ?: '—') : '—');
        $equipmentSerial = $settings['equipment_serial'] ?? ($eq ? ($eq->serial_number ?: '—') : '—');

        $currentUser = Auth::user();
        $registeredByHeader = $module->fieldStaff
            ? ($module->fieldStaff->full_name ?: $module->fieldStaff->name)
            : ($currentUser ? $currentUser->name : 'Técnico Evaluador');

        return compact(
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
            'registeredByHeader'
        );
    }

    /**
     * Construye las tarjetas normalizadas para descarga consolidada REBA / ROSA (TAREA-16).
     */
    public static function buildErgonomiaConsolidatedCards(MeasurementModule $module, string $method): array
    {
        $isRosa = strtoupper($method) === 'ROSA';
        $items = $isRosa
            ? $module->rosaMeasurements()->orderBy('point_number', 'asc')->orderBy('id', 'asc')->get()
            : $module->rebaMeasurements()->orderBy('point_number', 'asc')->orderBy('id', 'asc')->get();

        $promptsStorage = is_array($module->anexo2_data['prompts_data'] ?? null)
            ? $module->anexo2_data['prompts_data']
            : [];

        $cards = [];
        foreach ($items as $idx => $item) {
            $arr = $item->toArray();
            $scores = $isRosa
                ? \App\Http\Controllers\ErgonomiaRosaController::calculateRosaScore($arr)
                : \App\Http\Controllers\ErgonomiaRebaController::calculateRebaScore($arr);

            $trabajadores = is_array($item->nombres_trabajadores)
                ? implode(', ', array_filter($item->nombres_trabajadores))
                : (string) ($item->nombres_trabajadores ?? '');
            $tareasList = is_array($item->tareas) ? $item->tareas : (json_decode((string) ($item->tareas ?? '[]'), true) ?: []);
            $promptEntry = $promptsStorage[(string) $item->id] ?? $promptsStorage['general'] ?? [];

            $scorePairs = $isRosa
                ? [
                    ['Grupo A (Silla + Tiempo)', $scores['score_a'] ?? '—'],
                    ['Grupo B (Pantalla + Teléfono)', $scores['score_b'] ?? '—'],
                    ['Grupo C (Ratón + Teclado)', $scores['score_c'] ?? '—'],
                    ['Grupo D (Periféricos)', $scores['score_d'] ?? '—'],
                    ['Puntuación Final ROSA', $scores['score_final'] ?? '—'],
                ]
                : [
                    ['Grupo A (Tronco/Cuello/Piernas)', $scores['score_a'] ?? '—'],
                    ['Grupo B (Brazo/Antebrazo/Muñeca)', $scores['score_b'] ?? '—'],
                    ['Puntuación Tabla C', $scores['score_c'] ?? '—'],
                    ['Actividad (+)', $scores['score_actividad'] ?? 0],
                    ['Puntuación Final REBA', $scores['score_final'] ?? '—'],
                ];

            $cards[] = [
                'num' => $item->point_number ?: str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'date' => $item->measurement_date ? Carbon::parse($item->measurement_date)->format('d/m/Y') : '—',
                'area_sector' => $item->area_sector ?: 'General',
                'puesto_trabajo' => $item->puesto_trabajo ?: 'Puesto Evaluado',
                'num_trabajadores' => $item->num_trabajadores ?? 1,
                'trabajadores' => $trabajadores ?: 'No especificado',
                'tiempo_exposicion' => $item->tiempo_exposicion_horas ?? '—',
                'factor_riesgo' => $item->factor_riesgo ?: 'Posturas / Movimientos',
                'manifestacion' => $item->manifestacion_temprana ?: 'No',
                'sintoma' => $item->ubicacion_sintoma ?: 'Ninguna',
                'tareas' => array_values(array_filter(array_map('strval', $tareasList))),
                'score_pairs' => $scorePairs,
                'score_final' => $scores['score_final'] ?? '—',
                'risk_level' => $scores['risk_level'] ?? 'Bajo',
                'action_level' => $scores['action_level'] ?? '',
                'analisis_tecnico' => trim((string) ($promptEntry['analisis_tecnico'] ?? '')),
                'observaciones' => trim((string) ($promptEntry['observaciones'] ?? ($item->observaciones ?? ''))),
                'recomendaciones' => trim((string) ($promptEntry['recomendaciones'] ?? '')),
            ];
        }

        return $cards;
    }
}
