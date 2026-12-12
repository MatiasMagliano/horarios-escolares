<?php

namespace App\Support\Horarios;

use App\Models\BloqueHorario;
use App\Models\CambioHorario;
use App\Models\HorarioBase;
use Illuminate\Support\Collection;

final class DisponibilidadHoraria
{
    /**
     * Los orígenes del intercambio ya se retiraron de las clases ocupadas.
     *
     * @param  array<string, ModuloHorario>  $afectadas
     * @param  array<string, ModuloHorario>  $destinos
     * @param  Collection<int, HorarioBase>  $horarios
     * @param  Collection<int, BloqueHorario>  $bloques
     */
    public function conflictos(array $afectadas, array $destinos, Collection $horarios, Collection $bloques,
        string $desde, string $fin, ?CambioHorario $actual): array
    {
        $conflictos = [];
        $ocupadas = [];
        $reservas = $this->reservas($desde, $fin, $actual);

        foreach ($afectadas as $modulo) {
            $previo = $reservas->get($modulo->origen->cambio_horario_id);
            if ($previo?->estado === 'activo' && $previo->fecha_hasta && $previo->fecha_hasta->toDateString() < $desde) {
                $conflictos['origen'][] = 'El horario de origen pertenece a un temporal pendiente de restitución.';
                break;
            }
        }

        foreach ($reservas as $cambio) {
            $inicio = $cambio->fecha_desde->toDateString();
            $hasta = $cambio->fecha_hasta?->toDateString() ?? $fin;
            foreach ($cambio->detalles as $detalle) {
                $origen = $detalle->horarioBase;
                if (! $origen) {
                    continue;
                }

                $posicion = "{$origen->curso_id}:{$origen->dia_semana}:{$origen->bloque_id}";
                $destino = "{$origen->curso_id}:{$detalle->dia_nuevo}:{$detalle->bloque_nuevo_id}";
                if ($hasta >= $desde && (isset($afectadas[$posicion]) || isset($afectadas[$destino]))) {
                    $periodo = $cambio->fecha_hasta
                        ? 'del '.$cambio->fecha_desde->format('d/m/Y').' al '.$cambio->fecha_hasta->format('d/m/Y').' inclusive'
                        : 'desde el '.$cambio->fecha_desde->format('d/m/Y').', sin vencimiento';
                    foreach ([$posicion, $destino] as $clave) {
                        if (!isset($afectadas[$clave])) {
                            continue;
                        }
                        $franja = $afectadas[$clave];
                        $celda = $origen->curso->nombre_completo.' · '.$franja->descripcion();
                        $conflictos['reserva']["{$cambio->id}:{$clave}"] =
                            "{$celda} está reservado por el trámite #{$cambio->id} ({$cambio->tipo_cambio} {$cambio->duracion}, {$cambio->estado}) {$periodo}.";
                    }
                }

                // Hasta incorporar la programación explícita, el firmado reserva el destino.
                if ($cambio->estado === 'firmado' && $detalle->dia_nuevo && isset($bloques[$detalle->bloque_nuevo_id])) {
                    $modulo = new ModuloHorario($origen, $detalle->dia_nuevo, $bloques[$detalle->bloque_nuevo_id]);
                    $ocupadas[] = [$modulo, max($desde, $inicio), min($fin, $hasta)];
                }

                // La versión previa ya está cerrada, pero recuperará su franja al vencer.
                if ($cambio->estado === 'activo' && $cambio->duracion === 'temporal' && $hasta < $fin
                    && isset($bloques[$origen->bloque_id])) {
                    $retorno = $cambio->fecha_hasta->addDay()->toDateString();
                    $modulo = new ModuloHorario($origen, $origen->dia_semana, $bloques[$origen->bloque_id]);
                    $ocupadas[] = [$modulo, max($desde, $retorno), $fin];
                }
            }
        }
        if (isset($conflictos['reserva'])) {
            $conflictos['reserva'] = array_values($conflictos['reserva']);
        }

        foreach ($horarios as $hora) {
            $hasta = min($fin, $hora->vigente_hasta ?? $fin);
            $cambio = $reservas->get($hora->cambio_horario_id);
            if ($cambio?->estado === 'activo' && $cambio->fecha_hasta) {
                $hasta = min($hasta, $cambio->fecha_hasta->toDateString());
            }
            $inicio = max($desde, $hora->vigente_desde);
            if ($inicio <= $hasta && isset($bloques[$hora->bloque_id])) {
                $modulo = new ModuloHorario($hora, $hora->dia_semana, $bloques[$hora->bloque_id]);
                $ocupadas[] = [$modulo, $inicio, $hasta];
            }
        }

        foreach ($destinos as $nuevo) {
            foreach ($ocupadas as [$otro, $inicio, $hasta]) {
                if ($nuevo->coincide($otro)) {
                    $this->comparar($nuevo, $otro, $inicio, $hasta, $conflictos);
                }
            }
            // Detectar también colisiones entre dos destinos del mismo trámite.
            $ocupadas[] = [$nuevo, $desde, $fin];
        }

        return $conflictos;
    }

    private function reservas(string $desde, string $fin, ?CambioHorario $actual): Collection
    {
        return CambioHorario::query()
            ->when($actual, fn ($q) => $q->whereKeyNot($actual->id))
            ->whereNotIn('estado', ['anulado', 'finalizado'])
            ->whereDate('fecha_desde', '<=', $fin)
            ->where(fn ($q) => $q->whereDate('fecha_desde', $desde)
                ->orWhere(fn ($q) => $q->where('estado', 'firmado')
                    ->where(fn ($q) => $q->whereNull('fecha_hasta')->orWhereDate('fecha_hasta', '>=', $desde)))
                ->orWhere(fn ($q) => $q->where('estado', 'activo')->where('duracion', 'temporal')))
            ->with(['detalles.horarioBase.cursoMateria.cmDocentes', 'detalles.horarioBase.curso'])
            ->get()->keyBy('id');
    }

    private function comparar(ModuloHorario $nuevo, ModuloHorario $otro, string $desde, string $fin, array &$conflictos): void
    {
        $a = $nuevo->origen;
        $b = $otro->origen;
        $cuando = $nuevo->descripcion().' con '.$otro->descripcion();
        if ($a->curso_id === $b->curso_id) {
            $conflictos['curso'][] = "Curso {$a->curso->nombre_completo} ocupado el {$cuando}.";
        }
        $espacio = $a->cursoMateria->espacio_fisico_id;
        if ($espacio && $espacio === $b->cursoMateria?->espacio_fisico_id) {
            $conflictos['espacio'][] = "Espacio #{$espacio} ocupado el {$cuando}.";
        }

        foreach ($a->cursoMateria->cmDocentes as $uno) {
            foreach ($b->cursoMateria?->cmDocentes ?? [] as $dos) {
                if ($uno->docente_id !== $dos->docente_id) {
                    continue;
                }
                $inicio = max($desde, $uno->vigente_desde->toDateString(), $dos->vigente_desde->toDateString());
                $hasta = min($fin, $uno->vigente_hasta?->toDateString() ?? $fin, $dos->vigente_hasta?->toDateString() ?? $fin);
                if ($inicio <= $hasta) {
                    $conflictos['docente'][] = "Docente #{$uno->docente_id} ocupado el {$cuando}.";
                }
            }
        }
    }
}
