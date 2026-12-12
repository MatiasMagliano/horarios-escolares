<?php

namespace App\Support\Horarios;

use App\Models\BloqueHorario;
use App\Models\CambioHorario;
use App\Models\HorarioBase;
use App\Support\Instituciones\InstitucionContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

final class SimuladorCambioHorario
{
    public function __construct(
        private readonly InstitucionContext $contexto,
        private readonly DisponibilidadHoraria $disponibilidad,
    ) {}

    /**
     * Vista previa de solo lectura. El trámite en edición debe provenir del servidor.
     *
     * @param  list<array{horario_base_id:int,dia_nuevo:int,bloque_nuevo_id:int}>  $detalles
     * @return array{celdas:list<array>,conflictos:array<string,list<string>>}
     */
    public function simular(string $tipo, array $detalles, string $desde, ?string $hasta = null, ?CambioHorario $actual = null): array
    {
        Gate::authorize($actual ? 'schedule_changes.update' : 'schedule_changes.create');

        return $this->calcular($tipo, $detalles, $desde, $hasta, $actual);
    }

    public function verificarParaAutorizar(CambioHorario $actual): void
    {
        Gate::authorize('schedule_changes.approve');
        $actual->load('detalles.horarioBase.cmDocenteVigente');
        foreach ($actual->detalles as $detalle) {
            if (($detalle->cm_docente_id || $actual->tipo_cambio === 'permuta')
                && (!$detalle->cm_docente_id || $detalle->cm_docente_id !== $detalle->horarioBase?->cmDocenteVigente?->id)) {
                throw new \DomainException('Cambió la asignación docente. Volvé a preparar el acta.');
            }
        }
        $resultado = $this->calcular(
            $actual->tipo_cambio,
            $actual->detalles->map->only(['horario_base_id', 'dia_nuevo', 'bloque_nuevo_id'])->all(),
            $actual->fecha_desde->toDateString(), $actual->fecha_hasta?->toDateString(), $actual
        );
        if ($resultado['conflictos']) {
            throw new \DomainException(collect($resultado['conflictos'])->flatten()->first());
        }
    }

