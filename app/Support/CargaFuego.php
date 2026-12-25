<?php

namespace App\Support;

/**
 * Carga de fuego ponderada por ÁREA — NB 58005 / Documento 4 unificado.
 * Basado exactamente en Metric_para_Deivid/codigo_carga_fuego/CargaFuego.php:
 *   Qp = ( Σ peso + Σ producción + Σ almacenamiento ) / A × Ra   [Mcal/m²]
 *   Ra del área = el MAYOR Ra entre sus ítems, aplicado una sola vez.
 */
class CargaFuego
{
    public const MCAL_A_MJ = 4.184;

    public const TIPOS = [
        'peso'           => ['unidad' => 'Mcal/kg', 'campos' => ['cantidad', 'peso_kg', 'valor']],
        'produccion'     => ['unidad' => 'Mcal/m²', 'campos' => ['cantidad', 'largo', 'ancho', 'valor']],
        'almacenamiento' => ['unidad' => 'Mcal/m³', 'campos' => ['cantidad', 'largo', 'ancho', 'alto', 'valor']],
    ];

    public const NIVELES = [
        [100,  1, 'BAJO'],
        [200,  2, 'BAJO'],
        [300,  3, 'MEDIO'],
        [400,  4, 'MEDIO'],
        [800,  5, 'MEDIO'],
        [1600, 6, 'ALTO'],
        [3200, 7, 'ALTO'],
        [INF,  8, 'ALTO'],
    ];

    public const CI = [
        ['valor' => 1.0, 'texto' => 'Bajo (combustibilidad baja)'],
        ['valor' => 1.3, 'texto' => 'Medio (combustibilidad media)'],
        ['valor' => 1.6, 'texto' => 'Alto (combustibilidad alta, inflamables)'],
    ];

    public const RA = [
        ['valor' => 1.0, 'texto' => 'Bajo'],
        ['valor' => 1.5, 'texto' => 'Medio'],
        ['valor' => 3.0, 'texto' => 'Alto'],
    ];

    private static function num($x): ?float
    {
        return ($x === null || $x === '') ? null : (float) $x;
    }

