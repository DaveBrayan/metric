@include('measurements.components.standard-report', [
    'reportTitle' => 'PLANILLA DE EVALUACIÓN DE ESTRÉS TÉRMICO POR FRÍO — NB/ISO 11079',
    'tableSubtitle' => 'VARIABLES CLIMÁTICAS, IREQ MÍNIMO/NEUTRO, ENFRIAMIENTO POR VIENTO Y TIEMPO LÍMITE',
    'backRoute' => route('modules.cold_stress', $module->id),
    'wordFilename' => 'Informe_Estres_Frio_' . $module->id . '.doc',
    'columns' => ['N°', 'Fecha', 'Área / Sector', 'Puesto de Trabajo', 'Ta (°C)', 'Va (m/s)', 'HR (%)', 'IREQ mín (clo)', 'IREQ neu (clo)', 'Ropa real (clo)', 'Ropa req. (clo)', 'Twc (°C)', 'Tiempo Máx. Dlim', 'Resultado'],
    'rows' => $reportRows,
])
