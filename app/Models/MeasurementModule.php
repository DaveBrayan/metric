<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MeasurementModule extends Model
{
    use HasFactory;

    protected $table = 'modules';

    protected $fillable = [
        'project_id',
        'key',
        'name',
        'description',
        'calibration_equipment',
        'equipment_id',
        'calibration_certificate',
        'field_staff_id',
        'field_staff_ids',
        'points_total',
        'points_completed',
        'current_reading',
        'unit',
        'lmp_limit',
        'status',
        'status_theme',
        'start_date',
        'end_date',
        'monitoring_type',
        'installation_name',
        'photo_report_settings',
        'anexo2_data',
    ];

    protected $casts = [
        'field_staff_ids' => 'array',
        'photo_report_settings' => 'array',
        'anexo2_data' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function fieldStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'field_staff_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function illuminationMeasurements(): HasMany
    {
        return $this->hasMany(IlluminationMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function ventilationMeasurements(): HasMany
    {
        return $this->hasMany(VentilationMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function dosimetryMeasurements(): HasMany
    {
        return $this->hasMany(DosimetryMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function noiseMeasurements(): HasMany
    {
        return $this->hasMany(NoiseMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function ruidoAmbientalMeasurements(): HasMany
    {
        return $this->hasMany(RuidoAmbientalMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function opacityMeasurements(): HasMany
    {
        return $this->hasMany(OpacityMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function coldStressMeasurements(): HasMany
    {
        return $this->hasMany(ColdStressMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function heatStressMeasurements(): HasMany
    {
        return $this->hasMany(HeatStressMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function rebaMeasurements(): HasMany
    {
        return $this->hasMany(RebaMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function rosaMeasurements(): HasMany
    {
        return $this->hasMany(RosaMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function fireActivityMeasurements(): HasMany
    {
        return $this->hasMany(FireActivityMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function fireWeightMeasurements(): HasMany
    {
        return $this->hasMany(FireWeightMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function fireWeightReport(): HasOne
    {
        return $this->hasOne(FireWeightReport::class, 'module_id');
    }

    public function gasMeasurements(): HasMany
    {
        return $this->hasMany(GasMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(TelemetryReading::class, 'module_id');
    }

    public function photographicInspections(): HasMany
    {
        return $this->hasMany(PhotographicInspection::class, 'module_id')->orderBy('id', 'asc');
    }

    public function particulasMeasurements(): HasMany
    {
        return $this->hasMany(ParticulasMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function particlesMeasurements(): HasMany
    {
        return $this->hasMany(ParticulasMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function particulasAmbientalesMeasurements(): HasMany
    {
        return $this->hasMany(ParticulasAmbientalesMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function ambientParticlesMeasurements(): HasMany
    {
        return $this->hasMany(ParticulasAmbientalesMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function vibracionMeasurements(): HasMany
    {
        return $this->hasMany(VibracionMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function vibrationMeasurements(): HasMany
    {
        return $this->hasMany(VibracionMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function contaminantesQuimicosMeasurements(): HasMany
    {
        return $this->hasMany(ContaminantesQuimicosMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function quimicosMeasurements(): HasMany
    {
        return $this->hasMany(ContaminantesQuimicosMeasurement::class, 'module_id')->orderBy('id', 'asc');
    }

    public function getAssignedStaffAttribute()
    {
        if (!empty($this->field_staff_ids) && is_array($this->field_staff_ids)) {
            return Staff::whereIn('id', $this->field_staff_ids)->get();
        }
        if ($this->fieldStaff) {
            return collect([$this->fieldStaff]);
        }
        return collect();
    }

    /**
     * Cuenta las mediciones reales registradas en la tabla hija correspondiente al tipo de módulo.
     */
    public function actualMeasurementsCount(): int
    {
        $key = strtolower(trim((string) ($this->key ?? '')));

        return match (true) {
            str_contains($key, 'iluminac') => $this->illuminationMeasurements()->count(),
            str_contains($key, 'dosimetr') => $this->dosimetryMeasurements()->count(),
            str_contains($key, 'ruido_ambiental') => $this->ruidoAmbientalMeasurements()->count(),
            str_contains($key, 'ruido') => $this->noiseMeasurements()->count(),
            str_contains($key, 'ventilac') => $this->ventilationMeasurements()->count(),
            str_contains($key, 'calor') => $this->heatStressMeasurements()->count(),
            str_contains($key, 'frio') || str_contains($key, 'frío') => $this->coldStressMeasurements()->count(),
            str_contains($key, 'opacidad') => $this->opacityMeasurements()->count(),
            str_contains($key, 'rosa') => $this->rosaMeasurements()->count(),
            str_contains($key, 'ergonomia') || str_contains($key, 'reba') => $this->rebaMeasurements()->count(),
            str_contains($key, 'fuego') => $this->fireWeightMeasurements()->count() + $this->fireActivityMeasurements()->count(),
            str_contains($key, 'gas') => $this->gasMeasurements()->count(),
            str_contains($key, 'fotograf') => $this->photographicInspections()->count(),
            str_contains($key, 'particulas_amb') => $this->particulasAmbientalesMeasurements()->count(),
            str_contains($key, 'particulas') => $this->particulasMeasurements()->count(),
            str_contains($key, 'vibrac') => $this->vibracionMeasurements()->count(),
            str_contains($key, 'quimic') => $this->contaminantesQuimicosMeasurements()->count(),
            default => (int) ($this->points_completed ?? 0),
        };
    }

    /**
     * Determina si el módulo se considera completado
     * (por estado explícito 'Completado' o por haber completado/superado los puntos requeridos).
     */
    public function isCompleted(): bool
    {
        if (strtolower($this->status ?? '') === 'completado') {
            return true;
        }
        $total = (int) ($this->points_total ?? 0);
        $completed = (int) ($this->points_completed ?? 0);
        if ($total > 0 && $completed >= $total) {
            return true;
        }
        if ($total <= 0 && $completed > 0) {
            return true;
        }
        return false;
    }

    protected static function booted()
    {
        static::saving(function ($module) {
            $total = (int) ($module->points_total ?? 0);
            $completed = (int) ($module->points_completed ?? 0);
            if ($total > 0 && $completed >= $total) {
                $module->status = 'Completado';
                $module->status_theme = 'done';
            } elseif ($completed > 0) {
                $module->status = 'En Progreso';
                $module->status_theme = 'in_progress';
            } elseif (empty($module->status)) {
                $module->status = 'Pendiente';
                $module->status_theme = 'pending';
            }
        });

        static::saved(function ($module) {
            if ($module->wasChanged('project_id') && $module->getOriginal('project_id')) {
                Project::recalculateById((int) $module->getOriginal('project_id'));
            }
            Project::recalculateById($module->project_id ? (int) $module->project_id : null);
        });

        static::deleted(function ($module) {
            Project::recalculateById($module->project_id ? (int) $module->project_id : null);
        });
    }
}

