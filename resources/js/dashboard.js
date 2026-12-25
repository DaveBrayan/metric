/** METRIC_V2 — Dashboard: conteo animado de cifras */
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
})();
