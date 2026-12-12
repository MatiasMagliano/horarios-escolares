<?php

namespace App\Livewire;

use App\Models\BloqueHorario;
use App\Models\Docente;
use App\Support\Horarios\DisponibilidadHoraria;
use App\Support\Instituciones\InstitucionContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class HorarioDocente extends Component
{
    #[Locked]
    public ?int $persona = null;

    public string $fecha = '';

    #[Locked]
    public array $franja = [];

    #[On('consultar-docente')]
    public function abrir(int $docente, ?string $fecha = null, array $franja = []): void
    {
        $this->persona = $this->buscar($docente)->id;
        $this->fecha = $fecha ?? today()->toDateString();
        $this->franja = validator($franja, [
            'dia' => 'integer|between:1,5',
            'inicio' => 'date_format:H:i',
            'fin' => 'date_format:H:i',
            'desde' => 'date_format:Y-m-d',
            'hasta' => 'date_format:Y-m-d',
        ])->validate();
        $this->resetValidation();
        $this->dispatch('mostrar-semana')->self();
    }

    private function buscar(int $id): Docente
    {
        Gate::authorize('teachers.view');
        $escuela = app(InstitucionContext::class)->id();
        abort_unless($escuela && auth()->user()->puedeAccederInstitucion($escuela), 403);

        return Docente::where('institucion_id', $escuela)->find($id) ?? abort(404);
    }

    public function render(DisponibilidadHoraria $consulta)
    {
        $docente = $this->persona ? $this->buscar($this->persona) : null;
        $filas = $celdas = [];
        if ($docente && validator(['fecha' => $this->fecha], ['fecha' => 'required|date_format:Y-m-d'])->passes()) {
            $fecha = $this->fecha;
            $filas = BloqueHorario::orderBy('hora_inicio')->orderBy('orden')->get()->groupBy('turno');
            $reservas = $consulta->reservas($fecha, $fecha, null);
            $horarios = $consulta->horarios($fecha, $fecha)
                ->whereHas('cursoMateria.cmDocentes', fn ($q) => $q->where('docente_id', $docente->id)
                    ->where('vigente_desde', '<=', $fecha)
                    ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $fecha)))
                ->get();
            foreach ($horarios as $h) {
                $temporal = $reservas->get($h->cambio_horario_id);
                if ($temporal?->estado === 'activo' && $temporal->fecha_hasta && $temporal->fecha_hasta->toDateString() < $fecha) {
                    continue;
                }
                $celdas[$h->bloque_id][$h->dia_semana][] = [$h->curso->nombre_completo, $h->cursoMateria->materia->nombre, null];
            }

            foreach ($reservas as $cambio) {
                $retorno = $cambio->estado === 'activo' && $cambio->fecha_hasta && $cambio->fecha_hasta->toDateString() < $fecha;
                if (! $retorno && $cambio->fecha_hasta && $cambio->fecha_hasta->toDateString() < $fecha) {
                    continue;
                }
                foreach ($cambio->detalles as $detalle) {
                    $h = $detalle->horarioBase;
                    if (! $h || ! $h->cursoMateria->cmDocentes->contains(fn ($a) => $a->docente_id === $docente->id
                        && $a->vigente_desde->toDateString() <= $fecha && (! $a->vigente_hasta || $a->vigente_hasta->toDateString() >= $fecha))) {
                        continue;
                    }
                    $bloque = $retorno ? $h->bloque_id : $detalle->bloque_nuevo_id;
                    $dia = $retorno ? $h->dia_semana : $detalle->dia_nuevo;
                    if (in_array([$h->curso->nombre_completo, $h->cursoMateria->materia->nombre, null], $celdas[$bloque][$dia] ?? [], true)) {
                        continue;
                    }
                    $tipo = $retorno ? 'Restitución prevista' : ($cambio->estado === 'activo' ? 'Cambio activo' : 'Reserva');
                    $celdas[$bloque][$dia][] = [$h->curso->nombre_completo, $h->cursoMateria->materia->nombre, "$tipo #$cambio->id"];
                }
            }
        }

        return view('livewire.horario-docente', compact('docente', 'filas', 'celdas'));
    }
}
