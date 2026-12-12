<?php

namespace App\Livewire\Concerns;

use App\Models\BloqueHorario;
use App\Models\Curso;
use App\Models\CursoMateria;
use App\Support\Horarios\DisponibilidadHoraria;
use App\Support\Horarios\HuecosPermuta;
use App\Support\Horarios\SimuladorCambioHorario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

trait SimulaMovimientos
{
    public $moduloA = null;

    public $moduloB = null;

    #[Locked]
    public array $avisosDocentes = [];

    public function getLadosProperty()
    {
        return collect(['moduloA' => $this->docente_id, 'moduloB' => $this->segundoDocenteId])
            ->map(fn ($id) => $this->horariosBaseCambio->filter(fn ($h) => $h->docenteVigente?->id == $id)->keyBy('id'));
    }

    private function periodoMovimientos(): array
    {
        $desde = $this->fecha_desde ?: today()->toDateString();
        $fin = $this->duracion === 'temporal' ? ($this->fecha_hasta ?: $desde) : '9999-12-31';
        if (! validator(compact('desde', 'fin'), ['desde' => 'date_format:Y-m-d', 'fin' => 'date_format:Y-m-d|after_or_equal:desde'])->passes()) {
            return [];
        }

        return [$desde, $fin];
    }

    public function getEstadosDestinoProperty(): array
    {
        $periodo = $this->periodoMovimientos();
        if (! $periodo || ! $this->dia_nuevo || ! $this->curso_id) {
            return [];
        }
        [$desde, $fin] = $periodo;
        $ocupadas = app(DisponibilidadHoraria::class)->ocupacionCursos(
            collect([$this->curso_id]), BloqueHorario::all()->keyBy('id'), $desde, $fin, $this->cambio,
            $this->detallesCambio, array_column($this->detallesCambio, 'horario_base_id')
        );
        $estados = [];
        foreach ($this->bloquesCambio as $bloque) {
            $estados[$bloque->id] = null;
            foreach ($ocupadas[$this->curso_id][$this->dia_nuevo] ?? [] as [$otro, $estado]) {
                if ($otro->hora_inicio < $bloque->hora_fin && $otro->hora_fin > $bloque->hora_inicio) {
                    $estados[$bloque->id] = $estado;
                }
            }
        }

        return $estados;
    }

    public function updatedDiaNuevo(): void
    {
        if ($this->tipo_cambio === 'cambio') {
            $this->nuevo_bloque_id = null;
        }
    }

    public function getHuecosProperty(): array
    {
        $periodo = $this->periodoMovimientos();
        if (! $periodo) {
            return ['moduloA' => [], 'moduloB' => []];
        }

        [$desde, $fin] = $periodo;

        return app(HuecosPermuta::class)->buscar($this->lados, $this->institucion, $desde, $fin, $this->cambio, $this->detallesCambio);
    }

    public function intercambiarModulos(): void
    {
        Gate::authorize($this->cambio ? 'schedule_changes.update' : 'schedule_changes.create');
        $this->resetValidation();
        if ($this->tipo_cambio !== 'permuta' || count($this->participantes()) !== 2
            || ! is_scalar($this->moduloA) || ! is_scalar($this->moduloB)) {
            $this->addError('detalle', 'Elegí un módulo disponible de cada docente.');

            return;
        }

        $a = $this->lados['moduloA']->get($this->moduloA);
        $b = $this->lados['moduloB']->get($this->moduloB);
        $movimientos = [];
        if ($a && $b) {
            $movimientos = [[$a, $b->dia_semana, $b->bloque], [$b, $a->dia_semana, $a->bloque]];
        } elseif ($a || $b) {
            $campo = $a ? 'moduloB' : 'moduloA';
            $hueco = $this->huecos[$campo][$this->$campo] ?? null;
            if ($hueco && ! $hueco['estado'] && $hueco['curso']->id === ($a ?? $b)->curso_id) {
                $movimientos[] = [$a ?? $b, $hueco['dia'], $hueco['bloque']];
            }
        }
        if (! $movimientos) {
            $this->addError('detalle', 'Elegí dos clases o una clase y un hueco disponible.');

            return;
        }

        $nuevos = [];
        foreach ($movimientos as [$origen, $dia, $bloque]) {
            if (in_array($origen->id, array_column($this->detallesCambio, 'horario_base_id'))
                || ($origen->dia_semana == $dia && $origen->bloque_id == $bloque->id)
                || collect($this->detallesCambio)->contains(fn ($d) => $d['curso_id'] == $origen->curso_id
                    && $d['dia_nuevo'] == $dia && $d['bloque_nuevo_id'] == $bloque->id)) {
                $this->addError('detalle', 'El módulo ya está seleccionado o el movimiento no cambia el horario.');

                return;
            }
            $nuevos[] = $this->normalizarDetalleCambio([
                'horario_base_id' => $origen->id, 'dia_nuevo' => $dia, 'bloque_nuevo_id' => $bloque->id,
            ], $origen);
        }
        array_push($this->detallesCambio, ...$nuevos);
        $this->resetDetalleCambioForm();
        $this->invalidarActaPorDetalle();
    }

