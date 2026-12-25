@php
    $isWord = !$printMode;
@endphp
<!DOCTYPE html>
<html @if($isWord) xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40" @else lang="es" @endif>
<head>
    <meta charset="utf-8">
    <title>Consolidado de Evaluaciones {{ $method }} — {{ $installationName }}</title>
    <style>
        @page Section1 {
            size: 8.5in 11in;
            margin: 0.45in 0.5in 0.45in 0.5in;
            mso-header-margin: 0.2in;
            mso-footer-margin: 0.2in;
            mso-page-orientation: portrait;
        }
        div.Section1 { page: Section1; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #000000;
            background: {{ $isWord ? '#ffffff' : '#f1f5f9' }};
            margin: 0;
            padding: {{ $isWord ? '0' : '20px 0 40px 0' }};
        }
        .toolbar {
            max-width: 215.9mm;
            margin: 0 auto 14px auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
        }
        .btn-primary {
            background: #0284c7;
            border-color: #0369a1;
            color: #ffffff;
        }
        .sheet-page {
            background: #ffffff;
            width: {{ $isWord ? '100%' : '215.9mm' }};
            margin: 0 auto 18px auto;
            padding: {{ $isWord ? '0' : '12mm 14mm' }};
            box-sizing: border-box;
            {{ $isWord ? '' : 'border: 1px solid #000000; box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);' }}
        }
        table.doc-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.2pt solid #000000;
            margin-bottom: 10px;
            font-size: 9pt;
        }
        table.doc-table th, table.doc-table td {
            border: 1pt solid #000000;
            padding: 4px 6px;
            vertical-align: top;
        }
        .band-title {
            background: #deebf7;
            font-weight: bold;
            text-align: left;
        }
        .risk-badge {
            font-weight: bold;
            text-transform: uppercase;
        }
        @media print {
            @page { size: letter portrait; margin: 10mm; }
            body { background: #ffffff; padding: 0; }
            .no-print { display: none !important; }
            .sheet-page { width: 100%; margin: 0; padding: 0; border: none; box-shadow: none; }
            .page-break { page-break-before: always; break-before: page; }
        }
    </style>
</head>
<body @if($isWord) lang="ES-BO" @endif>
<div class="Section1">
    @if(!$isWord)
        <div class="toolbar no-print">
            <div style="font-weight: bold; font-size: 13px; color: #0f172a;">
                Consolidado {{ $method }} — {{ count($cards) }} Evaluaciones ({{ $installationName }})
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ $backRoute }}" class="btn-action">Volver a Tablas</a>
                <a href="{{ $wordDownloadUrl }}" class="btn-action">Descargar Word (.doc)</a>
                <button type="button" onclick="window.print()" class="btn-action btn-primary">Imprimir / Guardar PDF</button>
            </div>
        </div>
    @endif

    @forelse($cards as $index => $card)
        @if($index > 0)
            @if($isWord)
                <br clear="all" style="mso-special-character:line-break; page-break-before:always" />
            @else
                <div class="page-break"></div>
            @endif
        @endif

        <div class="sheet-page">
            <table class="doc-table">
                <tr>
                    <td colspan="4" style="background: #1e3a8a; color: #ffffff; text-align: center; font-weight: bold; font-size: 10pt; padding: 6px;">
                        EVALUACIÓN ERGONÓMICA CONSOLIDADA — MÉTODO {{ $method }} (PUESTO {{ $card['num'] }})
                    </td>
                </tr>
                <tr>
                    <td style="width: 24%; font-weight: bold;">Razón Social / Empresa:</td>
                    <td style="width: 26%;">{{ $projectRazonSocial }}</td>
                    <td style="width: 22%; font-weight: bold;">Fecha Evaluación:</td>
                    <td style="width: 28%;">{{ $card['date'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Dirección:</td>
                    <td colspan="3">{{ $projectDireccion }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Área / Sector:</td>
                    <td>{{ $card['area_sector'] }}</td>
                    <td style="font-weight: bold;">Puesto de Trabajo:</td>
                    <td><strong>{{ $card['puesto_trabajo'] }}</strong></td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">N° Trabajadores:</td>
                    <td>{{ $card['num_trabajadores'] }}</td>
                    <td style="font-weight: bold;">Exposición (h/día):</td>
                    <td>{{ $card['tiempo_exposicion'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Trabajador(es):</td>
                    <td colspan="3">{{ $card['trabajadores'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Factor Principal:</td>
                    <td>{{ $card['factor_riesgo'] }}</td>
                    <td style="font-weight: bold;">Síntomas / Manifestación:</td>
                    <td>{{ $card['manifestacion'] }} ({{ $card['sintoma'] }})</td>
                </tr>
            </table>

            <table class="doc-table">
                <tr class="band-title">
                    <td colspan="2">RESULTADOS Y MATRICES {{ $method }}</td>
                </tr>
                @foreach($card['score_pairs'] as $pair)
                    <tr>
                        <td style="width: 65%;">{{ $pair[0] }}</td>
                        <td style="width: 35%; text-align: center; font-weight: bold;">{{ $pair[1] }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td style="font-weight: bold; background: #f8fafc;">Nivel de Riesgo y Actuación</td>
                    <td style="text-align: center;" class="risk-badge">
                        {{ $card['risk_level'] }} — {{ $card['action_level'] }}
                    </td>
                </tr>
            </table>

            <table class="doc-table">
                <tr class="band-title">
                    <td>TAREAS OBSERVADAS EN EL PUESTO</td>
                </tr>
                <tr>
                    <td>
                        @if(count($card['tareas']) > 0)
                            <ul style="margin: 2px 0 2px 18px; padding: 0;">
                                @foreach($card['tareas'] as $t)
                                    <li>{{ $t }}</li>
                                @endforeach
                            </ul>
                        @else
                            Sin tareas detalladas registradas.
                        @endif
                    </td>
                </tr>
            </table>

            <table class="doc-table">
                <tr class="band-title">
                    <td>ANÁLISIS TÉCNICO, OBSERVACIONES Y RECOMENDACIONES</td>
                </tr>
                <tr>
                    <td>
                        <strong>Análisis Técnico:</strong><br>
                        {!! nl2br(e($card['analisis_tecnico'] ?: 'Evaluación ejecutada bajo metodología ' . $method . ' con puntuación final ' . $card['score_final'] . ' (' . $card['risk_level'] . ').')) !!}
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>Observaciones de Campo:</strong><br>
                        {!! nl2br(e($card['observaciones'] ?: 'Sin observaciones adicionales registradas.')) !!}
                    </td>
                </tr>
                @if($card['recomendaciones'] !== '')
                    <tr>
                        <td>
                            <strong>Recomendaciones Ergonométricas:</strong><br>
                            {!! nl2br(e($card['recomendaciones'])) !!}
                        </td>
                    </tr>
                @endif
            </table>
        </div>
    @empty
        <div class="sheet-page" style="text-align: center; padding: 30px;">
            No existen evaluaciones registradas en este módulo para exportar.
        </div>
    @endforelse
</div>
</body>
</html>
