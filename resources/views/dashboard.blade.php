@extends('layouts.app')

@section('title', 'Dashboard — Metric v2 Pachabol')

@push('styles')
    @metricStyle('dashboard')
@endpush

@section('content')
@php
    $states = ['done' => 'Terminado', 'active' => 'En progreso', 'idle' => 'Sin iniciar'];
    $calib = ['vigente' => 'Vigentes', 'por_vencer' => 'Por vencer', 'vencido' => 'Vencidos', 'sin_calibrar' => 'Sin calibrar'];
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

    {{-- Indicadores --}}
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
            <span class="dx-kpi-note">{{ $summary['modules_active'] }} en progreso · {{ $summary['modules_idle'] }} sin iniciar</span>
        </article>
        <article class="dx-card dx-kpi dx-in" style="--d:4">
            <span class="dx-kpi-label">Mediciones registradas</span>
            <strong data-count="{{ $summary['records'] }}">{{ $summary['records'] }}</strong>
            <span class="dx-kpi-note">{{ $summary['records_30d'] }} en los últimos 30 días</span>
        </article>
        <article class="dx-card dx-kpi dx-in" style="--d:5">
            <span class="dx-kpi-label">Conformidad con norma</span>
            @if($compliance['pct'] === null)
                <strong>—</strong>
                <span class="dx-kpi-note">Sin resultados evaluados</span>
            @else
                <strong><span data-count="{{ $compliance['pct'] }}">{{ $compliance['pct'] }}</span>%</strong>
                <span class="dx-kpi-note">{{ $compliance['fail'] }} fuera de norma de {{ $compliance['ok'] + $compliance['fail'] }}</span>
            @endif
        </article>
    </section>

    {{-- Proyectos --}}
    <section class="dx-card dx-in" style="--d:2">
        <header class="dx-head">
            <h2>Proyectos</h2>
            <a href="{{ route('projects.index') }}">Ver todos</a>
        </header>
        <div class="dx-projects">
            @forelse($projects as $project)
                <a class="dx-project" href="{{ route('modules.index', ['project_id' => $project['id']]) }}">
                    <div class="dx-project-top">
                        <div>
                            <h3>{{ $project['name'] }}</h3>
                            <span>{{ $project['client'] }} · {{ $project['code'] }}</span>
                        </div>
                        <span class="dx-chip">{{ $project['status'] }}</span>
                    </div>
                    <div class="dx-project-pct">
                        <strong>{{ $project['pct'] }}%</strong>
                        <span>{{ $project['done'] }} / {{ $project['total'] }} puntos</span>
                    </div>
                    <div class="dx-track"><i style="width: {{ $project['pct'] }}%"></i></div>
                    <div class="dx-project-meta">
                        <span>{{ $project['modules'] }} módulos</span>
                        @if($project['start'])
                            <span>Inicio {{ $project['start'] }} · {{ $project['days'] }} días</span>
                        @endif
                    </div>
                </a>
            @empty
                <p class="dx-empty">No hay proyectos registrados.</p>
            @endforelse
        </div>
    </section>

    <div class="dx-grid">
        {{-- Avance por módulo --}}
        <section class="dx-card dx-in" style="--d:3">
            <header class="dx-head">
                <h2>Avance por módulo</h2>
                <div class="dx-tabs" role="group" aria-label="Filtrar módulos">
                    <button type="button" class="is-on" data-filter="all">Todos</button>
                    <button type="button" data-filter="active">En progreso</button>
                    <button type="button" data-filter="done">Terminados</button>
                    <button type="button" data-filter="idle">Sin iniciar</button>
                </div>
            </header>
            <ul class="dx-modules">
                @foreach($modules as $module)
                    <li data-state="{{ $module['state'] }}">
                        <a href="{{ route('modules.index', ['project_id' => $module['project_id']]) }}"
                           title="{{ $module['project'] }} · {{ $module['records'] }} mediciones registradas">
                            <span class="dx-module-name">
                                {{ $module['name'] }}
                                @if($projects->count() > 1)<small>{{ $module['project'] }}</small>@endif
                            </span>
                            <span class="dx-track"><i style="width: {{ $module['pct'] }}%"></i></span>
                            <span class="dx-module-num"><b>{{ $module['done'] }}</b>/{{ $module['total'] }}</span>
                            <span class="dx-module-pct">{{ $module['pct'] }}%</span>
                            <span class="dx-state is-{{ $module['state'] }}">{{ $states[$module['state']] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="dx-empty" id="dxNoModules" @if($modules->isNotEmpty()) hidden @endif>No hay módulos en esta vista.</p>
        </section>

        <div class="dx-side">
            {{-- Actividad mensual --}}
            <section class="dx-card dx-in" style="--d:4">
                <header class="dx-head">
                    <h2>Mediciones por mes</h2>
                    @if($summary['last_record'])
                        <span class="dx-muted">Última: {{ $summary['last_record']->format('d/m/Y') }}</span>
                    @endif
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

            {{-- Resultados frente a norma --}}
            <section class="dx-card dx-in" style="--d:5">
                <header class="dx-head">
                    <h2>Resultados frente a norma</h2>
                </header>
                @forelse($compliance['rows'] as $row)
                    <div class="dx-row">
                        <span>{{ $row['name'] }}</span>
                        <span>
                            <span class="dx-tag is-good">✓ {{ $row['ok'] }} cumple</span>
                            @if($row['fail'])<span class="dx-tag is-bad">✕ {{ $row['fail'] }} excede</span>@endif
                        </span>
                    </div>
                @empty
                    <p class="dx-empty">Todavía no hay resultados evaluados.</p>
                @endforelse

                @if($risks)
                    <h3 class="dx-sub">Niveles de riesgo</h3>
                    @foreach($risks as $risk)
                        <div class="dx-row">
                            <span>{{ $risk['name'] }}</span>
                            <span class="dx-tag is-{{ $risk['severity'] }}">{{ $risk['level'] }} · {{ $risk['count'] }}</span>
                        </div>
                    @endforeach
                @endif
            </section>

            {{-- Equipos --}}
            <section class="dx-card dx-in" style="--d:6">
                <header class="dx-head">
                    <h2>Equipos ({{ $equipment['total'] }})</h2>
                </header>
                <div class="dx-calib">
                    @foreach($calib as $key => $label)
                        <div class="is-{{ $key }}">
                            <strong>{{ $equipment['counts'][$key] }}</strong>
                            <span>{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
                @foreach($equipment['items'] as $item)
                    <div class="dx-row">
                        <span>{{ $item['name'] }} <small>{{ $item['detail'] }}</small></span>
                        <span class="dx-tag is-{{ ['vigente' => 'good', 'por_vencer' => 'warn', 'vencido' => 'bad', 'sin_calibrar' => 'mute'][$item['status']] }}">
                            {{ $item['label'] }}@if($item['next']) · {{ $item['next'] }}@endif
                        </span>
                    </div>
                @endforeach
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @metricScript('dashboard')
@endpush
