@include('measurements.components.standard-report', [
    'reportTitle' => 'PLANILLA DE MONITOREO DE CONTAMINANTES QUÍMICOS (NB 510002 / ACGIH)',
    'tableSubtitle' => 'RESULTADOS DE MUESTREO GRAVIMÉTRICO Y CAUDAL DE BOMBA',
    'backRoute' => route('modules.contaminantes_quimicos', $module->id),
    'wordFilename' => 'Informe_Contaminantes_Quimicos_' . $module->id . '.doc',
    'columns' => ['N°', 'Fecha', 'Área / Sector', 'Punto / Puesto', 'Trabajador', 'Tiempo (min)', 'Q Prom (L/min)', 'Volumen (m³)', 'Masa Neta (mg)', 'Concentración (mg/m³)', 'Observaciones'],
    'rows' => $reportRows,
])
