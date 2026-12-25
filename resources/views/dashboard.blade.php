@extends('layouts.app')

@section('title', 'Dashboard — Metric v2 Pachabol')

@push('styles')
    @metricStyle('dashboard')
@endpush

@section('content')
@php
    $ring = 2 * M_PI * 76;
    $eqTotal = max(0, (int) $equipment['total']);
    $eqValid = (int) $equipment['counts']['vigente'];
    $eqPct = $eqTotal > 0 ? round($eqValid / $eqTotal * 100) : 0;
    $prjPct = $summary['projects'] > 0 ? round($summary['projects_done'] / $summary['projects'] * 100) : 0;
    $modPct = $summary['modules'] > 0 ? round($summary['modules_done'] / $summary['modules'] * 100) : 0;
@endphp
<div class="db-shell">

    {{-- 1. HERO COMMAND CENTER --}}
    <section class="db-hero db-reveal" style="--delay:0">
        <div class="db-hero-orb db-orb-1" aria-hidden="true"></div>
        <div class="db-hero-orb db-orb-2" aria-hidden="true"></div>

        <div class="db-hero-content">
            <div class="db-eyebrow">
                <span class="db-live-dot" aria-hidden="true"></span>
                <span>Datos en tiempo real · Actualizado {{ $now->format('d/m/Y H:i') }}</span>
            </div>
            <h1>Panel Ejecutivo de Monitoreo</h1>
            <p class="db-hero-sub">
                <strong>{{ number_format($summary['done']) }}</strong> de <strong>{{ number_format($summary['total']) }}</strong> puntos completados en
                <strong>{{ $summary['projects'] }}</strong> proyecto(s).
                @if($summary['pending'] > 0)
                    Quedan <strong>{{ number_format($summary['pending']) }}</strong> pendientes.
                @else
                    Todo el plan de muestreo está al día.
                @endif
            </p>

            <div class="db-hero-pills">
                <span class="db-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                    <span><strong>{{ $summary['records_30d'] }}</strong> mediciones (30d)</span>
                </span>
                <span class="db-pill {{ $riskSummary['alto'] > 0 ? 'is-danger' : 'is-ok' }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <span><strong>{{ $riskSummary['alto'] }}</strong> riesgo alto</span>
                </span>
                <span class="db-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <span><strong>{{ $eqValid }}/{{ $eqTotal }}</strong> equipos vigentes</span>
                </span>
            </div>

            <div class="db-hero-actions">
                <form method="GET" action="{{ route('dashboard') }}" class="db-filter-form">
                    <label for="dbCompanySelect" class="sr-only">Filtrar por empresa</label>
                    <select id="dbCompanySelect" name="empresa" onchange="this.form.submit()" class="db-select">
                        <option value="">Todas las empresas</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" @selected($companyId === $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </form>

                <a href="{{ route('projects.index') }}" class="db-btn-primary">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span>Ver Proyectos</span>
                </a>

                <button type="button" onclick="window.print()" class="db-btn-ghost">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect width="12" height="8" x="6" y="14"/>
                    </svg>
                    <span>Imprimir / PDF</span>
                </button>
            </div>
        </div>

        <div class="db-hero-gauge" role="img" aria-label="Avance global {{ $summary['pct'] }} por ciento">
            <svg viewBox="0 0 184 184">
                <defs>
                    <linearGradient id="dbGaugeGrad" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#22d3ee"/>
                        <stop offset="55%" stop-color="#38bdf8"/>
                        <stop offset="100%" stop-color="#a3e635"/>
                    </linearGradient>
                </defs>
                <circle class="db-gauge-track" cx="92" cy="92" r="76"/>
                <circle class="db-gauge-val" cx="92" cy="92" r="76"
                        stroke-dasharray="{{ $ring }}"
                        stroke-dashoffset="{{ $ring * (1 - min(100, $summary['pct']) / 100) }}"
                        style="--ring-len: {{ $ring }}"/>
            </svg>
            <div class="db-gauge-center">
                <strong><span data-count="{{ $summary['pct'] }}">0</span>%</strong>
                <span>Avance global</span>
            </div>
        </div>
    </section>

    {{-- 2. GRID DE 6 KPIs ANIMADOS --}}
    <section class="db-kpi-grid" aria-label="Indicadores clave">
        <article class="db-kpi-card db-reveal" style="--delay:1; --accent:#0284c7;">
            <div class="db-kpi-top">
                <span class="db-kpi-label">Proyectos</span>
                <span class="db-kpi-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>
                </span>
            </div>
            <div class="db-kpi-value" data-count="{{ $summary['projects'] }}">0</div>
            <div class="db-kpi-meta">{{ $summary['projects_done'] }} completados ({{ $prjPct }}%)</div>
            <div class="db-mini-bar"><i data-width="{{ $prjPct }}"></i></div>
        </article>

        <article class="db-kpi-card db-reveal" style="--delay:2; --accent:#0ea5e9;">
            <div class="db-kpi-top">
                <span class="db-kpi-label">Puntos Terminados</span>
                <span class="db-kpi-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                    </svg>
                </span>
            </div>
            <div class="db-kpi-value" data-count="{{ $summary['done'] }}">0</div>
            <div class="db-kpi-meta">de {{ number_format($summary['total']) }} planificados</div>
            <div class="db-mini-bar"><i data-width="{{ min(100, $summary['pct']) }}"></i></div>
        </article>

        <article class="db-kpi-card db-reveal" style="--delay:3; --accent:#6366f1;">
            <div class="db-kpi-top">
                <span class="db-kpi-label">Módulos Cerrados</span>
                <span class="db-kpi-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/>
                        <rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>
                    </svg>
                </span>
            </div>
            <div class="db-kpi-value" data-count="{{ $summary['modules_done'] }}">0</div>
            <div class="db-kpi-meta">de {{ $summary['modules'] }} · {{ $summary['modules_active'] }} en curso</div>
            <div class="db-mini-bar"><i data-width="{{ $modPct }}"></i></div>
        </article>

        <article class="db-kpi-card db-reveal" style="--delay:4; --accent:#10b981;">
            <div class="db-kpi-top">
                <span class="db-kpi-label">Conformidad Norma</span>
                <span class="db-kpi-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </span>
            </div>
            <div class="db-kpi-value">
                @if($compliance['pct'] === null)
                    —
                @else
                    <span data-count="{{ $compliance['pct'] }}">0</span>%
                @endif
            </div>
            <div class="db-kpi-meta">
                @if($compliance['pct'] === null)
                    Sin evaluaciones con veredicto
                @else
                    {{ $compliance['ok'] }} cumplen · {{ $compliance['fail'] }} exceden
                @endif
            </div>
            <div class="db-mini-bar"><i data-width="{{ $compliance['pct'] ?? 0 }}"></i></div>
        </article>

        <article class="db-kpi-card db-reveal" style="--delay:5; --accent:#f59e0b;">
            <div class="db-kpi-top">
                <span class="db-kpi-label">Registros (30 días)</span>
                <span class="db-kpi-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                </span>
            </div>
            <div class="db-kpi-value" data-count="{{ $summary['records_30d'] }}">0</div>
            <div class="db-kpi-meta">{{ number_format($summary['records']) }} registros totales</div>
            <div class="db-mini-bar"><i data-width="{{ $summary['records'] > 0 ? min(100, round($summary['records_30d'] / $summary['records'] * 100)) : 0 }}"></i></div>
        </article>

        <article class="db-kpi-card db-reveal" style="--delay:6; --accent:#ea580c;">
            <div class="db-kpi-top">
                <span class="db-kpi-label">Equipos Vigentes</span>
                <span class="db-kpi-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </span>
            </div>
            <div class="db-kpi-value" data-count="{{ $eqValid }}">0</div>
            <div class="db-kpi-meta">
                de {{ $eqTotal }} · {{ $equipment['counts']['vencido'] }} vencidos · {{ $equipment['counts']['sin_calibrar'] }} s/calib.
            </div>
            <div class="db-mini-bar"><i data-width="{{ $eqPct }}"></i></div>
        </article>
    </section>

    {{-- 3. FILA PRINCIPAL DE GRÁFICOS (TENDENCIA + CONFORMIDAD GLOBAL) --}}
    <div class="db-grid-main">
        <section class="db-card db-reveal" style="--delay:2">
            <header class="db-card-head">
                <div>
                    <h2>Actividad de Mediciones (6 meses)</h2>
                    <p>Evolución mensual y tendencia acumulada de registros reales</p>
                </div>
                <div class="db-chart-toggle" role="tablist" aria-label="Tipo de gráfico">
                    <button type="button" class="is-active" data-trend-mode="combo" role="tab" aria-selected="true">Barras</button>
                    <button type="button" data-trend-mode="line" role="tab" aria-selected="false">Línea</button>
                </div>
            </header>
            <div class="db-chart-box db-chart-lg">
                <canvas id="dbTrendChart"></canvas>
            </div>
        </section>

        <section class="db-card db-reveal" style="--delay:3">
            <header class="db-card-head">
                <div>
                    <h2>Conformidad Global</h2>
                    <p>Resultados evaluados frente a norma</p>
                </div>
            </header>
            <div class="db-chart-box db-chart-md db-donut-holder">
                <canvas id="dbComplianceDonut"></canvas>
                <div class="db-donut-center">
                    <strong>{{ $compliance['pct'] !== null ? $compliance['pct'] . '%' : '—' }}</strong>
                    <span>cumple</span>
                </div>
            </div>
            <div class="db-stat-split">
                <div class="db-split-item is-good">
                    <span>Cumplen</span>
                    <strong>{{ $compliance['ok'] }}</strong>
                </div>
                <div class="db-split-item is-bad">
                    <span>Exceden</span>
                    <strong>{{ $compliance['fail'] }}</strong>
                </div>
            </div>
        </section>
    </div>

    {{-- 4. FILA DE 3 INSIGHTS VISUALES (CHART.JS) --}}
    <div class="db-grid-three">
        <section class="db-card db-reveal" style="--delay:2">
            <header class="db-card-head">
                <div>
                    <h2>Conformidad por Módulo</h2>
                    <p>Cumplen vs. Exceden LMP</p>
                </div>
            </header>
            @if(empty($compliance['rows']))
                <div class="db-empty-chart">Sin evaluaciones normativas aún.</div>
            @else
                <div class="db-chart-box db-chart-sm">
                    <canvas id="dbComplianceModuleChart"></canvas>
                </div>
            @endif
        </section>

        <section class="db-card db-reveal" style="--delay:3">
            <header class="db-card-head">
                <div>
                    <h2>Calibración de Equipos</h2>
                    <p>{{ $equipment['total'] }} equipos en inventario</p>
                </div>
                <a href="{{ route('equipment.index') }}" class="db-link">Gestionar</a>
            </header>
            <div class="db-chart-box db-chart-sm">
                <canvas id="dbEquipmentChart"></canvas>
            </div>
        </section>

        <section class="db-card db-reveal" style="--delay:4">
            <header class="db-card-head">
                <div>
                    <h2>Riesgos (Ergonomía &amp; Fuego)</h2>
                    <p>REBA, ROSA y Carga de Fuego</p>
                </div>
            </header>
            @if(array_sum($riskSummary) === 0)
                <div class="db-empty-chart">Sin evaluaciones de riesgo registradas.</div>
            @else
                <div class="db-chart-box db-chart-sm">
                    <canvas id="dbRiskChart"></canvas>
                </div>
            @endif
        </section>
    </div>

    {{-- 5. VOLUMEN POR MÓDULO + ALERTAS ACCIONABLES --}}
    <div class="db-grid-two">
        <section class="db-card db-reveal" style="--delay:2">
            <header class="db-card-head">
                <div>
                    <h2>Volumen por Tipo de Módulo</h2>
                    <p>Distribución real de mediciones capturadas</p>
                </div>
            </header>
            @if(empty($moduleBreakdown))
                <div class="db-empty-chart">Aún no existen registros en módulos.</div>
            @else
                <div class="db-chart-box db-chart-md">
                    <canvas id="dbModuleVolumeChart"></canvas>
                </div>
            @endif
        </section>

        <section class="db-card db-reveal" style="--delay:3">
            <header class="db-card-head">
                <div>
                    <h2>Requiere Atención</h2>
                    <p>Prioridades operativas detectadas</p>
                </div>
            </header>
            <div class="db-alerts-list">
                @forelse($alerts as $alert)
                    <a class="db-alert is-{{ $alert['severity'] }}" href="{{ $alert['url'] }}">
                        <span class="db-alert-count">{{ $alert['count'] }}</span>
                        <span class="db-alert-body">
                            <strong>{{ $alert['title'] }}</strong>
                            <small>{{ $alert['detail'] }}</small>
                        </span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <polyline points="9 18 15 12 9 6"/>
                        </svg>
                    </a>
                @empty
                    <div class="db-all-good">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <span>Todo al día. No hay alertas críticas pendientes.</span>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- 6. AVANCE DE PROYECTOS --}}
    <section class="db-card db-reveal" style="--delay:2">
        <header class="db-card-head">
            <div>
                <h2>Avance de Proyectos</h2>
                <p>{{ $summary['done'] }} de {{ $summary['total'] }} puntos completados</p>
            </div>
            <a href="{{ route('projects.index') }}" class="db-link">Ver todos ({{ $summary['projects'] }})</a>
        </header>

        <div class="db-projects-list">
            @forelse($projects as $project)
                <a class="db-project-row" href="{{ route('modules.index', ['project_id' => $project['id']]) }}">
                    <div class="db-project-info">
                        <strong>{{ $project['name'] }}</strong>
                        <span>{{ $project['client'] }} · Resp.: {{ $project['manager'] }}</span>
                    </div>
                    <div class="db-project-progress">
                        <div class="db-progress-meta">
                            <span>{{ $project['modules_done'] }}/{{ $project['modules'] }} módulos · {{ $project['done'] }}/{{ $project['total'] }} pts</span>
                            <strong>{{ $project['pct'] }}%</strong>
                        </div>
                        <div class="db-bar-track"><i data-width="{{ $project['pct'] }}" class="is-{{ $project['tone'] }}"></i></div>
                    </div>
                    <span class="db-badge is-{{ $project['tone'] }}">{{ $project['signal'] }}</span>
                </a>
            @empty
                <div class="db-empty-chart">No hay proyectos registrados.</div>
            @endforelse
        </div>
    </section>

    {{-- 7. RENDIMIENTO DEL EQUIPO + ACTIVIDAD RECIENTE --}}
    <div class="db-grid-two">
        <section class="db-card db-reveal" style="--delay:2">
            <header class="db-card-head">
                <div>
                    <h2>Rendimiento del Equipo</h2>
                    <p>{{ $personnel['assigned'] }} de {{ $personnel['staff'] }} técnicos asignados · {{ $personnel['equipment_used'] }} equipos en uso</p>
                </div>
            </header>
            <div class="db-team-list">
                @forelse($team as $member)
                    <div class="db-member-row">
                        <div class="db-avatar" aria-hidden="true">{{ $member['initials'] }}</div>
                        <div class="db-member-meta">
                            <strong>{{ $member['name'] }}</strong>
                            <small>{{ $member['position'] }} · {{ $member['modules_done'] }}/{{ $member['modules'] }} mód.</small>
                        </div>
                        <div class="db-member-bar">
                            <div class="db-bar-track"><i data-width="{{ $member['pct'] }}"></i></div>
                            <span>{{ $member['done'] }}/{{ $member['total'] }} pts · <b>{{ $member['pct'] }}%</b></span>
                        </div>
                    </div>
                @empty
                    <div class="db-empty-chart">Sin técnicos asignados a módulos.</div>
                @endforelse
            </div>
        </section>

        <section class="db-card db-reveal" style="--delay:3">
            <header class="db-card-head">
                <div>
                    <h2>Actividad Reciente</h2>
                    <p>Últimos registros recibidos en el sistema</p>
                </div>
            </header>
            <div class="db-feed">
                @forelse($recentActivity as $act)
                    <a class="db-feed-item" href="{{ $act['url'] }}">
                        <span class="db-feed-dot" style="background: {{ $act['color'] }}" aria-hidden="true"></span>
                        <div class="db-feed-body">
                            <strong>{{ $act['title'] }}</strong>
                            <small>{{ $act['module'] }} · {{ $act['project'] }}</small>
                        </div>
                        <span class="db-feed-time">{{ $act['ago'] }}</span>
                    </a>
                @empty
                    <div class="db-empty-chart">Aún no hay actividad reciente registrada.</div>
                @endforelse
            </div>
        </section>
    </div>

</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        window.METRIC_DASHBOARD_DATA = @json($chartData);
    </script>
    @metricScript('dashboard')
@endpush
