<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ColdStressMeasurement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cold_stress_measurements';

    protected $fillable = [
        'module_id',
        'project_id',
        'staff_id',
        'local_uuid',
        'point_number',
        'measurement_date',
        'measurement_time',
        'area',
        'puesto_trabajo',
        'desc_actividades',
        'temp_c',
        'tr_c',
        'tg_c',
        'hr_percent',
        'vel_viento_ms',
        'presion_mmhg',
        'metabolismo',
        'metabolismo_wm2',
        'aislamiento',
        'aislamiento_clo',
        'aclimatado',
        'interior_exterior',
        'indice_viento_wci',
        'sensacion_termica_c',
        'nivel_riesgo',
        'tiempo_limite_exposicion',
        'ireq_min_clo',
        'ireq_neu_clo',
        'ropa_resultante_clo',
        'ropa_req_min_clo',
        'ropa_req_neu_clo',
        'dle_min_min',
        'dle_neu_min',
        'drec_min',
        'riesgo_viento',
        'riesgo_respiratorio',
        'pa_kpa',
        'hum_abs_gm3',
        'iso_accion',
        'iso_avisos',
        'is_compliant',
        'latitude',
        'longitude',
        'utm_zone',
        'utm_easting',
        'utm_northing',
        'location_description',
        'observations',
        'registered_by',
        'created_by',
        'photo_paths',
    ];

    protected $casts = [
        'measurement_date' => 'date',
        'is_compliant' => 'boolean',
        'temp_c' => 'float',
        'tr_c' => 'float',
        'tg_c' => 'float',
        'hr_percent' => 'float',
        'vel_viento_ms' => 'float',
        'presion_mmhg' => 'float',
        'metabolismo_wm2' => 'float',
        'aislamiento_clo' => 'float',
        'indice_viento_wci' => 'float',
        'sensacion_termica_c' => 'float',
        'ireq_min_clo' => 'float',
        'ireq_neu_clo' => 'float',
        'ropa_resultante_clo' => 'float',
        'ropa_req_min_clo' => 'float',
        'ropa_req_neu_clo' => 'float',
        'dle_min_min' => 'integer',
        'dle_neu_min' => 'integer',
        'drec_min' => 'integer',
        'pa_kpa' => 'float',
        'hum_abs_gm3' => 'float',
        'iso_avisos' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'utm_easting' => 'float',
        'utm_northing' => 'float',
        'photo_paths' => 'array',
    ];

    public function module()
    {
        return $this->belongsTo(MeasurementModule::class, 'module_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }
}
