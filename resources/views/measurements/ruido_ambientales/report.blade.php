@include('measurements.components.standard-report', [
    'reportTitle' => 'PLANILLA DE MONITOREO DE RUIDO AMBIENTAL PERIMETRAL (RASIM ANEXO 12-C)',
    'tableSubtitle' => 'NIVELES SONOROS EQUIVALENTES (Leq) POR SECTOR Y COLINDANCIA',
    'backRoute' => route('modules.ruido_ambiental', $module->id),
    'wordFilename' => 'Informe_Ruido_Ambiental_' . $module->id . '.doc',
    'columns' => ['N°', 'Fecha', 'Normativa', 'Tipo Zona / Horario', 'Zona UTM', 'Norte Leq', 'Sur Leq', 'Este Leq', 'Oeste Leq', 'Leq Global (dBA)', 'Límite (dBA)', 'Estado'],
    'rows' => $reportRows,
])
