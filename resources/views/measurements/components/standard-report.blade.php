@extends('layouts.app')

@section('title', ($reportTitle ?? 'Informe Técnico') . ' — Metric v2')

@push('styles')
<style>
    .std-report-container { width: 100%; padding: 20px 0 50px 0; background-color: #f1f5f9; min-height: calc(100vh - 70px); }
    .std-sheet-wrapper { width: 100%; max-width: 1240px; margin: 0 auto; padding: 0 12px; box-sizing: border-box; display: flex; flex-direction: column; align-items: center; }
    .std-sheet-toolbar { width: 100%; max-width: 279.4mm; display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; background: #fff; border: 1.5px solid #e2e8f0; padding: 8px 16px; border-radius: 10px; box-shadow: 0 2px 8px rgba(15, 28, 46, 0.04); flex-wrap: wrap; box-sizing: border-box; }
    .std-toolbar-left, .std-toolbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .btn-toolbar-action { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; cursor: pointer; transition: all 0.2s ease; border: 1px solid transparent; }
    .btn-toolbar-subtle { background: #fff; color: #334155; border-color: #cbd5e1; }
    .btn-toolbar-subtle:hover { background: #f8fafc; color: #0f172a; border-color: #94a3b8; }
    .btn-toolbar-word { background: linear-gradient(135deg, #1e40af 0%, #1d4ed8 100%); color: #fff; border-color: #1e3a8a; }
    .btn-toolbar-word:hover { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); }
    .std-sheet-card { background: #fff; border: 1.5px solid #000; box-shadow: 0 10px 30px -5px rgba(15, 28, 46, 0.09); width: 279.4mm; max-width: 100%; min-height: 215.9mm; box-sizing: border-box; padding: 8mm 9mm; margin: 0 auto 30px auto; font-family: Arial, Helvetica, sans-serif; font-size: 8pt; color: #000; overflow-x: auto; }
    .std-doc-table { width: 100%; border-collapse: collapse; border: 1.5px solid #000; }
    .std-doc-table th, .std-doc-table td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
    .std-doc-header-band { background: #2c73b8; color: #fff; font-weight: bold; font-size: 10pt; text-align: center; text-transform: uppercase; padding: 6px 8px; }
    .std-doc-thead th { background: #e2efda; font-weight: bold; text-align: center; font-size: 7.5pt; }
    .badge-ok { color: #166534; font-weight: bold; }
    .badge-fail { color: #b91c1c; font-weight: bold; }
    @media print {
        @page { size: letter landscape; margin: 8mm; }
        .no-print, .sidebar, .topbar, .std-sheet-toolbar { display: none !important; }
        .std-report-container { background: #fff; padding: 0; }
        .std-sheet-card { border: none; box-shadow: none; width: 100%; padding: 0; margin: 0; }
    }
</style>
@endpush

@section('content')
<div class="std-report-container">
    <div class="std-sheet-wrapper">
        <div class="std-sheet-toolbar no-print">
            <div class="std-toolbar-left">
                <a href="{{ $backRoute }}" class="btn-toolbar-action btn-toolbar-subtle">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    <span>Volver al Módulo</span>
                </a>
                <span style="font-size: 12.5px; font-weight: 700; color: #0f172a;">{{ $reportTitle }}</span>
            </div>
            <div class="std-toolbar-right">
                <button type="button" onclick="window.print()" class="btn-toolbar-action btn-toolbar-subtle">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                    <span>Imprimir / PDF</span>
                </button>
                <button type="button" onclick="exportStandardReportWord()" class="btn-toolbar-action btn-toolbar-word">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Descargar Word (.doc)</span>
                </button>
            </div>
        </div>

        <div class="std-sheet-card" id="standardReportSheet">
            <table class="std-doc-table" style="margin-bottom: 8px;">
                <tr>
                    <td colspan="4" class="std-doc-header-band">{{ $reportTitle }}</td>
                </tr>
                <tr>
                    <td style="width: 18%; font-weight: bold;">EMPRESA / PROYECTO:</td>
                    <td style="width: 32%;">{{ $installationName }}</td>
                    <td style="width: 14%; font-weight: bold;">EQUIPO:</td>
                    <td style="width: 36%;">{{ $equipmentName ?: '—' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">FECHA DE INICIO:</td>
                    <td>{{ $startDateFormatted }}</td>
                    <td style="font-weight: bold;">MARCA / MODELO:</td>
                    <td>{{ trim(($equipmentBrand ?: '') . ' ' . ($equipmentModel ?: '')) ?: '—' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">FECHA DE FINALIZACIÓN:</td>
                    <td>{{ $endDateFormatted }}</td>
                    <td style="font-weight: bold;">N° SERIE:</td>
                    <td>{{ $equipmentSerial ?: '—' }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">TIPO DE MONITOREO:</td>
                    <td>{{ $monitoringType }}</td>
                    <td style="font-weight: bold;">TÉCNICO RESPONSABLE:</td>
                    <td>{{ $registeredByHeader }}</td>
                </tr>
            </table>

            <div style="text-align: center; font-weight: bold; font-size: 9pt; text-transform: uppercase; margin: 10px 0 6px 0;">
                {{ $tableSubtitle ?? 'REGISTRO Y EVALUACIÓN DE PUNTOS DE MONITOREO' }}
            </div>

            <table class="std-doc-table">
                <thead class="std-doc-thead">
                    <tr>
                        @foreach($columns as $col)
                            <th>{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($row as $cell)
                                <td style="text-align: {{ $cell['align'] ?? 'center' }};">{!! $cell['html'] ?? e($cell['text'] ?? '—') !!}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) }}" style="text-align: center; padding: 14px; color: #64748b;">
                                No existen mediciones registradas en este módulo.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function exportStandardReportWord() {
        const sheet = document.getElementById('standardReportSheet');
        if (!sheet) return;
        const docHtml = `<!DOCTYPE html>
<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head><meta charset="utf-8"><title>{{ $reportTitle }}</title>
<style>
@page Section1 { size: 11in 8.5in; margin: 0.45in 0.45in 0.45in 0.45in; mso-page-orientation: landscape; }
div.Section1 { page: Section1; }
body { font-family: Arial, Helvetica, sans-serif; font-size: 8pt; color: #000; }
table { border-collapse: collapse; width: 100%; }
th, td { border: 1px solid #000; padding: 4px 5px; font-size: 7.5pt; }
.std-doc-header-band { background: #2c73b8; color: #fff; font-weight: bold; text-align: center; font-size: 9.5pt; }
.std-doc-thead th { background: #e2efda; font-weight: bold; text-align: center; }
.badge-ok { color: #166534; font-weight: bold; }
.badge-fail { color: #b91c1c; font-weight: bold; }
</style></head>
<body><div class="Section1">${sheet.innerHTML}</div></body></html>`;

        const blob = new Blob(['\ufeff', docHtml], { type: 'application/msword;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `{{ $wordFilename ?? 'Informe_Tecnico.doc' }}`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
</script>
@endpush