    public ?int $segundoDocenteId = null;

    public ?int $segundaAsignacionId = null;

    #[Locked]
    public array $vistaPrevia = [];

    public function getSegundasAsignacionesProperty()
    {
        if ($this->tipo_cambio !== 'permuta' || ! $this->segundoDocenteId) {
            return collect();
        }

        return CursoMateria::with(['curso', 'materia'])
            ->whereHas('cmDocentes', fn ($q) => $q->vigente()->where('docente_id', $this->segundoDocenteId))
            ->whereHas('horarioBase', fn ($q) => $q->vigente())
            ->get()->keyBy('id');
    }

    public function updatedSegundoDocenteId(): void
    {
        $this->segundaAsignacionId = null;
        $this->limpiarDetallesCambio();
    }

    public function updatedSegundaAsignacionId(): void
    {
        $this->limpiarDetallesCambio();
    }

    public function updatedHorarioBaseId(): void
    {
        if ($this->tipo_cambio === 'permuta') {
            $this->nuevo_bloque_id = null;
        }
    }

    private function participantes(): array
    {
        $principal = CursoMateria::where('curso_id', $this->curso_id)
            ->where('materia_id', $this->materia_id)
            ->whereHas('cmDocentes', fn ($q) => $q->vigente()->where('docente_id', $this->docente_id))
            ->value('id');
        $ids = $principal ? [$principal] : [];
        if ($this->tipo_cambio === 'permuta' && $this->segundoDocenteId !== (int) $this->docente_id
            && $this->segundasAsignaciones->has($this->segundaAsignacionId)) {
            $ids[] = $this->segundaAsignacionId;
        }

        return $ids;
    }

    public function previsualizar(): void
    {
        $this->avisosDocentes = [];
        $this->vistaPrevia = [];
        $this->resetValidation();
        Gate::authorize($this->cambio ? 'schedule_changes.update' : 'schedule_changes.create');
        $this->validate();
        $ids = $this->participantes();
        if ($this->tipo_cambio === 'permuta' && count($ids) !== 2) {
            throw ValidationException::withMessages(['segundaAsignacionId' => 'Seleccioná dos docentes distintos y sus materias.']);
        }

        $horas = $this->horariosBaseCambioQuery()->get()->keyBy('id');
        foreach ($this->detallesCambio as $detalle) {
            $hora = $horas->get($detalle['horario_base_id']);
            if (! $hora?->cmDocenteVigente || $hora->cmDocenteVigente->id !== $detalle['cm_docente_id']
                || $hora->cmDocenteVigente->vigente_desde->toDateString() > $this->fecha_desde) {
                throw ValidationException::withMessages(['detalle' => 'Cambió una asignación o no está vigente al inicio. Volvé a seleccionar los módulos.']);
            }
        }

        $resultado = app(SimuladorCambioHorario::class)->simular(
            $this->tipo_cambio, $this->detallesCambio, $this->fecha_desde,
            $this->duracion === 'temporal' ? $this->fecha_hasta : null, $this->cambio
        );
        if ($resultado['conflictos']) {
            $this->avisosDocentes = $resultado['avisos'] ?? [];
            throw ValidationException::withMessages(['simulacion' => collect($resultado['conflictos'])->flatten()->unique()->values()->all()]);
        }

        $celdas = collect($resultado['celdas'])->sortBy(['curso_id', 'dia_semana', 'bloque_id']);
        $materias = CursoMateria::with(['materia', 'cmDocenteVigente.docente'])->findMany($ids)->keyBy('id');
        $cursos = Curso::findMany($celdas->pluck('curso_id'))->keyBy('id');
        $bloques = BloqueHorario::findMany($celdas->pluck('bloque_id'))->keyBy('id');
        $nombre = static function ($id) use ($materias) {
            if (! $id) {
                return 'Libre';
            }
            $cm = $materias->get($id);

            return $cm->materia->nombre.' · '.$cm->cmDocenteVigente->docente->nombre_completo;
        };
        $this->vistaPrevia = $celdas->map(fn ($celda) => [
            'curso' => $cursos[$celda['curso_id']]->nombre_completo,
            'dia' => $this->diaSemanaTexto($celda['dia_semana']),
            'bloque' => $this->bloqueTextoActa($bloques[$celda['bloque_id']]),
            'antes' => $nombre($celda['antes']),
            'despues' => $nombre($celda['despues']),
        ])->values()->all();
    }
}
