@extends('layouts.app')

@section('title', 'Informe Técnico Unificado — Carga de Fuego (NB 58005)')

@push('styles')
    @metricStyle('fuego_pesos')
    <style>
        .cf-report-wrap { max-width: 1180px; margin: 22px auto 60px; padding: 0 18px; }
        .cf-report-card { background: #fff; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 22px; margin-bottom: 18px; }
        .cf-report-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .cf-report-table th, .cf-report-table td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; vertical-align: middle; }
        .cf-report-table th { background: #f8fafc; font-weight: 800; color: #0f172a; }
        @media print { .no-print { display: none !important; } .cf-report-wrap { margin: 0; max-width: 100%; } }
    </style>
@endpush

@section('content')
<div class="cf-report-wrap" id="unifiedFireReportRoot">
    <div class="cf-report-card no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="margin: 0; font-size: 20px; font-weight: 900; color: #0f172a;">Informe Técnico Unificado — Carga de Fuego Ponderada por Área</h1>
            <p style="margin: 4px 0 0; font-size: 12.5px; color: #64748b;">{{ $installationName }} · {{ $startDateFormatted }} al {{ $endDateFormatted }}</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('modules.fire_load', $module->id) }}" class="btn-secondary-subtle">Volver al Módulo</a>
            <button type="button" class="btn-secondary-subtle" onclick="exportReportToWord()">Descargar Word (.doc)</button>
            <button type="button" class="btn-primary-hero-action" onclick="window.print()">Imprimir / PDF</button>
        </div>
    </div>

    @if($hasErrors)
        <div class="cf-report-card" style="background: #fef2f2; border-color: #fecaca; color: #991b1b;">
            <strong>ATENCIÓN Normativa (No cerrar informe):</strong> Existen áreas con ítems incompletos o sin Ra/superficie. Los ítems incompletos suman 0 Mcal hasta completarse.
        </div>
    @endif

    @if($hasWarnings)
        <div class="cf-report-card" style="background: #fffbeb; border-color: #fde68a; color: #92400e;">
            <strong>Avisos de Validación:</strong> Algunas filas omitieron Ci (se asumió 1,0) o tienen valores Ci/Ra fuera de tabla estándar.
        </div>
    @endif

    <div class="cf-report-card" id="wordPrintableContent">
        <h2 style="font-size: 16px; font-weight: 900; color: #0f172a; margin: 0 0 10px;">1. Resultados Ponderados por Área (Sin Macroáreas Calculadas)</h2>
        <table class="cf-report-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Área Evaluada</th>
                    <th>Macroárea (Ref.)</th>
                    <th>Superficie (m²)</th>
                    <th>Ra Área</th>
                    <th>E. Total (Mcal)</th>
                    <th>Qp (Mcal/m²)</th>
                    <th>Qp (MJ/m²)</th>
                    <th>Nivel / Riesgo</th>
                    <th>Extintor Sug. ({{ $extType }})</th>
                </tr>
            </thead>
            <tbody>
                @forelse($measurements as $m)
                    <tr>
                        <td><strong>{{ $m['num'] }}</strong></td>
                        <td>{{ $m['sector_name'] }}</td>
                        <td>{{ $m['macroarea'] ?: '—' }}</td>
                        <td>{{ number_format($m['dimensions']['area_m2'] ?? 0, 2) }}</td>
                        <td>{{ $m['ra_value'] !== null ? number_format($m['ra_value'], 1) : 'Falta' }}</td>
                        <td>{{ number_format($m['energia_total_mcal'] ?? 0, 2) }}</td>
                        <td>{{ $m['calc']['Qp_Mcal_m2'] !== null ? number_format($m['qs_mcal_m2'], 2) : '—' }}</td>
                        <td>{{ $m['calc']['Qp_MJ_m2'] !== null ? number_format($m['qs_mj_m2'], 2) : '—' }}</td>
                        <td>
                            <strong>{{ $m['risk_nivel'] ? 'Nivel ' . $m['risk_nivel'] : '—' }} · {{ $m['risk_riesgo_upper'] }}</strong>
                            @if(!empty($m['errores']))
                                <div style="color: #b91c1c; font-size: 10.5px;">{{ implode(' | ', $m['errores']) }}</div>
                            @endif
                        </td>
                        <td>{{ $m['extinguisher_calc']['final_assigned_qty'] ?? '—' }} unid.</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align: center;">Sin áreas registradas.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2 style="font-size: 16px; font-weight: 900; color: #0f172a; margin: 22px 0 10px;">2. Detalle de Ítems por Área</h2>
        <table class="cf-report-table">
            <thead>
                <tr>
                    <th>Área</th>
                    <th>Ítem</th>
                    <th>Tipo</th>
                    <th>Descripción / Referencia</th>
                    <th>Cantidad</th>
                    <th>Peso / Dim.</th>
                    <th>Valor</th>
                    <th>Unidad</th>
                    <th>Ci</th>
                    <th>Ra Ítem</th>
                    <th>Energía (Mcal)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($measurements as $m)
                    @foreach($m['items'] as $idx => $it)
                        @php $det = $m['calc']['detalle'][$idx] ?? null; @endphp
                        <tr>
                            <td>{{ $m['num'] }} · {{ $m['sector_name'] }}</td>
                            <td>{{ $idx + 1 }}</td>
                            <td>{{ ucfirst($it['tipo'] ?? '') }}</td>
                            <td>{{ $it['descripcion'] ?: ($it['referencia'] ?: '—') }}</td>
                            <td>{{ $it['cantidad'] ?? '—' }}</td>
                            <td>
                                @if(($it['tipo'] ?? '') === 'peso')
                                    {{ $it['peso_kg'] ?? '—' }} kg
                                @elseif(($it['tipo'] ?? '') === 'produccion')
                                    {{ $it['largo'] ?? '—' }} × {{ $it['ancho'] ?? '—' }} m
                                @else
                                    {{ $it['largo'] ?? '—' }} × {{ $it['ancho'] ?? '—' }} × {{ $it['alto'] ?? '—' }} m
                                @endif
                            </td>
                            <td>{{ $it['valor'] ?? '—' }}</td>
                            <td>{{ $det['unidad'] ?? '' }}</td>
                            <td>{{ $it['Ci'] ?? '1.0' }}</td>
                            <td>{{ $it['Ra'] ?? '—' }}</td>
                            <td><strong>{{ number_format((float) ($det['Mcal'] ?? 0), 2) }}</strong></td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function exportReportToWord() {
    var html = '<html><head><meta charset="utf-8"><style>table{border-collapse:collapse;width:100%;font-family:Arial,sans-serif;font-size:10pt;}th,td{border:1px solid #94a3b8;padding:5px;}th{background:#f1f5f9;}</style></head><body>' +
        '<h2>Informe de Carga de Fuego Unificada — {{ addslashes($installationName) }}</h2>' +
        document.getElementById('wordPrintableContent').innerHTML + '</body></html>';
    var blob = new Blob(['\ufeff', html], { type: 'application/msword' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'Informe_Carga_Fuego_{{ $module->id }}.doc';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>
@endpush
