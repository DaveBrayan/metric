<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Metric v2 - Pachabol')</title>
    
    <!-- Favicon & App Icons -->
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('img/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo.png') }}">
    
    <!-- Google Fonts: Plus Jakarta Sans & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- SweetAlert2 Modern UI -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Auto-Sync Zero-Build Design System & Scripts -->
    @if (file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        @metricStyle('app')
        @metricScript('app')
    @endif
    @stack('styles')
</head>
<body>
    <!-- Ambient Diffused Mesh Background -->
    <div class="ambient-mesh">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <div class="app-layout">
        <!-- Modern Animated Sidebar -->
        @include('components.sidebar')

        <!-- Main Flow -->
        <div class="main-content-flow">
            <!-- Topbar -->
            @include('components.topbar')

            <!-- Container Page Content -->
            <main class="page-container">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Wow Toast Notification Element -->
    <div class="wow-toast" id="wowToast">
        <span id="toastIconSymbol">✨</span>
        <span id="toastTextContent">Notificación interactiva</span>
    </div>

    <script>
        window.MetricGeo = (function () {
            function zoneFromLatLng(lat, lng) {
                lat = parseFloat(lat);
                lng = parseFloat(lng);
                if (isNaN(lat) || isNaN(lng)) return '';
                if (Math.abs(lat) < 0.00001 && Math.abs(lng) < 0.00001) return '';
                if (lat < -80 || lat > 84 || lng < -180 || lng > 180) return '';

                let zoneNumber = Math.floor((lng + 180) / 6) + 1;
                if (lat >= 56 && lat < 64 && lng >= 3 && lng < 12) zoneNumber = 32;
                if (lat >= 72 && lat < 84) {
                    if (lng >= 0 && lng < 9) zoneNumber = 31;
                    else if (lng >= 9 && lng < 21) zoneNumber = 33;
                    else if (lng >= 21 && lng < 33) zoneNumber = 35;
                    else if (lng >= 33 && lng < 42) zoneNumber = 37;
                }
                const letters = 'CDEFGHJKLMNPQRSTUVWX';
                let bandIndex = Math.floor((lat + 80) / 8);
                if (bandIndex >= letters.length) bandIndex = letters.length - 1;
                if (bandIndex < 0) bandIndex = 0;
                return zoneNumber + letters.charAt(bandIndex);
            }

            function latLngToUtm(lat, lng) {
                lat = parseFloat(lat);
                lng = parseFloat(lng);
                const zone = zoneFromLatLng(lat, lng);
                if (!zone) return null;

                const zoneNumber = parseInt(zone, 10);
                const a = 6378137.0;
                const f = 1.0 / 298.257223563;
                const b = a * (1.0 - f);
                const e = Math.sqrt((a * a - b * b) / (a * a));
                const ePrimeSq = (a * a - b * b) / (b * b);
                const k0 = 0.9996;

                const latRad = lat * Math.PI / 180.0;
                const lonRad = lng * Math.PI / 180.0;
                const lonOriginDeg = (zoneNumber - 1) * 6 - 180 + 3;
                const lonOriginRad = lonOriginDeg * Math.PI / 180.0;

                const sinLat = Math.sin(latRad);
                const cosLat = Math.cos(latRad);
                const tanLat = Math.tan(latRad);

                const n = a / Math.sqrt(1 - e * e * sinLat * sinLat);
                const t = tanLat * tanLat;
                const c = ePrimeSq * cosLat * cosLat;
                const bigA = cosLat * (lonRad - lonOriginRad);

                const e2 = e * e, e4 = e2 * e2, e6 = e4 * e2;
                const m = a * (
                    (1 - e2 / 4 - 3 * e4 / 64 - 5 * e6 / 256) * latRad
                    - (3 * e2 / 8 + 3 * e4 / 32 + 45 * e6 / 1024) * Math.sin(2 * latRad)
                    + (15 * e4 / 256 + 45 * e6 / 1024) * Math.sin(4 * latRad)
                    - (35 * e6 / 3072) * Math.sin(6 * latRad)
                );

                const easting = k0 * n * (
                    bigA
                    + (1 - t + c) * Math.pow(bigA, 3) / 6
                    + (5 - 18 * t + t * t + 72 * c - 58 * ePrimeSq) * Math.pow(bigA, 5) / 120
                ) + 500000.0;

                let northing = k0 * (
                    m + n * tanLat * (
                        bigA * bigA / 2
                        + (5 - t + 9 * c + 4 * c * c) * Math.pow(bigA, 4) / 24
                        + (61 - 58 * t + t * t + 600 * c - 330 * ePrimeSq) * Math.pow(bigA, 6) / 720
                    )
                );
                if (lat < 0) northing += 10000000.0;

                return { zone, easting, northing, lat, lng };
            }

            function resolveZone(explicitZone, lat, lng) {
                const clean = String(explicitZone || '').trim().toUpperCase();
                if (clean && clean !== '—' && clean !== '-') return clean;
                return zoneFromLatLng(lat, lng);
            }

            return { zoneFromLatLng, latLngToUtm, resolveZone };
        })();

        // Auto-calcula la zona UTM cuando se editan campos de latitud/longitud
        document.addEventListener('change', function (ev) {
            const target = ev.target;
            if (!target || !target.id) return;
            const match = target.id.match(/^(create|edit)_(latitude|longitude)$/);
            if (!match) return;
            const prefix = match[1];
            const latEl = document.getElementById(prefix + '_latitude');
            const lngEl = document.getElementById(prefix + '_longitude');
            const zEl = document.getElementById(prefix + '_utm_zone') || document.getElementById(prefix + '_zona_banda');
            if (latEl && lngEl && zEl) {
                const z = window.MetricGeo.zoneFromLatLng(latEl.value, lngEl.value);
                if (z) zEl.value = z;
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
