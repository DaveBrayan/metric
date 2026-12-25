<?php

namespace App\Support;

class GeoUtmHelper
{
    /**
     * Calcula automáticamente la zona UTM + banda de latitud (MGRS) desde latitud y longitud WGS84.
     * Retorna null si las coordenadas están vacías o son inválidas (0, 0).
     */
    public static function zoneFromLatLng(?float $lat, ?float $lng): ?string
    {
        if ($lat === null || $lng === null) {
            return null;
        }
        if (abs($lat) < 0.00001 && abs($lng) < 0.00001) {
            return null;
        }
        if ($lat < -80.0 || $lat > 84.0 || $lng < -180.0 || $lng > 180.0) {
            return null;
        }

        $zoneNumber = (int) floor(($lng + 180.0) / 6.0) + 1;

        // Excepciones estándar UTM para Noruega y Svalbard
        if ($lat >= 56.0 && $lat < 64.0 && $lng >= 3.0 && $lng < 12.0) {
            $zoneNumber = 32;
        }
        if ($lat >= 72.0 && $lat < 84.0) {
            if ($lng >= 0.0 && $lng < 9.0) {
                $zoneNumber = 31;
            } elseif ($lng >= 9.0 && $lng < 21.0) {
                $zoneNumber = 33;
            } elseif ($lng >= 21.0 && $lng < 33.0) {
                $zoneNumber = 35;
            } elseif ($lng >= 33.0 && $lng < 42.0) {
                $zoneNumber = 37;
            }
        }

        $letters = 'CDEFGHJKLMNPQRSTUVWX';
        $bandIndex = (int) floor(($lat + 80.0) / 8.0);
        if ($bandIndex >= strlen($letters)) {
            $bandIndex = strlen($letters) - 1;
        } elseif ($bandIndex < 0) {
            $bandIndex = 0;
        }

        return $zoneNumber . $letters[$bandIndex];
    }

    /**
     * Devuelve la zona UTM explícita si existe, o la calcula automáticamente desde lat/lng.
     * Si no existen datos GPS ni zona explícita, retorna null (sin valores por defecto fijos).
     */
    public static function resolveZone(?string $explicitZone, ?float $lat = null, ?float $lng = null): ?string
    {
        $clean = is_string($explicitZone) ? strtoupper(trim($explicitZone)) : '';
        if ($clean !== '' && $clean !== '—' && $clean !== '-') {
            return $clean;
        }

        return self::zoneFromLatLng($lat, $lng);
    }

    /**
     * Convierte coordenadas UTM (Este, Norte, Zona) a Latitud y Longitud WGS84.
     * Requiere easting, northing y zona UTM válida; retorna null si no son suficientes.
     */
    public static function utmToLatLng(?float $easting, ?float $northing, ?string $zoneStr): ?array
    {
        if ($easting === null || $northing === null || $easting == 0.0 || $northing == 0.0) {
            return null;
        }

        $zoneStr = trim((string) $zoneStr);
        if ($zoneStr === '' || $zoneStr === '—' || $zoneStr === '-') {
            return null;
        }

        if (!preg_match('/(\d+)\s*([A-Za-z]?)/', $zoneStr, $m)) {
            return null;
        }

        $zoneNum = (int) ($m[1] ?? 0);
        if ($zoneNum < 1 || $zoneNum > 60) {
            return null;
        }
        $zoneLetter = strtoupper($m[2] ?? 'K');
        $isSouth = $zoneLetter === '' || ord($zoneLetter) < ord('N');

        $a = 6378137.0;
        $f = 1.0 / 298.257223563;
        $b = $a * (1.0 - $f);
        $e = sqrt(($a * $a - $b * $b) / ($a * $a));
        $ePrime = sqrt(($a * $a - $b * $b) / ($b * $b));
        $k0 = 0.9996;

        $x = $easting - 500000.0;
        $y = $isSouth ? ($northing - 10000000.0) : $northing;

        $mArc = $y / $k0;
        $e2 = $e * $e;
        $e4 = $e2 * $e2;
        $e6 = $e4 * $e2;
        $e1 = (1.0 - sqrt(1.0 - $e2)) / (1.0 + sqrt(1.0 - $e2));

        $mu = $mArc / ($a * (1.0 - $e2 / 4.0 - 3.0 * $e4 / 64.0 - 5.0 * $e6 / 256.0));
        $phi1 = $mu
            + (3.0 * $e1 / 2.0 - 27.0 * pow($e1, 3) / 32.0) * sin(2.0 * $mu)
            + (21.0 * $e1 * $e1 / 16.0 - 55.0 * pow($e1, 4) / 32.0) * sin(4.0 * $mu)
            + (151.0 * pow($e1, 3) / 96.0) * sin(6.0 * $mu)
            + (1097.0 * pow($e1, 4) / 512.0) * sin(8.0 * $mu);

        $sinPhi1 = sin($phi1);
        $cosPhi1 = cos($phi1);
        $tanPhi1 = tan($phi1);

        $n1 = $a / sqrt(1.0 - $e2 * $sinPhi1 * $sinPhi1);
        $t1 = $tanPhi1 * $tanPhi1;
        $c1 = $ePrime * $ePrime * $cosPhi1 * $cosPhi1;
        $r1 = $a * (1.0 - $e2) / pow(1.0 - $e2 * $sinPhi1 * $sinPhi1, 1.5);
        $d = $x / ($n1 * $k0);

        $d2 = $d * $d;
        $d3 = $d2 * $d;
        $d4 = $d2 * $d2;
        $d5 = $d4 * $d;
        $d6 = $d4 * $d2;

        $latRad = $phi1 - ($n1 * $tanPhi1 / $r1) * (
            $d2 / 2.0
            - (5.0 + 3.0 * $t1 + 10.0 * $c1 - 4.0 * $c1 * $c1 - 9.0 * $ePrime * $ePrime) * $d4 / 24.0
            + (61.0 + 90.0 * $t1 + 298.0 * $c1 + 45.0 * $t1 * $t1 - 252.0 * $ePrime * $ePrime - 3.0 * $c1 * $c1) * $d6 / 720.0
        );

        $lonOriginDeg = ($zoneNum - 1) * 6 - 180 + 3;
        $lonRad = ($d
            - (1.0 + 2.0 * $t1 + $c1) * $d3 / 6.0
            + (5.0 - 2.0 * $c1 + 28.0 * $t1 - 3.0 * $c1 * $c1 + 8.0 * $ePrime * $ePrime + 24.0 * $t1 * $t1) * $d5 / 120.0
        ) / $cosPhi1;

        return [
            'lat' => rad2deg($latRad),
            'lng' => $lonOriginDeg + rad2deg($lonRad),
        ];
    }

    /**
     * Formatea una cadena de ubicación legible sin inyectar una zona UTM falsa si no existe.
     */
    public static function formatLocationText(?float $easting, ?float $northing, ?string $zone): ?string
    {
        if ($easting === null || $northing === null) {
            return null;
        }
        $z = trim((string) $zone);
        $base = 'E: ' . round($easting, 2) . ', N: ' . round($northing, 2);
        return $z !== '' ? ($base . ', Z: ' . strtoupper($z)) : $base;
    }
}
