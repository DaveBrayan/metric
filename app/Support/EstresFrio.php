<?php

namespace App\Support;

/**
 * Estrés por frío — NB/ISO 11079:2018 (idéntica a ISO 11079:2007)
 * Basado exactamente en el módulo de referencia validado EstresFrio.php.
 */
class EstresFrio
{
    const CLO = 0.155;
    const SIGMA = 5.67e-8;
    const EMIS = 0.97;
    const AR_AD = 0.77;
    const Q_LIM = 40; // 144 kJ/m² = 40 W·h/m²

    public const ACTIVIDADES = [
        ['M' => 65,  'texto' => 'Reposo, sentado'],
        ['M' => 80,  'texto' => 'Trabajo manual ligero: escribir, digitar, dibujar, inspección'],
        ['M' => 100, 'texto' => 'Trabajo con manos y brazos, herramientas pequeñas, conducir, caminar sin prisa'],
        ['M' => 140, 'texto' => 'Manos y brazos a ritmo moderado, montaje de piezas ligeras'],
        ['M' => 165, 'texto' => 'Trabajo sostenido con manos y brazos (clavar, limar), conducir camiones o maquinaria'],
        ['M' => 175, 'texto' => 'Brazos y tronco, martillo neumático, empujar carretillas, caminar 4–5 km/h'],
        ['M' => 230, 'texto' => 'Trabajo intenso: cargar materiales pesados, excavar, caminar 5–6 km/h'],
        ['M' => 290, 'texto' => 'Ritmo casi máximo: hacha, palear rápido, subir escaleras, caminar en nieve'],
        ['M' => 400, 'texto' => 'Muy intenso sostenido: emergencia y rescate (máx. 1–2 h)'],
    ];

    public const VESTIMENTA = [
        ['clo' => 0.5, 'texto' => 'Ropa interior, camisa manga corta, pantalón, medias, zapatos'],
        ['clo' => 0.6, 'texto' => 'Ropa interior, camisa, pantalón, medias, zapatos'],
        ['clo' => 0.7, 'texto' => 'Ropa interior, overol, medias, zapatos'],
        ['clo' => 0.8, 'texto' => 'Ropa interior, camisa, overol, medias, zapatos'],
        ['clo' => 0.9, 'texto' => 'Ropa interior, camisa, pantalón, guardapolvo, medias, zapatos'],
        ['clo' => 1.0, 'texto' => 'Ropa interior, polera, camisa, overol, medias largas, zapatos'],
        ['clo' => 1.1, 'texto' => 'Ropa interior, polera, camisa, pantalón, chaqueta, chaleco, medias, zapatos'],
        ['clo' => 1.3, 'texto' => 'Ropa interior, camisa, pantalón, chaqueta, overol, medias, zapatos'],
        ['clo' => 1.4, 'texto' => 'Polera, ropa interior, pantalón y chaqueta aislantes, medias, zapatos'],
        ['clo' => 1.5, 'texto' => 'Ropa interior, polera, camisa, pantalón, overol aislante, medias largas, zapatos'],
        ['clo' => 1.6, 'texto' => 'Ropa interior, polera, camisa, pantalón, chaqueta, chamarra, gorro, guantes, medias, zapatos'],
        ['clo' => 1.9, 'texto' => 'Ropa interior, polera, camisa, pantalón, chaqueta, chamarra, sobrepantalón, medias, zapatos'],
        ['clo' => 2.0, 'texto' => 'Igual que el anterior + gorro y guantes'],
        ['clo' => 2.2, 'texto' => 'Polera, ropa interior, pantalón y chaqueta aislantes, sobrepantalón, chamarra, medias, zapatos'],
        ['clo' => 2.6, 'texto' => 'Igual que el anterior + gorro y guantes'],
        ['clo' => 3.0, 'texto' => 'Ropa ártica (3 a 4,5 clo)'],
    ];

    private static function psat($t)
    {
        return 0.1333 * exp(18.6686 - 4030.183 / ($t + 235));
    }

