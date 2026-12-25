/**
 * METRIC_V2 — Dashboard Controller JS (Datos 100% dinámicos desde BD)
 */

function renderSvgSplineChart(rangeKey = '7D') {
    const seriesMap = window.DASHBOARD_CHART_SERIES || {};
    const series = seriesMap[rangeKey] || seriesMap['7D'];
    if (!series || !Array.isArray(series.labels) || series.labels.length === 0) return;

    const labels = series.labels;
    const progressVals = series.progress_pct || [];
    const measVals = series.measurements || [];
    const maxMeas = Math.max(1, ...measVals);

    const n = labels.length;
    const xMin = 50;
    const xMax = 680;
    const yMin = 25;
    const yMax = 215;

    const calcX = (idx) => n <= 1 ? (xMin + xMax) / 2 : xMin + (idx * (xMax - xMin)) / (n - 1);
    const calcYFromPct = (pct) => yMax - (Math.max(0, Math.min(100, pct)) / 100) * (yMax - yMin);
    const calcYFromCount = (cnt) => yMax - (Math.max(0, cnt) / maxMeas) * (yMax - yMin);

    const cyanPts = labels.map((_, i) => ({ x: calcX(i), y: calcYFromPct(progressVals[i] ?? 0) }));
    const limePts = labels.map((_, i) => ({ x: calcX(i), y: calcYFromCount(measVals[i] ?? 0) }));

    const buildSmoothPath = (pts) => {
        if (pts.length === 0) return '';
        let d = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
        for (let i = 1; i < pts.length; i++) {
            const p0 = pts[i - 1];
            const p1 = pts[i];
            const cx = ((p0.x + p1.x) / 2).toFixed(1);
            d += ` C ${cx} ${p0.y.toFixed(1)}, ${cx} ${p1.y.toFixed(1)}, ${p1.x.toFixed(1)} ${p1.y.toFixed(1)}`;
        }
        return d;
    };

    const cyanLine = buildSmoothPath(cyanPts);
    const limeLine = buildSmoothPath(limePts);

    const cyanLineEl = document.getElementById('chartCyanLine');
    const cyanAreaEl = document.getElementById('chartCyanArea');
    const limeLineEl = document.getElementById('chartLimeLine');
    const limeAreaEl = document.getElementById('chartLimeArea');

    if (cyanLineEl) cyanLineEl.setAttribute('d', cyanLine);
    if (cyanAreaEl) cyanAreaEl.setAttribute('d', `${cyanLine} L ${xMax} 220 L ${xMin} 220 Z`);
    if (limeLineEl) limeLineEl.setAttribute('d', limeLine);
    if (limeAreaEl) limeAreaEl.setAttribute('d', `${limeLine} L ${xMax} 220 L ${xMin} 220 Z`);

    const cyanNodes = document.getElementById('chartCyanNodes');
    if (cyanNodes) {
        cyanNodes.innerHTML = cyanPts
            .map((p, i) => `<circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="5"><title>${labels[i]}: ${progressVals[i] ?? 0}% avance</title></circle>`)
            .join('');
    }

    const limeNodes = document.getElementById('chartLimeNodes');
    if (limeNodes) {
        limeNodes.innerHTML = limePts
            .map((p, i) => `<circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="4.5"><title>${labels[i]}: ${measVals[i] ?? 0} mediciones</title></circle>`)
            .join('');
    }

    const xAxisEl = document.getElementById('chartXAxisMarks');
    if (xAxisEl) {
        xAxisEl.innerHTML = labels
            .map((lbl, i) => `<text x="${calcX(i).toFixed(1)}" y="244">${lbl}</text>`)
            .join('');
    }
}

window.handleCompanyFilterChange = function(companyKey) {
    const profiles = window.DASHBOARD_PROFILES || {};
    const data = profiles[companyKey] || profiles.all;

    if (data) {
        const badgeEl = document.getElementById('heroHealthBadge');
        const titleEl = document.getElementById('heroMainTitle');
        const descEl = document.getElementById('heroSubDesc');

        if (badgeEl && data.badge) badgeEl.textContent = data.badge;
        if (titleEl && data.title) titleEl.innerHTML = `<span>${data.title}</span>`;
        if (descEl && data.desc) descEl.textContent = data.desc;
    }

    filterTableByCompany(companyKey);
    triggerChartPulse();
};

function filterTableByCompany(companyKey) {
    const rows = document.querySelectorAll('#dashboardMasterMatrixTable tbody tr[data-company-key]');
    let visible = 0;

    rows.forEach(row => {
        const key = row.getAttribute('data-company-key');
        if (companyKey === 'all' || key === companyKey) {
            row.style.display = '';
            visible++;
        } else {
            row.style.display = 'none';
        }
    });

    const heading = document.getElementById('projectsTableHeading');
    if (heading) {
        heading.textContent = `Proyectos Industriales en Monitoreo (${visible})`;
    }
}

function triggerChartPulse() {
    const svg = document.getElementById('dashboardTelemetrySvg');
    if (svg) {
        svg.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
        svg.style.opacity = '0.4';
        svg.style.transform = 'scaleY(0.97)';
        setTimeout(() => {
            svg.style.opacity = '1';
            svg.style.transform = 'scaleY(1)';
        }, 160);
    }
}

window.handleChartTimeFilter = function(range = '7D', btn = null) {
    if (btn) {
        document.querySelectorAll('.chart-time-pills-group .time-pill').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
    }
    renderSvgSplineChart(range);
    triggerChartPulse();
};

window.handleDateRangePicker = function() {
    if (typeof window.triggerToast === 'function') {
        const lbl = window.DASHBOARD_PERIOD_LABEL || 'Ciclo Activo';
        window.triggerToast('Período activo: ' + lbl, '📅');
    }
};

window.dispatchQuickAction = function(title) {
    if (typeof window.triggerToast === 'function') {
        window.triggerToast('Procesando: ' + title, '⚡');
    }
};

document.addEventListener('DOMContentLoaded', () => {
    renderSvgSplineChart('7D');
});