    public static function calcular(array $area): array
    {
        $errores = [];
        $avisos = [];
        $A = self::num($area['superficie_m2'] ?? null);
        if ($A === null && self::num($area['largo'] ?? null) && self::num($area['ancho'] ?? null)) {
            $A = (float) $area['largo'] * (float) $area['ancho'];
        }
        if (!$A || $A <= 0) {
            $errores[] = 'El área no tiene superficie (largo × ancho).';
        }

        // Ra del área = el mayor Ra entre sus ítems (y el del área, si se indicó)
        $listaRa = [];
        foreach (($area['items'] ?? []) as $i => $it) {
            $r = self::num($it['Ra'] ?? ($it['ra'] ?? null));
            if ($r === null) {
                continue;
            }
            $listaRa[] = $r;
            if (!in_array($r, [1.0, 1.5, 3.0], true)) {
                $avisos[] = 'Ítem ' . ($i + 1) . ": Ra = $r no es un valor de la tabla (1,0 / 1,5 / 3,0).";
            }
        }
        if (self::num($area['Ra'] ?? null) !== null) {
            $listaRa[] = self::num($area['Ra']);
        }
        $Ra = $listaRa ? max($listaRa) : null;
        if ($Ra === null) {
            $errores[] = 'Falta el riesgo de activación (Ra): ningún ítem ni el área lo tienen.';
        } elseif (!in_array($Ra, [1.0, 1.5, 3.0], true)) {
            $avisos[] = "Ra = $Ra no es un valor de la tabla (1,0 / 1,5 / 3,0).";
        }

        $total = ['peso' => 0.0, 'produccion' => 0.0, 'almacenamiento' => 0.0];
        $detalle = [];
        foreach (($area['items'] ?? []) as $i => $it) {
            $n = $i + 1;
            $tipoRaw = strtolower(trim((string) ($it['tipo'] ?? '')));
            if ($tipoRaw === 'almacen' || $tipoRaw === 'almacén') {
                $tipoRaw = 'almacenamiento';
            } elseif ($tipoRaw === 'producción') {
                $tipoRaw = 'produccion';
            }

            if (!isset(self::TIPOS[$tipoRaw])) {
                $errores[] = "Ítem $n: tipo inválido \"$tipoRaw\" (usar peso, produccion o almacenamiento).";
                continue;
            }
            $def = self::TIPOS[$tipoRaw];

            $faltan = array_values(array_filter($def['campos'], function ($c) use ($it) {
                $x = self::num($it[$c] ?? null);
                return $x === null || $x <= 0;
            }));

            $Ci = self::num($it['Ci'] ?? ($it['ci'] ?? null));
            if ($Ci === null) {
                $Ci = 1.0;
                $avisos[] = "Ítem $n: sin Ci, se usa 1,0.";
            } elseif (!in_array($Ci, [1.0, 1.3, 1.6], true)) {
                $avisos[] = "Ítem $n: Ci = $Ci no es un valor de la tabla (1,0 / 1,3 / 1,6).";
            }

            $desc = $it['descripcion'] ?? ($it['referencia'] ?? $tipoRaw);
            if ($faltan) {
                $errores[] = "Ítem $n ($desc): faltan datos para $tipoRaw: " . implode(', ', $faltan) . '. No suma a la carga.';
                $detalle[] = [
                    'n' => $n,
                    'tipo' => $tipoRaw,
                    'descripcion' => $desc,
                    'referencia' => $it['referencia'] ?? '',
                    'unidad' => $def['unidad'],
                    'Ci' => $Ci,
                    'Ra' => self::num($it['Ra'] ?? ($it['ra'] ?? null)),
                    'Mcal' => 0,
                    'completo' => false,
                    'faltan' => $faltan,
                ];
                continue;
            }

            $q = (float) $it['cantidad'] * (float) $it['valor'] * $Ci;
            if ($tipoRaw === 'peso') {
                $q *= (float) $it['peso_kg'];
            }
            if ($tipoRaw === 'produccion') {
                $q *= (float) $it['largo'] * (float) $it['ancho'];
            }
            if ($tipoRaw === 'almacenamiento') {
                $q *= (float) $it['largo'] * (float) $it['ancho'] * (float) $it['alto'];
            }

            $total[$tipoRaw] += $q;
            $detalle[] = [
                'n' => $n,
                'tipo' => $tipoRaw,
                'descripcion' => $desc,
                'referencia' => $it['referencia'] ?? '',
                'unidad' => $def['unidad'],
                'Ci' => $Ci,
                'Ra' => self::num($it['Ra'] ?? ($it['ra'] ?? null)),
                'Mcal' => $q,
                'completo' => true,
            ];
        }

        $suma = array_sum($total);
        $Qp = ($A > 0 && $Ra !== null) ? $suma / $A * $Ra : null;
        $nivel = null;
        $riesgo = null;
        if ($Qp !== null) {
            foreach (self::NIVELES as [$hasta, $nv, $rg]) {
                if ($Qp <= $hasta) {
                    $nivel = $nv;
                    $riesgo = $rg;
                    break;
                }
            }
        }

        return [
            'codigo' => $area['codigo'] ?? null,
            'nombre' => $area['nombre'] ?? null,
            'superficie_m2' => $A,
            'Ra' => $Ra,
            'energia_Mcal' => $total + ['total' => $suma],
            'Qp_Mcal_m2' => $Qp,
            'Qp_MJ_m2' => $Qp === null ? null : $Qp * self::MCAL_A_MJ,
            'nivel' => $nivel,
            'riesgo' => $riesgo,
            'detalle' => $detalle,
            'errores' => $errores,
            'avisos' => $avisos,
        ];
    }

