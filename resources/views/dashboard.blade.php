@extends('layouts.app')

@section('title', 'Dashboard — Metric v2 Pachabol')

@push('styles')
    @metricStyle('dashboard')
@endpush

@section('content')
@php
    $ring = 2 * M_PI * 84;
@endphp
<div class="dx">

    {{-- Portada: avance global --}}
    <section class="dx-hero dx-in">
        <div class="dx-hero-main">
            <span class="dx-eyebrow"><i class="dx-live"></i> Actualizado {{ $now->format('d/m/Y H:i') }}</span>
            <h1>Panel de monitoreo</h1>
            <p>
                <strong>{{ number_format($summary['done']) }}</strong> de <strong>{{ number_format($summary['total']) }}</strong>
                puntos terminados. Faltan <strong>{{ number_format($summary['pending']) }}</strong>.
            </p>

            <div class="dx-actions">
                <form method="GET" action="{{ route('dashboard') }}">
                    <select name="empresa" onchange="this.form.submit()" aria-label="Filtrar por empresa">
                        <option value="">Todas las empresas</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" @selected($companyId === $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </form>
                <button type="button" onclick="window.print()">Imprimir informe</button>
            </div>
        </div>

        <div class="dx-ring" role="img" aria-label="Avance global {{ $summary['pct'] }} por ciento">
            <svg viewBox="0 0 200 200">
                <defs>
                    <linearGradient id="dxRing" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#22d3ee"/>
                        <stop offset="1" stop-color="#a3e635"/>
                    </linearGradient>
                </defs>
                <circle class="dx-ring-track" cx="100" cy="100" r="84"/>
                <circle class="dx-ring-value" cx="100" cy="100" r="84"
                        stroke-dasharray="{{ $ring }}"
                        stroke-dashoffset="{{ $ring * (1 - min(100, $summary['pct']) / 100) }}"
                        style="--dx-ring: {{ $ring }}"/>
            </svg>
            <div class="dx-ring-label">
                <strong><span data-count="{{ $summary['pct'] }}">{{ $summary['pct'] }}</span>%</strong>
                <span>Avance global</span>
            </div>
        </div>
    </section>

    {{-- Indicadores clave --}}
    <section class="dx-kpis">
        <article class="dx-card dx-kpi dx-in" style="--d:1">
            <span class="dx-kpi-label">Proyectos</span>
            <strong data-count="{{ $summary['projects'] }}">{{ $summary['projects'] }}</strong>
            <span class="dx-kpi-note">{{ $summary['projects_done'] }} completados</span>
        </article>
        <article class="dx-card dx-kpi dx-in" style="--d:2">
            <span class="dx-kpi-label">Puntos terminados</span>
            <strong data-count="{{ $summary['done'] }}">{{ $summary['done'] }}</strong>
            <span class="dx-kpi-note">de {{ $summary['total'] }} planificados</span>
        </article>
        <article class="dx-card dx-kpi dx-in" style="--d:3">
            <span class="dx-kpi-label">Módulos terminados</span>
            <strong data-count="{{ $summary['modules_done'] }}">{{ $summary['modules_done'] }}</strong>
            <span class="dx-kpi-note">de {{ $summary['modules'] }} módulos</span>
        </article>
        <article class="dx-card dx-kpi dx-in" style="--d:4">
            <span class="dx-kpi-label">Conformidad con norma</span>
            @if($compliance['pct'] === null)
                <strong>—</strong>
                <span class="dx-kpi-note">Sin resultados evaluados</span>
            @else
                <strong><span data-count="{{ $compliance['pct'] }}">{{ $compliance['pct'] }}</span>%</strong>
                <span class="dx-kpi-note">{{ $compliance['ok'] }} de {{ $compliance['ok'] + $compliance['fail'] }} resultados cumplen</span>
            @endif
        </article>
    </section>

    {{-- Proyectos: responsable, personal, módulos y avance --}}
    <section class="dx-projects">
        @foreach($projects as $project)
            <a class="dx-card dx-project dx-in" href="{{ route('modules.index', ['project_id' => $project['id']]) }}">
                <header class="dx-head">
                    <div>
                        <h2>{{ $project['name'] }}</h2>
                        <span class="dx-muted">{{ $project['client'] }} · {{ $project['code'] }}@if($project['start']) · inicio {{ $project['start'] }} ({{ $project['days'] }} días)@endif</span>
                    </div>
                    <span class="dx-tag is-mute">{{ $project['status'] }}</span>
                </header>
                <div class="dx-progress">
                    <strong>{{ $project['pct'] }}%</strong>
                    <span class="dx-track"><i style="width: {{ $project['pct'] }}%"></i></span>
                    <span class="dx-muted">{{ $project['done'] }} / {{ $project['total'] }} puntos</span>
                </div>
                <dl class="dx-facts">
                    <div><dt>Responsable</dt><dd>{{ $project['manager'] }}</dd></div>
                    <div><dt>Personal de campo</dt><dd>{{ implode(', ', $project['staff']) ?: 'Sin asignar' }}</dd></div>
                    <div><dt>Módulos terminados</dt><dd>{{ $project['modules_done'] }} de {{ $project['modules'] }}</dd></div>
                    <div><dt>Equipos asignados</dt><dd>{{ $project['equipment'] }}</dd></div>
                </dl>
            </a>
        @endforeach
    </section>

    {{-- Gráficos de distribución --}}
    <div class="dx-grid is-three">
        @php
            $donuts = [
                ['Módulos por estado', 'módulos', [['Terminados', $states['done'], '#4d7c0f'], ['En progreso', $states['active'], '#0e9fc2'], ['Sin iniciar', $states['idle'], '#cbd5e1']]],
                ['Calibración de equipos', 'equipos', [['Vigentes', $equipment['counts']['vigente'], '#4d7c0f'], ['Por vencer', $equipment['counts']['por_vencer'], '#d97706'], ['Vencidos', $equipment['counts']['vencido'], '#be123c'], ['Sin calibrar', $equipment['counts']['sin_calibrar'], '#cbd5e1']]],
                ['Resultados frente a norma', 'resultados', [['Cumplen', $compliance['ok'], '#4d7c0f'], ['Exceden', $compliance['fail'], '#be123c']]],
            ];
        @endphp
        @foreach($donuts as [$title, $unit, $slices])
            @php
                $sum = array_sum(array_column($slices, 1));
                $from = 0;
                $stops = [];
                foreach ($slices as [, $value, $color]) {
                    if ($value > 0) {
                        $to = $from + $value / $sum * 100;
                        $stops[] = "$color {$from}% {$to}%";
                        $from = $to;
                    }
                }
            @endphp
            <section class="dx-card dx-in">
                <header class="dx-head"><h2>{{ $title }}</h2></header>
                <div class="dx-donut-wrap">
                    <div class="dx-donut" style="background: conic-gradient({{ implode(', ', $stops) ?: '#e8eef5 0 100%' }})">
                        <div><strong>{{ $sum }}</strong><span>{{ $unit }}</span></div>
                    </div>
                    <ul class="dx-legend">
                        @foreach($slices as [$label, $value, $color])
                            <li><i style="background: {{ $color }}"></i>{{ $label }}<b>{{ $value }}</b></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endforeach
    </div>

    {{-- Personal --}}
    <section class="dx-card dx-in">
        <header class="dx-head">
            <h2>Rendimiento del personal</h2>
            <span class="dx-muted">{{ $personnel['managers'] }} responsable(s) · {{ $personnel['assigned'] }} de {{ $personnel['staff'] }} técnicos asignados · {{ $personnel['equipment_used'] }} equipos en uso</span>
        </header>
        @forelse($team as $member)
            <div class="dx-member">
                <span>{{ $member['name'] }}<small>{{ $member['position'] }}</small></span>
                <span>{{ $member['modules_done'] }} de {{ $member['modules'] }} módulos</span>
                <span class="dx-track"><i style="width: {{ $member['pct'] }}%"></i></span>
                <span>{{ $member['done'] }}/{{ $member['total'] }} pts · <b>{{ $member['pct'] }}%</b></span>
            </div>
        @empty
            <p class="dx-empty">No hay personal asignado a módulos.</p>
        @endforelse
    </section>

    <div class="dx-grid">
        {{-- Alertas --}}
        <section class="dx-card dx-in" style="--d:5">
            <header class="dx-head">
                <h2>Requiere atención</h2>
            </header>
            @forelse($alerts as $alert)
                <a class="dx-alert is-{{ $alert['severity'] }}" href="{{ $alert['url'] }}">
                    <strong>{{ $alert['count'] }}</strong>
                    <span>{{ $alert['title'] }}<small>{{ $alert['detail'] }}</small></span>
                </a>
            @empty
                <p class="dx-empty">Sin alertas pendientes.</p>
            @endforelse
        </section>

        {{-- Tendencia --}}
        <section class="dx-card dx-in" style="--d:6">
            <header class="dx-head">
                <h2>Mediciones por mes</h2>
                <span class="dx-muted">{{ $summary['records'] }} en total</span>
            </header>
            <div class="dx-bars">
                @foreach($activity['months'] as $month)
                    <div class="dx-bar" tabindex="0" title="{{ $month['full'] }}: {{ $month['count'] }} mediciones">
                        <b>{{ $month['count'] }}</b>
                        <span><i style="height: {{ round($month['count'] / $activity['max'] * 100) }}%"></i></span>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    @metricScript('dashboard')
@endpush
