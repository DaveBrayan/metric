<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Reglas y mensajes unificados de validación física para mediciones ambientales e higiene ocupacional.
 * Previene el ingreso de valores físicamente imposibles (ej. 5665 °C, 89 m/s, HR > 100%, alturas < 1.5 m).
 */
class PhysicalRangeRules
{
    public static function messages(): array
    {
        return [
            'temp_c.between' => 'La temperatura debe estar entre :min y :max °C.',
            'temperatura_seca_c.between' => 'La temperatura seca debe estar entre -40 y 60 °C.',
            'temperatura.between' => 'La temperatura debe estar entre -50 y 60 °C.',
            'temp_max.between' => 'La temperatura máxima debe estar entre -50 y 60 °C.',
            'temp_min.between' => 'La temperatura mínima debe estar entre -50 y 60 °C.',
            'wb_c.between' => 'La temperatura de bulbo húmedo (Tbh) debe estar entre -10 y 45 °C.',
            'gt_c.between' => 'La temperatura de globo (Tg) debe estar entre -30 y 100 °C.',
            'wbgt_c.between' => 'El índice WBGT (TGBH) debe estar entre -20 y 65 °C.',
            'hr_percent.between' => 'La humedad relativa debe estar entre 0 y 100 %.',
            'vel_aire_ms.between' => 'La velocidad del aire debe estar entre 0 y 30 m/s.',
            'velocidad_ms.between' => 'La velocidad del aire debe estar entre 0 y 30 m/s.',
            'vel_viento_ms.between' => 'La velocidad del viento debe estar entre :min y :max m/s.',
            'vel_aire.between' => 'La velocidad del aire debe estar entre 0 y 40 m/s.',
            'vel_viento.between' => 'La velocidad del viento debe estar entre 0 y 40 m/s.',
            'presion_mmhg.between' => 'La presión barométrica debe estar entre 300 y 850 mmHg.',
            'presion_atm.between' => 'La presión atmosférica debe estar entre 300 y 850 mmHg.',
            'area_largo_m.between' => 'El largo de abertura debe estar entre 0 y 100 m.',
            'area_ancho_m.between' => 'El ancho de abertura debe estar entre 0 y 100 m.',
            'area_diametro_m.between' => 'El diámetro de abertura debe estar entre 0 y 100 m.',
            'vol_largo_m.between' => 'El largo del local debe estar entre 0 y 500 m.',
            'vol_ancho_m.between' => 'El ancho del local debe estar entre 0 y 500 m.',
            'required_lux.between' => 'La iluminancia requerida debe estar entre 0 y 200,000 lux.',
            'measured_lux.between' => 'La iluminancia medida debe estar entre 0 y 200,000 lux.',
            'leq_t_db.between' => 'El nivel equivalente Leq debe estar entre 20 y 150 dB.',
            'nps_max_db.between' => 'El NPS máximo debe estar entre 20 y 150 dB.',
            'nps_min_db.between' => 'El NPS mínimo debe estar entre 20 y 150 dB.',
            'limite_normativa.between' => 'El límite normativo debe estar entre 20 y 150 dBA.',
            'tiempo_expos_h.between' => 'El tiempo de exposición debe estar entre 0.05 y 24 horas.',
            'duracion_medicion_h.between' => 'La duración de medición debe estar entre 0.05 y 24 horas.',
            'nrr_db.between' => 'La atenuación NRR debe estar entre 0 y 50 dB.',
        ];
    }