    private function calcular(string $tipo, array $detalles, string $desde, ?string $hasta, ?CambioHorario $actual): array
    {
        $escuela = $this->contexto->institucion();
        if (! $escuela || ! auth()->user()?->puedeAccederInstitucion($escuela->id)
            || ($actual && (! $actual->exists || $actual->institucion_id !== $escuela->id))) {
            throw new AuthorizationException;
        }
        $validator = Validator::make(compact('tipo', 'detalles', 'desde', 'hasta'), [
            'tipo' => 'required|in:cambio,permuta',
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d|after_or_equal:desde',
            'detalles' => 'required|array|list',
            'detalles.*' => 'array',
            'detalles.*.horario_base_id' => 'required|integer|min:1|distinct',
            'detalles.*.dia_nuevo' => 'required|integer|between:1,5',
            'detalles.*.bloque_nuevo_id' => 'required|integer|min:1',
        ]);
        if ($validator->fails()) {
            return ['celdas' => [], 'conflictos' => $validator->errors()->toArray()];
        }

        $fin = $hasta ?? '9999-12-31';
        $bloques = BloqueHorario::all()->keyBy('id');
        // Para comprobar ocupación bastan los días de destino y las versiones de origen.
        $ids = array_map('intval', array_column($detalles, 'horario_base_id'));
        $dias = array_unique(array_column($detalles, 'dia_nuevo'));
        $horarios = HorarioBase::query()
            ->where(fn ($q) => $q->whereIn('dia_semana', $dias)->orWhereIn('id', $ids))
            ->where('vigente_desde', '<=', $fin)
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $desde))
            ->whereNotNull('curso_materia_id')
            ->with(['curso', 'cursoMateria.cmDocentes' => fn ($q) => $q
                ->where('vigente_desde', '<=', $fin)
                ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $desde))])
            ->get()->keyBy('id');

        $origenes = $destinos = $participantes = $docentes = [];
        foreach ($detalles as $detalle) {
            $hora = $horarios->get((int) $detalle['horario_base_id']);
            $bloque = $bloques->get((int) $detalle['bloque_nuevo_id']);
            if (! $hora?->curso || ! $hora->cursoMateria || $hora->cursoMateria->curso_id !== $hora->curso_id
                || $hora->vigente_desde > $desde || ($hora->vigente_hasta && $hora->vigente_hasta < $fin)
                || $hora->dia_semana < 1 || $hora->dia_semana > 5) {
                return $this->error('origen', 'La clase de origen no está disponible durante todo el período.');
            }

            $turnos = $escuela->turnosVisiblesParaCurso($hora->curso->turno);
            foreach ([$bloques->get($hora->bloque_id), $bloque] as $b) {
                if (! $b || ! $b->es_editable || $b->tipo !== 'clase' || ! in_array($b->turno, $turnos, true)
                    || $b->hora_inicio->format('H:i:s') >= $b->hora_fin->format('H:i:s')) {
                    return $this->error('bloque', 'Elegí un bloque de clase habilitado para el curso.');
                }
            }

            $origen = new ModuloHorario($hora, $hora->dia_semana, $bloques[$hora->bloque_id]);
            $destino = new ModuloHorario($hora, (int) $detalle['dia_nuevo'], $bloque);
            if ($origen->franja === $destino->franja || isset($destinos[$destino->celda]) || isset($origenes[$origen->celda])) {
                return $this->error('movimiento', 'Hay una celda repetida o un movimiento sin efecto.');
            }
            $asignaciones = $hora->cursoMateria->cmDocentes->filter(fn ($a) => $a->vigente_desde->toDateString() <= $desde);
            if ($asignaciones->count() !== 1) {
                return $this->error('docente', 'Se requiere un docente asignado al inicio de cada movimiento.');
            }
            $cm = $hora->curso_materia_id;
            $docentes[$asignaciones->first()->docente_id] = true;
            $participantes[$cm]['origen'][$origen->franja] = $origen;
            $participantes[$cm]['destino'][$destino->franja] = $destino;
            $origenes[$origen->celda] = $origen;
            $destinos[$destino->celda] = $destino;
        }

        if ($tipo === 'cambio' && count($participantes) !== 1) {
            return $this->error('cambio', 'El cambio simple debe corresponder a una sola materia de curso.');
        }
        if ($tipo === 'permuta' && (count($docentes) !== 2 || ! $this->intercambioValido(array_values($participantes)))) {
            return $this->error('permuta', 'Dos docentes deben intercambiar franjas. Los módulos adicionales deben ser contiguos.');
        }

        $afectadas = $origenes + $destinos;
        $conflictos = $this->disponibilidad->conflictos(
            $afectadas, $destinos, $horarios->except($ids),
            $bloques, $desde, $fin, $actual
        );
        if ($conflictos) {
            return ['celdas' => [], 'conflictos' => $conflictos];
        }

        return $this->vistaPrevia($origenes, $destinos);
    }

    /** @param array<string, ModuloHorario> $origenes
     * @param  array<string, ModuloHorario>  $destinos
     */
    private function vistaPrevia(array $origenes, array $destinos): array
    {
        $celdas = [];
        foreach ($origenes + $destinos as $clave => $modulo) {
            $antes = $origenes[$clave]->origen->curso_materia_id ?? null;
            $despues = $destinos[$clave]->origen->curso_materia_id ?? null;
            if ($antes !== $despues) {
                $celdas[] = $modulo->posicion() + ['antes' => $antes, 'despues' => $despues];
            }
        }

        // Por cada módulo retirado se debe colocar uno de la misma materia de curso.
        $carga = static fn (string $lado) => collect($celdas)->pluck($lado)->filter()->countBy()->sortKeys()->all();
        if ($carga('antes') !== $carga('despues')) {
            return $this->error('carga', 'El movimiento alteraría la carga horaria.');
        }

        return $celdas ? ['celdas' => $celdas, 'conflictos' => []] : $this->error('movimiento', 'La grilla quedaría igual.');
    }

    private function intercambioValido(array $partes): bool
    {
        if (count($partes) !== 2) {
            return false;
        }
        foreach ($partes as $i => $parte) {
            $opuestos = $partes[1 - $i]['origen'];
            $comunes = array_intersect_key($parte['destino'], $opuestos);
            if (count($comunes) !== min(count($parte['destino']), count($opuestos))) {
                return false;
            }
            // Todo módulo adicional debe extender una franja intercambiada sin dejar huecos.
            $extras = array_diff_key($parte['destino'], $opuestos);
            while ($extras) {
                $cantidad = count($extras);
                foreach ($extras as $clave => $extra) {
                    if (collect($comunes)->contains(fn ($m) => $extra->contiguo($m))) {
                        $comunes[$clave] = $extra;
                        unset($extras[$clave]);
                    }
                }
                if (count($extras) === $cantidad) {
                    return false;
                }
            }
        }

        return true;
    }

    private function error(string $campo, string $mensaje): array
    {
        return ['celdas' => [], 'conflictos' => [$campo => [$mensaje]]];
    }
}
