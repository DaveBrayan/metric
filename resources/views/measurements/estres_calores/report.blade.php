@include('measurements.components.standard-report', [
    'reportTitle' => 'PLANILLA DE EVALUACIÓN DE ESTRÉS TÉRMICO POR CALOR — WBGT',
    'tableSubtitle' => 'ÍNDICES AMBIENTALES Y CUMPLIMIENTO NORMATIVO DE EXPOSICIÓN',
    'backRoute' => route('modules.heat_stress', $module->id),
    'wordFilename' => 'Informe_Estres_Calor_' . $module->id . '.doc',
    'columns' => ['N°', 'Fecha', 'Área / Sector', 'Puesto de Trabajo', 'Tasa Metabólica', 'Temp. (°C)', 'HR (%)', 'TGBH / WBGT (°C)', 'WBGT Efectivo (°C)', 'LMP (°C)', 'Régimen', 'Estado'],
    'rows' => $reportRows,
])