    private static function biseccion(callable $f, $lo, $hi)
    {
        $flo = $f($lo);
        for ($i = 0; $i < 200; $i++) {
            $mid = ($lo + $hi) / 2;
            $fmid = $f($mid);
            if (($fmid > 0) === ($flo > 0)) { $lo = $mid; $flo = $fmid; } else { $hi = $mid; }
        }
        return ($lo + $hi) / 2;
    }

    public static function parseMetabolismoValue($raw, ?float $explicitWm2 = null): float
    {
        if ($explicitWm2 !== null && $explicitWm2 > 0) {
            return $explicitWm2;
        }
        if (is_numeric($raw)) {
            return (float) $raw;
        }
        $str = trim((string) $raw);
        if (preg_match('/([0-9]+(?:\.[0-9]+)?)\s*W/i', $str, $m)) {
            return (float) $m[1];
        }
        foreach (self::ACTIVIDADES as $a) {
            if (mb_strtolower($a['texto']) === mb_strtolower($str)) {
                return (float) $a['M'];
            }
        }
        return 140.0;
    }

    public static function parseAislamientoClo($raw, ?float $explicitClo = null): float
    {
        if ($explicitClo !== null && $explicitClo > 0) {
            return $explicitClo;
        }
        if (is_numeric($raw)) {
            return (float) $raw;
        }
        $str = trim((string) $raw);
        if (preg_match('/([0-9]+(?:\.[0-9]+)?)\s*clo/i', $str, $m)) {
            return (float) $m[1];
        }
        foreach (self::VESTIMENTA as $v) {
            if (mb_strtolower($v['texto']) === mb_strtolower($str)) {
                return (float) $v['clo'];
            }
        }
        return 1.5;
    }