    public static function ventilationHeightClosure(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if ($value === null || $value === '') {
                return;
            }
            $f = (float) $value;
            if ($f < 0 || $f > 60 || ($f > 0 && $f < 1.5)) {
                $fail('La altura del local debe estar entre 1.5 y 60 m.');
            }
        };
    }

    public static function ventilation(bool $requireVelocity = true): array
    {
        return [
            'temperatura_seca_c' => 'nullable|numeric|between:-40,60',
            'vel_aire_ms' => ($requireVelocity ? 'required' : 'nullable') . '|numeric|between:0,30',
            'area_largo_m' => 'nullable|numeric|between:0,100',
            'area_ancho_m' => 'nullable|numeric|between:0,100',
            'area_diametro_m' => 'nullable|numeric|between:0,100',
            'vol_largo_m' => 'nullable|numeric|between:0,500',
            'vol_ancho_m' => 'nullable|numeric|between:0,500',
            'vol_alto_m' => ['nullable', 'numeric', self::ventilationHeightClosure()],
        ];
    }

    public static function heatStress(): array
    {
        return [
            'temp_c' => 'nullable|numeric|between:-40,60',
            'wb_c' => 'nullable|numeric|between:-10,45',
            'gt_c' => 'nullable|numeric|between:-30,100',
            'wbgt_c' => 'nullable|numeric|between:-20,65',
            'hr_percent' => 'nullable|numeric|between:0,100',
            'vel_viento_ms' => 'nullable|numeric|between:0,30',
            'presion_mmhg' => 'nullable|numeric|between:300,850',
        ];
    }

    public static function coldStress(bool $requireTemp = true): array
    {
        return [
            'temp_c' => ($requireTemp ? 'required' : 'nullable') . '|numeric|between:-60,50',
            'tr_c' => 'nullable|numeric|between:-60,80',
            'tg_c' => 'nullable|numeric|between:-60,100',
            'hr_percent' => 'nullable|numeric|between:0,100',
            'vel_viento_ms' => 'nullable|numeric|between:0,40',
            'presion_mmhg' => 'nullable|numeric|between:300,850',
        ];
    }

    public static function illumination(bool $requireLux = true): array
    {
        $req = $requireLux ? 'required' : 'nullable';
        return [
            'required_lux' => $req . '|numeric|between:0,200000',
            'measured_lux' => $req . '|numeric|between:0,200000',
        ];
    }

    public static function noise(bool $requireLeq = false): array
    {
        return [
            'leq_t_db' => ($requireLeq ? 'required' : 'nullable') . '|numeric|between:20,150',
            'nps_max_db' => 'nullable|numeric|between:20,150',
            'nps_min_db' => 'nullable|numeric|between:20,150',
            'tiempo_expos_h' => 'nullable|numeric|between:0.05,24',
            'duracion_medicion_h' => 'nullable|numeric|between:0.05,24',
            'nrr_db' => 'nullable|numeric|between:0,50',
        ];
    }

    public static function ambientNoise(bool $requireLimit = true): array
    {
        return [
            'limite_normativa' => ($requireLimit ? 'required' : 'nullable') . '|numeric|between:20,150',
        ];
    }

    public static function gases(): array
    {
        return [
            'temperatura' => 'nullable|numeric|between:-50,60',
            'presion_atm' => 'nullable|numeric|between:300,850',
            'vel_aire' => 'nullable|numeric|between:0,40',
        ];
    }

    public static function particles(): array
    {
        return [
            'temperatura' => 'nullable|numeric|between:-50,60',
            'hr_percent' => 'nullable|numeric|between:0,100',
            'pm10_1' => 'nullable|numeric|between:0,50000',
            'pm10_2' => 'nullable|numeric|between:0,50000',
            'pm10_3' => 'nullable|numeric|between:0,50000',
            'pm25_1' => 'nullable|numeric|between:0,50000',
            'pm25_2' => 'nullable|numeric|between:0,50000',
            'pm25_3' => 'nullable|numeric|between:0,50000',
        ];
    }

    public static function ambientParticles(): array
    {
        return [
            'temp_max' => 'nullable|numeric|between:-50,60',
            'temp_min' => 'nullable|numeric|between:-50,60',
            'presion_atm' => 'nullable|numeric|between:300,850',
            'vel_viento' => 'nullable|numeric|between:0,40',
        ];
    }

    public static function opacity(): array
    {
        return [
            'temp_c' => 'nullable|numeric|between:0,200',
            'opa_1' => 'nullable|numeric|between:0,100',
            'opa_2' => 'nullable|numeric|between:0,100',
            'opa_3' => 'nullable|numeric|between:0,100',
            'opa_promedio' => 'nullable|numeric|between:0,100',
        ];
    }

    /**
     * Valida parámetros numéricos en peticiones de API móvil (que soportan alias camelCase/snake_case).
     */
    public static function validateMobileRequest(Request $request, string $moduleType): void
    {
        $rules = [];
        $data = $request->all();

        switch ($moduleType) {
            case 'ventilation':
                $data['vel_aire_ms'] = $request->input('vel_aire_ms') ?? $request->input('velocidad_ms');
                $data['area_largo_m'] = $request->input('area_largo_m') ?? $request->input('largo');
                $data['area_ancho_m'] = $request->input('area_ancho_m') ?? $request->input('ancho');
                $data['area_diametro_m'] = $request->input('area_diametro_m') ?? $request->input('diametro');
                $data['vol_largo_m'] = $request->input('vol_largo_m') ?? $request->input('vol_largo');
                $data['vol_ancho_m'] = $request->input('vol_ancho_m') ?? $request->input('vol_ancho');
                $data['vol_alto_m'] = $request->input('vol_alto_m') ?? $request->input('vol_alto');
                $rules = self::ventilation(false);
                break;

            case 'heat_stress':
                $rules = self::heatStress();
                break;

            case 'cold_stress':
                $rules = self::coldStress(false);
                break;

            case 'illumination':
                $data['required_lux'] = $request->input('required_lux') ?? $request->input('nivel_requerido');
                $rules = self::illumination(false);
                break;

            case 'noise':
            case 'dosimetry':
                $data['leq_t_db'] = $request->input('leq_t_db') ?? $request->input('leq_db');
                $data['tiempo_expos_h'] = $request->input('tiempo_expos_h') ?? $request->input('tpe');
                $data['duracion_medicion_h'] = $request->input('duracion_medicion_h') ?? $request->input('duration_h');
                $rules = self::noise(false);
                break;

            case 'ambient_noise':
                $rules = self::ambientNoise(false);
                break;

            case 'gases':
                $rules = self::gases();
                break;

            case 'particles':
                $rules = self::particles();
                break;

            case 'ambient_particles':
                $rules = self::ambientParticles();
                break;

            case 'opacity':
                $rules = self::opacity();
                break;
        }

        if (!empty($rules)) {
            \Illuminate\Support\Facades\Validator::make($data, $rules, self::messages())->validate();
        }
    }
}
