<?php

namespace App\Livewire\Concerns;

use App\Models\BloqueHorario;
use App\Models\Curso;
use App\Models\CursoMateria;
use App\Models\HorarioBase;
use App\Support\Horarios\SimuladorCambioHorario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

trait SimulaMovimientos
{
    public ?int $moduloA = null;
    public ?int $moduloB = null;

    public function intercambiarModulos(): void
    {
        Gate::authorize($this->cambio ? 'schedule_changes.update' : 'schedule_changes.create');
        $this->resetValidation();
        $horas = $this->horariosBaseCambio->keyBy('id');
        $a = $horas->get($this->moduloA);
        $b = $horas->get($this->moduloB);
        $usados = array_column($this->detallesCambio, 'horario_base_id');

        if ($this->tipo_cambio !== 'permuta' || !$a || !$b
            || $a->docenteVigente?->id !== (int) $this->docente_id
            || $b->docenteVigente?->id !== $this->segundoDocenteId
            || $a->curso_materia_id === $b->curso_materia_id
            || in_array($a->id, $usados) || in_array($b->id, $usados)) {
            $this->addError('detalle', 'Elegí un módulo disponible de cada docente.');
            return;
        }

        if ($a->dia_semana === $b->dia_semana && $a->bloque_id === $b->bloque_id) {
            $this->addError('detalle', 'Ambos módulos ya ocupan el mismo día y bloque.');
            return;
        }

        foreach ([[$a, $b], [$b, $a]] as [$origen, $destino]) {
            $this->detallesCambio[] = $this->normalizarDetalleCambio([
                'horario_base_id' => $origen->id,
                'dia_nuevo' => $destino->dia_semana,
                'bloque_nuevo_id' => $destino->bloque_id,
            ], $origen);
        }
        $this->resetDetalleCambioForm();
        $this->invalidarActaPorDetalle();
    }

    public ?int $segundoDocenteId = null;
    public ?int $segundaAsignacionId = null;

    #[Locked]
    public array $vistaPrevia = [];

    public function getSegundasAsignacionesProperty()
    {
        if ($this->tipo_cambio !== 'permuta' || !$this->segundoDocenteId) {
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
        $this->nuevo_bloque_id = null;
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
            if (!$hora?->cmDocenteVigente || $hora->cmDocenteVigente->id !== $detalle['cm_docente_id']
                || $hora->cmDocenteVigente->vigente_desde->toDateString() > $this->fecha_desde) {
                throw ValidationException::withMessages(['detalle' => 'Cambió una asignación o no está vigente al inicio. Volvé a seleccionar los módulos.']);
            }
        }

        $resultado = app(SimuladorCambioHorario::class)->simular(
            $this->tipo_cambio, $this->detallesCambio, $this->fecha_desde,
            $this->duracion === 'temporal' ? $this->fecha_hasta : null, $this->cambio
        );
        if ($resultado['conflictos']) {
            throw ValidationException::withMessages(['simulacion' => collect($resultado['conflictos'])->flatten()->unique()->values()->all()]);
        }

        $celdas = collect($resultado['celdas'])->sortBy(['curso_id', 'dia_semana', 'bloque_id']);
        $materias = CursoMateria::with(['materia', 'cmDocenteVigente.docente'])->findMany($ids)->keyBy('id');
        $cursos = Curso::findMany($celdas->pluck('curso_id'))->keyBy('id');
        $bloques = BloqueHorario::findMany($celdas->pluck('bloque_id'))->keyBy('id');
        $nombre = static function ($id) use ($materias) {
            if (!$id) {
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
