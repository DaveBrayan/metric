<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'razon_social',
        'direccion',
        'description',
        'company_id',
        'region_id',
        'manager_id',
        'compliance_pct',
        'points_total',
        'points_completed',
        'status',
        'status_type',
        'start_date',
        'end_date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Manager::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(MeasurementModule::class);
    }

    /**
     * Recalcula puntos totales, completados, porcentaje de avance y estado del proyecto
     * a partir de los módulos reales asociados en BD.
     */
    public function recalculateProgress(): self
    {
        $modules = $this->modules()->get();
        $modulesCount = $modules->count();

        $pointsTotal = 0;
        $pointsCompleted = 0;
        $completedModules = 0;
        $hasInProgress = false;

        foreach ($modules as $mod) {
            $modTotal = max(0, (int) ($mod->points_total ?? 0));
            $modCompleted = max(0, (int) ($mod->points_completed ?? 0));

            $pointsTotal += $modTotal;
            $pointsCompleted += $modCompleted;

            if ($mod->isCompleted()) {
                $completedModules++;
            }
            if (in_array(strtolower((string) ($mod->status ?? '')), ['en progreso', 'en ejecución', 'activo'])) {
                $hasInProgress = true;
            }
        }

        $effectiveCompleted = 0;
        foreach ($modules as $mod) {
            $t = max(0, (int) ($mod->points_total ?? 0));
            $c = max(0, (int) ($mod->points_completed ?? 0));
            $effectiveCompleted += ($t > 0) ? min($c, $t) : $c;
        }

        $compliancePct = $pointsTotal > 0
            ? min(100.0, round(($effectiveCompleted / $pointsTotal) * 100, 2))
            : ($modulesCount > 0 && $completedModules === $modulesCount ? 100.0 : 0.0);

        $currentStatus = (string) ($this->status ?? '');
        $isManuallyPaused = in_array(strtolower($currentStatus), ['en pausa', 'detenido']);

        if (!$isManuallyPaused) {
            if ($modulesCount > 0 && $completedModules === $modulesCount && ($pointsCompleted > 0 || $pointsTotal > 0)) {
                $this->status = 'Completado';
                $this->status_type = 'done';
            } elseif ($pointsCompleted > 0 || $hasInProgress) {
                $this->status = 'En Ejecución';
                $this->status_type = 'in_progress';
            } else {
                $this->status = 'Planificación';
                $this->status_type = 'pending';
            }
        }

        $this->points_total = $pointsTotal;
        $this->points_completed = $pointsCompleted;
        $this->compliance_pct = $compliancePct;
        $this->save();

        return $this;
    }

    public static function recalculateById(?int $projectId): void
    {
        if (!$projectId) {
            return;
        }
        $project = self::find($projectId);
        if ($project) {
            $project->recalculateProgress();
        }
    }
}
