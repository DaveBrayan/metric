<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'equipment';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'brand',
        'model',
        'serial_number',
        'description',
        'calibration_date',
        'next_recalibration_date',
        'recalibration_observation',
        'image',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'calibration_date' => 'date:Y-m-d',
        'next_recalibration_date' => 'date:Y-m-d',
    ];

    /**
     * Calibration history records.
     */
    public function calibrations()
    {
        return $this->hasMany(EquipmentCalibration::class, 'equipment_id')->orderBy('calibration_date', 'desc')->orderBy('id', 'desc');
    }

    /**
     * Latest calibration history record.
     */
    public function latestCalibration()
    {
        return $this->hasOne(EquipmentCalibration::class, 'equipment_id')->latestOfMany('calibration_date');
    }

    /**
     * Scope for filtering by query.
     */
    public function scopeSearch($query, $term)
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('name', 'LIKE', "%{$term}%")
              ->orWhere('brand', 'LIKE', "%{$term}%")
              ->orWhere('model', 'LIKE', "%{$term}%")
              ->orWhere('serial_number', 'LIKE', "%{$term}%")
              ->orWhere('description', 'LIKE', "%{$term}%")
              ->orWhere('recalibration_observation', 'LIKE', "%{$term}%");
        });
    }

    /**
     * Evalúa el estado de calibración del equipo respecto a la fecha actual.
     */
    public function evaluateCalibration(?Carbon $today = null): array
    {
        $today = $today ?: Carbon::today();
        $calDate = $this->calibration_date ? Carbon::parse($this->calibration_date) : null;

        if (!$calDate) {
            return [
                'status' => 'sin_calibrar',
                'label' => 'Sin calibrar',
                'badge_class' => 'calib-secondary',
                'calibration_date_raw' => null,
                'calibration_date_formatted' => null,
                'next_date_raw' => null,
                'next_date_formatted' => null,
                'days_remaining' => null,
            ];
        }

        $nextDate = $this->next_recalibration_date
            ? Carbon::parse($this->next_recalibration_date)
            : $calDate->copy()->addDays(365);

        $daysRemaining = (int) $today->diffInDays($nextDate, false);

        if ($daysRemaining < 0) {
            $status = 'vencido';
            $label = 'Vencido';
            $badgeClass = 'calib-danger';
        } elseif ($daysRemaining <= 30) {
            $status = 'por_vencer';
            $label = 'Por vencer';
            $badgeClass = 'calib-warning';
        } else {
            $status = 'vigente';
            $label = 'Vigente';
            $badgeClass = 'calib-success';
        }

        return [
            'status' => $status,
            'label' => $label,
            'badge_class' => $badgeClass,
            'calibration_date_raw' => $calDate->format('Y-m-d'),
            'calibration_date_formatted' => $calDate->format('d/m/Y'),
            'next_date_raw' => $nextDate->format('Y-m-d'),
            'next_date_formatted' => $nextDate->format('d/m/Y'),
            'days_remaining' => $daysRemaining,
        ];
    }

    /**
     * Indica si el equipo está disponible operativamente para ser asignado en campo.
     */
    public function isBlockedStatus(): bool
    {
        $st = strtolower(trim((string) ($this->status ?? 'Operativo')));
        return str_contains($st, 'fuera de servicio') || str_contains($st, 'mantenimiento') || str_contains($st, 'baja');
    }

    /**
     * Devuelve las claves de módulos compatibles según tipo/nombre/modelo del equipo.
     */
    public function compatibleModuleKeys(): array
    {
        $text = strtolower(trim(($this->name ?? '') . ' ' . ($this->model ?? '') . ' ' . ($this->description ?? '')));

        if (str_contains($text, 'lux')) {
            return ['iluminacion'];
        }
        if (str_contains($text, 'dosim')) {
            return ['dosimetria'];
        }
        if (str_contains($text, 'sonóm') || str_contains($text, 'sonom') || str_contains($text, 'sl400') || str_contains($text, 'sound')) {
            return ['ruido', 'ruido_ambiental'];
        }
        if (str_contains($text, 'anem') || str_contains($text, 'airflow') || str_contains($text, 'an100')) {
            return ['ventilacion', 'estres_calor', 'estres_frio'];
        }
        if (str_contains($text, 'termohig') || str_contains($text, 'wbgt') || str_contains($text, 'tc100') || str_contains($text, 'itemp')) {
            return ['estres_calor', 'estres_frio', 'ventilacion', 'gases', 'particulas'];
        }
        if (str_contains($text, 'multigas') || str_contains($text, 'co2') || str_contains($text, 'bh - 45') || str_contains($text, 'gas')) {
            return ['gases', 'contaminantes_quimicos'];
        }
        if (str_contains($text, 'partíc') || str_contains($text, 'partic') || str_contains($text, 'calidad de aire') || str_contains($text, 'lkc') || str_contains($text, 'temtop') || str_contains($text, 'vson')) {
            return ['particulas', 'particulas_ambientales', 'contaminantes_quimicos'];
        }
        if (str_contains($text, 'opací') || str_contains($text, 'opac')) {
            return ['opacidad'];
        }
        if (str_contains($text, 'vibr')) {
            return ['vibracion'];
        }
        if (str_contains($text, 'distanci')) {
            return ['iluminacion', 'ventilacion', 'carga_fuego', 'carga_fuego_actividad', 'carga_fuego_peso', 'ergonomia_reba', 'ergonomia_rosa'];
        }

        return ['*'];
    }
}
