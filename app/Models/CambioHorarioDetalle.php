<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitucion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CambioHorarioDetalle extends Model
{
    use BelongsToInstitucion;

    protected $fillable = [
        'institucion_id',
        'cambio_horario_id',
        'horario_base_id',
        'cm_docente_id',
        'docente_nuevo_id',
        'bloque_nuevo_id',
        'dia_nuevo',
        'curso_nuevo_id',
        'observaciones',
    ];

    public function cambio()
    {
        return $this->belongsTo(CambioHorario::class, 'cambio_horario_id');
    }

    public function horarioBase()
    {
        return $this->belongsTo(HorarioBase::class);
    }

    public function asignacionOriginal()
    {
        return $this->belongsTo(CmDocente::class, 'cm_docente_id');
    }

    public function docenteNuevo()
    {
        return $this->belongsTo(Docente::class, 'docente_nuevo_id');
    }

    public function bloqueNuevo()
    {
        return $this->belongsTo(BloqueHorario::class, 'bloque_nuevo_id');
    }

    public function cursoNuevo()
    {
        return $this->belongsTo(Curso::class, 'curso_nuevo_id');
    }
}
