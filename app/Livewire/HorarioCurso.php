<?php

namespace App\Livewire;
use App\Models\BloqueHorario;

use App\Models\CursoMateria;
use App\Models\CambioHorarioDetalle;
use App\Models\Curso;
use App\Models\HorarioBase;
use App\Support\Horarios\HorarioCursoGridBuilder;
use App\Support\Horarios\TurnoHelper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use App\Models\Institucion;
use App\Support\Instituciones\InstitucionContext;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class HorarioCurso extends Component
{
    protected const FECHA_VIGENCIA_INICIAL = '2026-01-01';

    protected $listeners = ['curso-materias-actualizadas' => '$refresh'];

    public $cursoId = null;
    public $turnoVista = 'maniana';
    public $celdaSeleccionada = null;
    public $cursoMateriaSeleccionada = null;


    public function mount($cursoId = null)
    {
        $this->cursoId = $cursoId;
    }

    public function getCursosProperty()
    {
        return Curso::orderBy('anio')->orderBy('division')->get();
    }

    public function getGrillasProperty()
    {
        return $this->gridBuilder()->build($this->cursoId ? (int) $this->cursoId : null);
    }

    private function escuelaEnPreparacion(bool $bloquear = false): Institucion
    {
        Gate::authorize('schedules.update');
        $escuela = Institucion::query()->when($bloquear, fn ($q) => $q->lockForUpdate())
            ->findOrFail(app(InstitucionContext::class)->id());
        abort_if($escuela->grilla_frizada, 403, 'La grilla ya está frizada.');

        return $escuela;
    }

    public function frizar(): void
    {
        DB::transaction(function () {
            $escuela = $this->escuelaEnPreparacion(true);
            if (!HorarioBase::vigente()->whereNotNull('curso_materia_id')->exists()) {
                $this->addError('frizado', 'Cargá horarios antes de frizar la grilla.');
                return;
            }
            $escuela->grilla_frizada = true;
            $escuela->save();
        });
    }

    public function editarCelda($bloqueId, $dia)
    {
        $this->escuelaEnPreparacion();
        abort_if(auth()->user()->isSuperAdmin(), 403);

        $this->resetValidation('celda');
        $this->celdaSeleccionada = [
            'bloque_id' => $bloqueId,
            'dia' => $dia,
        ];

        $horarioExistente = HorarioBase::where([
            'curso_id' => $this->cursoId,
            'bloque_id' => $bloqueId,
            'dia_semana' => $dia,
        ])
            ->vigente()
            ->first();

        $this->cursoMateriaSeleccionada = $horarioExistente?->curso_materia_id;

        $this->dispatch('abrir-modal-editar-celda');
    }

    public function guardarCelda()
    {
        DB::transaction(function () {
            $escuela = $this->escuelaEnPreparacion(true);
            abort_if(auth()->user()->isSuperAdmin(), 403);
            $this->guardarEnPreparacion($escuela);
        });
    }

    private function guardarEnPreparacion(Institucion $escuela): void
    {
        if (!$this->celdaSeleccionada || !$this->cursoId) {
            return;
        }

        $bloqueId = (int) $this->celdaSeleccionada['bloque_id'];
        $dia = (int) $this->celdaSeleccionada['dia'];
        $curso = Curso::findOrFail($this->cursoId);
        abort_unless($dia >= 1 && $dia <= 5 && BloqueHorario::whereKey($bloqueId)
            ->where('es_editable', true)->where('tipo', 'clase')
            ->whereIn('turno', $escuela->turnosVisiblesParaCurso($curso->turno))->exists(), 422);
        $reservada = CambioHorarioDetalle::whereHas('cambio', fn ($q) => $q->whereNotIn('estado', ['anulado', 'finalizado']))
            ->whereHas('horarioBase', fn ($q) => $q->where('curso_id', $curso->id))
            ->where(fn ($q) => $q->whereHas('horarioBase', fn ($q) => $q->where('bloque_id', $bloqueId)->where('dia_semana', $dia))
                ->orWhere(fn ($q) => $q->where('bloque_nuevo_id', $bloqueId)->where('dia_nuevo', $dia)))
            ->exists();
        if ($reservada) {
            $this->addError('celda', 'Un trámite ya utiliza esta celda como origen o destino.');
            return;
        }
        $vigenteDesde = $this->fechaVigencia();

        $queryCelda = HorarioBase::query()
            ->where('curso_id', $this->cursoId)
            ->where('bloque_id', $bloqueId)
            ->where('dia_semana', $dia);

        $horarioVigente = (clone $queryCelda)
            ->vigente()
            ->first();

        // Reusar la versión del día para evitar colisiones con el unique SCD2.
        $versionHoy = (clone $queryCelda)
            ->where('vigente_desde', $vigenteDesde)
            ->first();

        $cursoMateriaId = $this->cursoMateriaSeleccionada
            ? (int) $this->cursoMateriaSeleccionada
            : null;

        if ($cursoMateriaId === null && !$horarioVigente && !$versionHoy) {
            $this->dispatch('cerrar-modal-editar-celda');
            return;
        }

        if ($cursoMateriaId !== null) {
            $materiaEsValida = CursoMateria::whereKey($cursoMateriaId)
                ->where('curso_id', $this->cursoId)
                ->exists();

            if (!$materiaEsValida) {
                return;
            }
        }

        if (
            $horarioVigente
            && (string) $horarioVigente->vigente_desde === $vigenteDesde
            && (int) $horarioVigente->curso_materia_id === $cursoMateriaId
        ) {
            $this->dispatch('cerrar-modal-editar-celda');
            return;
        }

        if ($versionHoy) {
            $versionHoy->update([
                'curso_materia_id' => $cursoMateriaId,
                'vigente_hasta' => null,
                'es_vigente' => true,
                'cambio_horario_id' => null,
            ]);

            if ($horarioVigente && $horarioVigente->id !== $versionHoy->id) {
                $this->cerrarHorarioVigente($horarioVigente, $vigenteDesde);
            }
        } else {
            if ($horarioVigente) {
                $this->cerrarHorarioVigente($horarioVigente, $vigenteDesde);
            }

            HorarioBase::create([
                'curso_id' => $this->cursoId,
                'bloque_id' => $bloqueId,
                'dia_semana' => $dia,
                'curso_materia_id' => $cursoMateriaId,
                'vigente_desde' => $vigenteDesde,
                'vigente_hasta' => null,
                'es_vigente' => true,
                'cambio_horario_id' => null,
            ]);
        }

        $this->dispatch('cerrar-modal-editar-celda');
    }

    // HELPER EDICIÓN DE CELDAS
    public function getCursoMateriasProperty()
    {
        if (!$this->cursoId) {
            return collect();
        }

        return $this->cursoMateriasConCarga
            ->filter(function ($cm) {
                // Siempre permitir la materia actualmente seleccionada
                if ($cm->id == $this->cursoMateriaSeleccionada) {
                    return true;
                }

                // Ocultar si ya completó sus horas
                return $cm->horario_base_count < $cm->horas_totales;
            });
    }

    public function designacionTurno(string $turno): string
    {
        return TurnoHelper::designacionTurno($turno);
    }

    public function getAdvertenciasProperty()
    {
        return $this->gridBuilder()->warnings($this->cursoId ? (int) $this->cursoId : null);
    }

    public function getCursoSeleccionadoProperty()
    {
        return $this->gridBuilder()->getCursoSeleccionado($this->cursoId ? (int) $this->cursoId : null);
    }

    public function getCursoMateriasConCargaProperty()
    {
        return $this->gridBuilder()->getCursoMateriasConCarga($this->cursoId ? (int) $this->cursoId : null);
    }

    private function fechaVigencia(): string
    {
        $hoy = Carbon::today();
        $inicio = Carbon::parse(static::FECHA_VIGENCIA_INICIAL);

        return $hoy->lessThan($inicio) ? $inicio->toDateString() : $hoy->toDateString();
    }

    private function cerrarHorarioVigente(HorarioBase $horario, string $vigenteDesde): void
    {
        $horario->update([
            'es_vigente' => false,
            'vigente_hasta' => Carbon::parse($vigenteDesde)->subDay()->toDateString(),
            'cambio_horario_id' => null,
        ]);
    }

    public function render()
    {
        $frizada = app(InstitucionContext::class)->institucion()?->grilla_frizada ?? true;
        $gestiona = Gate::allows('schedules.update');

        return view('livewire.horario-curso', [
            'frizada' => $frizada,
            'puedeFrizar' => !$frizada && $gestiona,
            'puedeEditarHorarios' => !$frizada && $gestiona && !auth()->user()->isSuperAdmin(),
        ]);
    }

    private function gridBuilder(): HorarioCursoGridBuilder
    {
        return app(HorarioCursoGridBuilder::class);
    }
}
