<?php

namespace App\Support\Horarios;

use App\Models\BloqueHorario;
use App\Models\CambioHorario;
use App\Models\Institucion;
use Illuminate\Support\Collection;

final class HuecosPermuta
{
    public function __construct(private DisponibilidadHoraria $disponibilidad) {}

    public function buscar(Collection $lados, Institucion $escuela, string $desde, string $fin, ?CambioHorario $actual, array $detalles): array
    {
        $huecos = ['moduloA' => [], 'moduloB' => []];
        if ($lados->contains(fn ($horas) => $horas->isEmpty())) {
            return $huecos;
        }
        $cursos = $lados->map(fn ($horas) => $horas->first()->curso_id)->values();
        $bloques = BloqueHorario::all()->keyBy('id');
        $ocupadas = [];
        foreach ($this->disponibilidad->horarios($desde, $fin)->whereIn('curso_id', $cursos)->get() as $h) {
            $ocupadas[$h->curso_id][$h->dia_semana][] = [$h->bloque, 'Ocupado'];
        }
        foreach ($this->disponibilidad->reservas($desde, $fin, $actual) as $reserva) {
            if ($reserva->fecha_hasta && $reserva->fecha_hasta->toDateString() < $desde) {
                continue;
            }
            foreach ($reserva->detalles as $d) {
                if ($h = $d->horarioBase) {
                    $ocupadas[$h->curso_id][$h->dia_semana][] = [$bloques[$h->bloque_id], 'Reservado'];
                    $ocupadas[$h->curso_id][$d->dia_nuevo][] = [$bloques[$d->bloque_nuevo_id], 'Reservado'];
                }
            }
        }
        $origenes = $lados->collapse()->keyBy('id');
        foreach ($detalles as $d) {
            $h = $origenes->get($d['horario_base_id']);
            if ($h) {
                $ocupadas[$h->curso_id][$d['dia_nuevo']][] = [$bloques[$d['bloque_nuevo_id']], 'Seleccionado'];
            }
        }

        foreach ($lados as $campo => $horas) {
            // El módulo que se mueve conserva el curso de la columna opuesta.
            $curso = $lados[$campo === 'moduloA' ? 'moduloB' : 'moduloA']->first()->curso;
            $turnos = $escuela->turnosVisiblesParaCurso($curso->turno);
            foreach ($horas as $hora) {
                $dia = $hora->dia_semana;
                foreach ($bloques as $b) {
                    if (! $b->es_editable || $b->tipo !== 'clase' || ! in_array($b->turno, $turnos, true)
                        || TurnoHelper::franjaDeTurno($b->turno) !== TurnoHelper::franjaDeTurno($hora->bloque->turno)
                        || (! $b->hora_fin->eq($hora->bloque->hora_inicio) && ! $b->hora_inicio->eq($hora->bloque->hora_fin))) {
                        continue;
                    }
                    if ($horas->contains(fn ($h) => $h->dia_semana == $dia && $h->bloque_id == $b->id)) {
                        continue;
                    }
                    $estado = null;
                    foreach ($ocupadas[$curso->id][$dia] ?? [] as [$otro, $motivo]) {
                        if ($otro->hora_inicio < $b->hora_fin && $otro->hora_fin > $b->hora_inicio) {
                            $estado = $motivo;
                        }
                    }
                    if ($estado === 'Ocupado') {
                        continue;
                    }
                    $clave = "libre:$dia:$b->id";
                    $huecos[$campo][$clave] = ['dia' => $dia, 'bloque' => $b, 'curso' => $curso, 'estado' => $estado];
                }
            }
        }

        return $huecos;
    }
}
