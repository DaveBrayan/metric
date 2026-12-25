/**
 * METRIC_V2 — Executive Analytics Dashboard (Chart.js + Animations)
 */
(function () {
    'use strict';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const data = window.METRIC_DASHBOARD_DATA || {};

    // 1. Animated count-ups
    document.querySelectorAll('.db-shell [data-count]').forEach((el) => {
        const target = parseFloat(el.dataset.count) || 0;
        const decimals = Number.isInteger(target) ? 0 : 1;
        if (reducedMotion) {
            el.textContent = target.toFixed(decimals);
            return;
        }
        let start = null;
        const duration = 1100;
        const step = (ts) => {
            if (start === null) start = ts;
            const p = Math.min(1, (ts - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = (target * eased).toFixed(decimals);
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });

    // 2. Animated horizontal progress bars
    const animateBars = () => {
        document.querySelectorAll('.db-shell [data-width]').forEach((bar) => {
            const w = Math.max(0, Math.min(100, parseFloat(bar.dataset.width) || 0));
            bar.style.width = w + '%';
        });
    };
    if (reducedMotion) animateBars();
    else setTimeout(animateBars, 120);

    // 3. Chart.js Visualizations
    if (!window.Chart) return;

    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
    Chart.defaults.color = '#475569';
    Chart.defaults.animation = reducedMotion ? false : { duration: 950, easing: 'easeOutQuart' };

    const tooltipOpts = {
        backgroundColor: '#0f172a',
        titleColor: '#f8fafc',
        bodyColor: '#cbd5e1',
        padding: 11,
        cornerRadius: 10,
        displayColors: true,
        boxPadding: 5
    };

    // 3a. Main Monthly Trend Chart (Combo / Line toggle)
    let trendChart = null;
    const trendCanvas = document.getElementById('dbTrendChart');
    const monthly = Array.isArray(data.monthly) ? data.monthly : [];
    const cumulative = Array.isArray(data.cumulative) ? data.cumulative : [];

    const renderTrendChart = (mode) => {
        if (!trendCanvas) return;
        const ctx = trendCanvas.getContext('2d');
        if (trendChart) trendChart.destroy();

        const barGrad = ctx.createLinearGradient(0, 0, 0, 260);
        barGrad.addColorStop(0, 'rgba(2, 132, 199, 0.92)');
        barGrad.addColorStop(1, 'rgba(34, 211, 238, 0.45)');

        const areaGrad = ctx.createLinearGradient(0, 0, 0, 260);
        areaGrad.addColorStop(0, 'rgba(2, 132, 199, 0.32)');
        areaGrad.addColorStop(1, 'rgba(2, 132, 199, 0.01)');

        const labels = monthly.map((m) => m.label);
        const counts = monthly.map((m) => m.count);

        const datasets = mode === 'line'
            ? [
                {
                    label: 'Mediciones del mes',
                    data: counts,
                    borderColor: '#0284c7',
                    backgroundColor: areaGrad,
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 4.5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#0284c7',
                    pointBorderWidth: 2.5
                },
                {
                    label: 'Acumulado 6m',
                    data: cumulative,
                    borderColor: '#65a30d',
                    backgroundColor: 'transparent',
                    borderDash: [6, 4],
                    tension: 0.35,
                    borderWidth: 2.2,
                    pointRadius: 3.5,
                    pointBackgroundColor: '#65a30d'
                }
            ]
            : [
                {
                    type: 'bar',
                    label: 'Mediciones del mes',
                    data: counts,
                    backgroundColor: barGrad,
                    hoverBackgroundColor: '#0284c7',
                    borderRadius: 8,
                    maxBarThickness: 38
                },
                {
                    type: 'line',
                    label: 'Acumulado 6m',
                    data: cumulative,
                    borderColor: '#65a30d',
                    backgroundColor: '#65a30d',
                    tension: 0.38,
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }
            ];

        trendChart = new Chart(ctx, {
            type: mode === 'line' ? 'line' : 'bar',
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: tooltipOpts
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#f1f5f9' },
                        border: { display: false }
                    }
                }
            }
        });
    };

    renderTrendChart('combo');

    document.querySelectorAll('[data-trend-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-trend-mode]').forEach((b) => {
                b.classList.remove('is-active');
                b.setAttribute('aria-selected', 'false');
            });
            btn.classList.add('is-active');
            btn.setAttribute('aria-selected', 'true');
            renderTrendChart(btn.dataset.trendMode);
        });
    });

    // 3b. Global Compliance Doughnut
    const compCanvas = document.getElementById('dbComplianceDonut');
    if (compCanvas && data.complianceTotal) {
        const ok = data.complianceTotal.ok || 0;
        const fail = data.complianceTotal.fail || 0;
        const hasData = (ok + fail) > 0;
        new Chart(compCanvas, {
            type: 'doughnut',
            data: {
                labels: hasData ? ['Cumplen', 'Exceden'] : ['Sin datos'],
                datasets: [{
                    data: hasData ? [ok, fail] : [1],
                    backgroundColor: hasData ? ['#10b981', '#e11d48'] : ['#e2e8f0'],
                    hoverOffset: hasData ? 8 : 0,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: { legend: { display: false }, tooltip: { ...tooltipOpts, enabled: hasData } }
            }
        });
    }

    // 3c. Compliance by Module (Horizontal Stacked Bar)
    const modCompCanvas = document.getElementById('dbComplianceModuleChart');
    const modCompRows = Array.isArray(data.complianceByModule) ? data.complianceByModule : [];
    if (modCompCanvas && modCompRows.length) {
        new Chart(modCompCanvas, {
            type: 'bar',
            data: {
                labels: modCompRows.map((r) => r.name),
                datasets: [
                    { label: 'Cumplen', data: modCompRows.map((r) => r.ok), backgroundColor: '#10b981', borderRadius: 4 },
                    { label: 'Exceden', data: modCompRows.map((r) => r.fail), backgroundColor: '#e11d48', borderRadius: 4 }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: tooltipOpts
                },
                scales: {
                    x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                    y: { stacked: true, grid: { display: false }, border: { display: false } }
                }
            }
        });
    }

    // 3d. Equipment Calibration Doughnut
    const eqCanvas = document.getElementById('dbEquipmentChart');
    if (eqCanvas && data.equipment) {
        const eq = data.equipment;
        const vals = [eq.vigente || 0, eq.por_vencer || 0, eq.vencido || 0, eq.sin_calibrar || 0];
        const hasEq = vals.some((v) => v > 0);
        new Chart(eqCanvas, {
            type: 'doughnut',
            data: {
                labels: hasEq ? ['Vigentes', 'Por vencer', 'Vencidos', 'Sin calibrar'] : ['Sin equipos'],
                datasets: [{
                    data: hasEq ? vals : [1],
                    backgroundColor: hasEq ? ['#10b981', '#f59e0b', '#e11d48', '#cbd5e1'] : ['#e2e8f0'],
                    hoverOffset: hasEq ? 6 : 0,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 10 } },
                    tooltip: { ...tooltipOpts, enabled: hasEq }
                }
            }
        });
    }

    // 3e. Risks Bar Chart (REBA, ROSA, Fuego)
    const riskCanvas = document.getElementById('dbRiskChart');
    if (riskCanvas && data.risks) {
        const r = data.risks;
        new Chart(riskCanvas, {
            type: 'bar',
            data: {
                labels: ['Bajo', 'Medio', 'Alto'],
                datasets: [{
                    label: 'Evaluaciones',
                    data: [r.bajo || 0, r.medio || 0, r.alto || 0],
                    backgroundColor: ['#10b981', '#f59e0b', '#e11d48'],
                    borderRadius: 10,
                    maxBarThickness: 46
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: tooltipOpts },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } }
                }
            }
        });
    }

    // 3f. Module Volume Horizontal Bar Chart
    const volCanvas = document.getElementById('dbModuleVolumeChart');
    const volRows = Array.isArray(data.moduleBreakdown) ? data.moduleBreakdown : [];
    if (volCanvas && volRows.length) {
        new Chart(volCanvas, {
            type: 'bar',
            data: {
                labels: volRows.map((m) => m.label),
                datasets: [{
                    label: 'Registros',
                    data: volRows.map((m) => m.count),
                    backgroundColor: volRows.map((m) => m.color),
                    borderRadius: 8,
                    maxBarThickness: 26
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: tooltipOpts },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                    y: { grid: { display: false }, border: { display: false } }
                }
            }
        });
    }
})();
