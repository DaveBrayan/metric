/** METRIC_V2 — Dashboard: conteo animado y filtro de módulos */
(function () {
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.dx [data-count]').forEach((el) => {
            const target = parseFloat(el.dataset.count) || 0;
            const decimals = Number.isInteger(target) ? 0 : 1;
            let start = null;
            const step = (time) => {
                start = start ?? time;
                const t = Math.min(1, (time - start) / 1100);
                el.textContent = (target * (1 - Math.pow(1 - t, 3))).toFixed(decimals);
                if (t < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        });
    }

    const tabs = document.querySelectorAll('.dx-tabs button');
    tabs.forEach((tab) => tab.addEventListener('click', () => {
        tabs.forEach((other) => other.classList.toggle('is-on', other === tab));
        let visible = 0;
        document.querySelectorAll('.dx-modules li').forEach((item) => {
            item.hidden = tab.dataset.filter !== 'all' && item.dataset.state !== tab.dataset.filter;
            if (!item.hidden) visible++;
        });
        document.getElementById('dxNoModules').hidden = visible > 0;
    }));
})();