    public static function calcular(array $d)
    {
        $avisos = [];
        $ta = (float) $d['ta'];
        $tr = (isset($d['tr']) && $d['tr'] !== '' && $d['tr'] !== null) ? (float) $d['tr'] : $ta;
        if ((!isset($d['tr']) || $d['tr'] === '' || $d['tr'] === null) && isset($d['tg']) && $d['tg'] !== '' && $d['tg'] !== null) {
            $tr = self::trDesdeGlobo((float) $d['tg'], $ta, (float) ($d['va'] ?? 0.4));
        }

        $vaMedida = (float) ($d['va'] ?? 0.4);
        $rh = isset($d['hr']) && $d['hr'] !== '' && $d['hr'] !== null ? (float) $d['hr'] : 50.0;
        $M = (float) ($d['M'] ?? 140);
        $W = (float) ($d['W'] ?? 0);
        $clo = (float) ($d['clo'] ?? 1.5);
        $ap = (float) ($d['ap'] ?? 8) ?: 8;
        $vw = (float) ($d['vw'] ?? 0);

        $aplica = ($ta <= 10.0);
        if (!$aplica) $avisos[] = 'La temperatura del aire es mayor a 10 °C: la norma ISO 11079 no aplica (no hay estrés por frío según este método).';
        if ($vaMedida < 0.4) $avisos[] = 'Velocidad del aire menor a 0,4 m/s: se usa 0,4 m/s (mínimo de la norma).';
        if ($vaMedida > 18) $avisos[] = 'Velocidad del aire mayor a 18 m/s: se usa 18 m/s (máximo de la norma).';
        if ($clo < 0.5) $avisos[] = 'Ropa con menos de 0,5 clo: fuera del rango recomendado por la norma.';
        if ($M < 58 || $M > 400) $avisos[] = 'Tasa metabólica fuera de 58–400 W/m²: se ajusta al límite.';

        $M = min(max($M, 58), 400);
        $va = min(max($vaMedida, 0.4), 18);
        $w = min(max($vw, 0.0052 * ($M - 58)), 0.7);

        $Icl = $clo * self::CLO;
        $Ia = 0.092 * exp(-0.15 * $va - 0.22 * $w) - 0.0045;
        $corr = 0.54 * exp(0.075 * log($ap) - 0.15 * $va - 0.22 * $w) - 0.06 * log($ap) + 0.5;

        $Tex = 29 + 0.2 * $ta;
        $Pex = self::psat($Tex);
        $Pa = ($rh / 100) * self::psat($ta);
        // Humedad absoluta g/m³ desde presión parcial de vapor Pa (kPa)
        $humAbsGm3 = round((2166.74 * $Pa) / max(1.0, $ta + 273.15), 2);

        $hrad = function ($Tcl) use ($tr) {
            if (abs($Tcl - $tr) < 1e-6) $Tcl = $tr + 1e-6;
            return self::SIGMA * self::EMIS * self::AR_AD * (pow(273 + $Tcl, 4) - pow(273 + $tr, 4)) / ($Tcl - $tr);
        };

        $fclUsada = 1 + 1.97 * $Icl;
        $Iclr = ($Icl + 0.085 / $fclUsada) * $corr - $Ia / $fclUsada;

        $nivel = function ($tipo) use ($M, $W, $ta, $tr, $Ia, $corr, $Pex, $Pa, $Tex, $Iclr, $fclUsada, $hrad) {
            $Tsk = $tipo === 'min' ? 33.34 - 0.0354 * $M : 35.7 - 0.0285 * $M;
            $wet = $tipo === 'min' ? 0.06 : 0.001 * $M;
            $Psk = self::psat($Tsk);
            $Hres = 1.73e-2 * $M * ($Pex - $Pa) + 1.4e-3 * $M * ($Tex - $ta);

            $balance = function ($I) use ($M, $W, $ta, $tr, $Ia, $Tsk, $wet, $Psk, $Pa, $Hres, $hrad) {
                $fcl = 1 + 1.97 * $I;
                $Rt = (0.06 / 0.38) * ($Ia + $I);
                $E = $wet * ($Psk - $Pa) / $Rt;
                $Tcl = $Tsk - $I * ($M - $W - $E - $Hres);
                $hr = $hrad($Tcl);
                $hc = 1 / $Ia - $hr;
                return $M - $W - $E - $Hres - $fcl * $hr * ($Tcl - $tr) - $fcl * $hc * ($Tcl - $ta);
            };
            $I = self::biseccion($balance, 0.0001, 3);
            $fclI = 1 + 1.97 * $I;
            $IclReq = (($I + $Ia / $fclI) / $corr - 0.085 / $fclI);

            $balS = function ($S) use ($M, $W, $ta, $tr, $Ia, $Tsk, $wet, $Psk, $Pa, $Hres, $hrad, $Iclr, $fclUsada) {
                $Rt = (0.06 / 0.38) * ($Ia + $Iclr);
                $E = $wet * ($Psk - $Pa) / $Rt;
                $Tcl = $Tsk - $Iclr * ($M - $W - $E - $Hres - $S);
                $hr = $hrad($Tcl);
                $hc = 1 / $Ia - $hr;
                return $M - $W - $E - $Hres - $fclUsada * $hr * ($Tcl - $tr) - $fclUsada * $hc * ($Tcl - $ta) - $S;
            };
            $S = self::biseccion($balS, -1000, 1000);
            $Dlim = $S < 0 ? self::Q_LIM / -$S : null;

            return [
                'IREQ_clo' => $I / self::CLO,
                'ropaBasicaRequerida_clo' => $IclReq / self::CLO,
                'S_Wm2' => $S,
                'Dlim_h' => $Dlim,
                'Dlim_texto' => ($Dlim === null || $Dlim > 8) ? 'Más de 8 h' : self::formatoHoras($Dlim),
            ];
        };

        $min = $nivel('min');
        $neu = $nivel('neu');
        $IclrClo = $Iclr / self::CLO;

        if (!$aplica) {
            $evaluacion = 'No aplica (ta > 10 °C)';
            $accion = 'Temperatura superior a 10 °C: la norma NB/ISO 11079 no aplica estrés por frío.';
        } elseif ($IclrClo > $neu['IREQ_clo']) {
            $evaluacion = 'Ropa más que suficiente';
            $accion = 'Riesgo de sudoración y sobrecalentamiento. Reducir el aislamiento de la ropa.';
        } elseif ($IclrClo >= $min['IREQ_clo']) {
            $evaluacion = 'Ropa adecuada';
            $accion = 'Sensación de "ligeramente frío" a "neutro". No se requiere acción (evaluar enfriamiento local).';
        } else {
            $evaluacion = 'Ropa insuficiente';
            $accion = 'Riesgo de hipotermia progresiva. Aumentar el aislamiento de la ropa o limitar la exposición al tiempo máximo indicado.';
        }

        $v10 = $vaMedida * 1.5 * 3.6;
        $twc = null;
        $riesgoViento = 'No aplica';
        if ($v10 > 0) {
            $k = pow($v10, 0.16);
            $twc = 13.12 + 0.6215 * $ta - 11.37 * $k + 0.3965 * $ta * $k;
            $riesgoViento = self::clasificarTwc($twc);
        }

        if (!$aplica) $respiratorio = 'No aplica';
        elseif ($ta < ($M <= 115 ? -40 : -30)) $respiratorio = 'Protección respiratoria muy recomendada';
        elseif ($ta < ($M <= 115 ? -20 : -15)) $respiratorio = 'Se recomienda protección respiratoria';
        else $respiratorio = 'Sin riesgo respiratorio por frío';

        $dleMinMin = ($min['Dlim_h'] !== null) ? (int) round($min['Dlim_h'] * 60) : null;
        $dleNeuMin = ($neu['Dlim_h'] !== null) ? (int) round($neu['Dlim_h'] * 60) : null;

        // Tiempo de recuperación cálida (Drec) cuando Dlim limita exposición continua (< 8h) y aplica ISO 11079
        $drecMin = 0;
        if ($aplica && $neu['Dlim_h'] !== null && $neu['Dlim_h'] <= 8.0) {
            // Balance en ambiente templado de recuperación (22 °C, M=65 W/m², va=0.2) para reponer Q_lim=40 W·h/m²
            $drecMin = (int) max(10, min(60, round(self::Q_LIM / max(25.0, abs((float) $neu['S_Wm2'])) * 30)));
        }

        return [
            'aplica' => $aplica,
            'entradasUsadas' => ['ta' => $ta, 'tr' => $tr, 'va' => $va, 'va_medida' => $vaMedida, 'hr' => $rh, 'M' => $M, 'W' => $W, 'clo' => $clo, 'ap' => $ap, 'vw' => $w],
            'auxiliares' => [
                'w_wm2' => $W,
                'vw_ms' => round($w, 4),
                'pa_kpa' => round($Pa, 4),
                'hum_abs_gm3' => $humAbsGm3,
            ],
            'ropaUsadaResultante_clo' => $IclrClo,
            'minimo' => $min,
            'neutro' => $neu,
            'dle_min_min' => $dleMinMin,
            'dle_neu_min' => $dleNeuMin,
            'drec_min' => $drecMin,
            'evaluacion' => $evaluacion,
            'estado_frio' => $evaluacion,
            'is_compliant' => (!$aplica || $evaluacion !== 'Ropa insuficiente'),
            'accion' => $accion,
            'tiempoMaximoExposicion' => $aplica ? $neu['Dlim_texto'] : 'No aplica (ta > 10 °C)',
            'twc_C' => $twc,
            'riesgoViento' => $riesgoViento,
            'respiratorio' => $respiratorio,
            'avisos' => $avisos,
        ];
    }

    /** Temperatura radiante media desde termómetro de globo de 15 cm (ISO 7726). */
    public static function trDesdeGlobo($tg, $ta, $va)
    {
        $va = max((float) $va, 0.1);
        return pow(pow($tg + 273, 4) + 2.5e8 * pow($va, 0.6) * ($tg - $ta), 0.25) - 273;
    }

    private static function clasificarTwc($t)
    {
        if ($t > -10) return 'Sin riesgo de congelación';
        if ($t >= -24) return 'Clase 1 — Frío molesto';
        if ($t >= -34) return 'Clase 2 — Muy frío, riesgo de congelación de la piel';
        if ($t > -60) return 'Clase 3 — Frío intenso, riesgo de congelación en 10 min';
        return 'Clase 4 — Frío extremo, riesgo de congelación en 2 min';
    }

    private static function formatoHoras($h)
    {
        $hh = (int) floor($h);
        $mm = (int) round(($h - $hh) * 60);
        if ($mm === 60) { $hh++; $mm = 0; }
        return $hh . ' h ' . str_pad((string) $mm, 2, '0', STR_PAD_LEFT) . ' min';
    }
}