    /**
     * Normaliza ítems nuevos (items[]) o heredados (materials[] / activities[]) al esquema unificado.
     */
    public static function normalizeLegacyItems(array $items = [], array $materials = [], array $activities = []): array
    {
        if (!empty($items)) {
            return array_values(array_map(function ($it) {
                $tipo = strtolower(trim((string) ($it['tipo'] ?? 'peso')));
                if ($tipo === 'almacen' || $tipo === 'almacén') {
                    $tipo = 'almacenamiento';
                } elseif ($tipo === 'producción') {
                    $tipo = 'produccion';
                }
                return [
                    'tipo' => $tipo,
                    'descripcion' => $it['descripcion'] ?? ($it['material'] ?? ($it['actividad'] ?? '')),
                    'referencia' => $it['referencia'] ?? ($it['material'] ?? ($it['actividad'] ?? '')),
                    'cantidad' => self::num($it['cantidad'] ?? null),
                    'peso_kg' => $tipo === 'peso' ? self::num($it['peso_kg'] ?? ($it['peso'] ?? null)) : null,
                    'largo' => ($tipo === 'produccion' || $tipo === 'almacenamiento') ? self::num($it['largo'] ?? null) : null,
                    'ancho' => ($tipo === 'produccion' || $tipo === 'almacenamiento') ? self::num($it['ancho'] ?? null) : null,
                    'alto' => $tipo === 'almacenamiento' ? self::num($it['alto'] ?? null) : null,
                    'valor' => self::num($it['valor'] ?? ($it['hi'] ?? ($it['ki_mcal_kg'] ?? ($it['qsi_mcal'] ?? null)))),
                    'Ci' => self::num($it['Ci'] ?? ($it['ci'] ?? null)),
                    'Ra' => self::num($it['Ra'] ?? ($it['ra'] ?? null)),
                    'observacion' => $it['observacion'] ?? '',
                ];
            }, $items));
        }

        $out = [];
        foreach ($materials as $m) {
            if (!is_array($m)) {
                continue;
            }
            $out[] = [
                'tipo' => 'peso',
                'descripcion' => $m['descripcion'] ?? ($m['material'] ?? 'Material combustible'),
                'referencia' => $m['material'] ?? ($m['actividad'] ?? ''),
                'cantidad' => self::num($m['cantidad'] ?? ($m['cant'] ?? 1)) ?? 1.0,
                'peso_kg' => self::num($m['peso_kg'] ?? ($m['peso'] ?? null)),
                'largo' => null,
                'ancho' => null,
                'alto' => null,
                'valor' => self::num($m['valor'] ?? ($m['hi'] ?? ($m['ki_mcal_kg'] ?? null))),
                'Ci' => self::num($m['Ci'] ?? ($m['ci'] ?? null)),
                'Ra' => self::num($m['Ra'] ?? ($m['ra'] ?? null)),
                'observacion' => $m['observacion'] ?? '',
            ];
        }

        foreach ($activities as $a) {
            if (!is_array($a)) {
                continue;
            }
            $isAlm = stripos((string) ($a['tipo'] ?? ''), 'almac') !== false;
            $tipo = $isAlm ? 'almacenamiento' : 'produccion';
            $valMcal = self::num($a['valor'] ?? ($a['qsi_mcal'] ?? ($a['qxi'] ?? null)));
            if ($valMcal === null && isset($a['qsi']) && is_numeric($a['qsi'])) {
                $valMcal = round(((float) $a['qsi']) / self::MCAL_A_MJ, 2);
            }
            $out[] = [
                'tipo' => $tipo,
                'descripcion' => $a['descripcion'] ?? ($a['actividad'] ?? 'Actividad'),
                'referencia' => $a['actividad'] ?? '',
                'cantidad' => self::num($a['cantidad'] ?? 1) ?? 1.0,
                'peso_kg' => null,
                'largo' => self::num($a['largo'] ?? null),
                'ancho' => self::num($a['ancho'] ?? null),
                'alto' => $isAlm ? self::num($a['alto'] ?? null) : null,
                'valor' => $valMcal,
                'Ci' => self::num($a['Ci'] ?? ($a['ci'] ?? null)),
                'Ra' => self::num($a['Ra'] ?? ($a['ra'] ?? null)),
                'observacion' => $a['observacion'] ?? '',
            ];
        }

        return $out;
    }

    public static function riskTheme(?string $riesgo): string
    {
        return match (strtoupper((string) $riesgo)) {
            'ALTO' => 'red',
            'MEDIO' => 'amber',
            default => 'emerald',
        };
    }

    public static function formatRiskLabel(?string $riesgo): string
    {
        return match (strtoupper((string) $riesgo)) {
            'ALTO' => 'Alto',
            'MEDIO' => 'Medio',
            'BAJO' => 'Bajo',
            default => 'Sin evaluar',
        };
    }
}
