<div>
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                <span class="small text-muted">{{ $frizada ? 'Grilla frizada · Los cambios de horario requieren acta.' : 'Grilla en preparación · Carga inicial' }}</span>
                @if($puedeFrizar)
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="frizar"
                        wire:confirm="¿Frizar todos los cursos de la institución? Se cerrará la edición manual para todos los usuarios.">
                        Frizar grilla institucional
                    </button>
                @endif
            </div>
            @error('frizado') <div class="alert alert-danger">{{ $message }}</div> @enderror
            {{-- SELECTORES --}}
            <div class="mb-4 flex gap-4 items-end">
                <div class="form-group">
                    <label class="form-label" for="cursoId">Curso</label>
                    <select wire:model.live="cursoId" wire:key="curso-select" id="cursoId"
                        class="form-select form-select-lg">
                        <option value="">Seleccione un curso...</option>
                        @foreach($this->cursos as $curso)
                        <option value="{{ $curso->id }}">
                            {{ $curso->anio }}º {{ $curso->division }} {{($curso->turno) ? '- ' . $this->designacionTurno($curso->turno) : ''}}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if($this->advertencias)
            <div class="mb-4 flex flex-col gap-2" id="advertencias">
                <div class="alert alert-warning" role="alert">
                    <h4 class="alert-heading">Atención</h4>
                    <hr>
                    @foreach($this->advertencias as $advertencia)
                    <p class="mb-0">{{ $advertencia }}</p>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <div class="card-body">
            @if($cursoId)
                <div class="form-group justify-content-end d-flex">
                    <a
                        href="{{ route('pdf.horario-curso', ['curso' => $cursoId]) }}"
                        class="btn btn-outline-danger"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Descargar PDF
                    </a>
                </div>
                @endif
            {{-- GRILLA --}}
            @if(!$cursoId)
            <div class="alert alert-secondary">
                No hay curso seleccionado...
            </div>
            @else
            @foreach($this->grillas as $turno => $grilla)

            <h4 class="mt-4 mb-2">
                {{-- Este $turno es diferente y no viene del modelo, es una variable local --}}
                Turno {{ $this->designacionTurno($turno) }}
            </h4>

            <div class="table-responsive">
                <table class="table table-bordered table-sm table-fixed">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center align-middle" style="width: 10%;">HORA/DÍA</th>
                            <th class="text-center align-middle" style="width: 18%;">Lunes</th>
                            <th class="text-center align-middle" style="width: 18%;">Martes</th>
                            <th class="text-center align-middle" style="width: 18%;">Miércoles</th>
                            <th class="text-center align-middle" style="width: 18%;">Jueves</th>
                            <th class="text-center align-middle" style="width: 18%;">Viernes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($grilla as $orden => $dias)
                        @php
                            $bloque = $dias['bloque'];
                            $dias = $dias['dias'];
                        @endphp

                        @if($bloque->tipo === 'recreo')
                        <tr class="table-secondary">
                            <th class="text-center small text-muted align-middle">
                                {{ $bloque->hora_inicio->format('H:i') }} - {{ $bloque->hora_fin->format('H:i') }}
                            </th>
                            <td colspan="5" class="text-center fw-bold small text-muted align-middle">
                                RECREO
                            </td>
                        </tr>
                        @continue
                        @endif
                        <tr>

                            {{-- BLOQUE DE CLASES --}}
                            <th class="bg-light small text-center align-middle">
                                {{ $bloque->hora_inicio->format('H:i') }} - {{ $bloque->hora_fin->format('H:i') }}
                            </th>

                            @for($dia = 1; $dia <= 5; $dia++)
                                @php
                                $horario = $dias[$dia] ?? null;
                                $cursoMateria = $horario?->cursoMateria;
                                $materia = $cursoMateria?->materia;
                                $docente = $horario?->docenteVigente;
                                @endphp
                                <td
                                    @if($puedeEditarHorarios)
                                        wire:click="editarCelda({{ $bloque->id }}, {{ $dia }})"
                                    @endif
                                    class="text-center align-middle"
                                    style="{{ $puedeEditarHorarios ? 'cursor: pointer;' : '' }}">
                                @if($materia)
                                <div class="fw-semibold text-center">
                                    {{ $materia->nombre }}
                                </div>
                                <div class="text-muted small text-center">
                                    {{ $docente?->nombre ?? '—' }}
                                    @if($docente && !$docente->activo)
                                    <br>
                                    <span class="badge bg-danger ms-1">
                                        docente inactivo
                                    </span>
                                    @endif
                                </div>
                                @else
                                <span class="text-muted">—</span>
                                @endif
                                </td>
                                @endfor
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted align-middle">
                                Sin horarios cargados
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endforeach
            @endif
        </div>
    </div>

    {{-- MODAL EDITAR CELDA --}}
    @if($puedeEditarHorarios)
    <div wire:ignore.self class="modal fade" id="editarCelda" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">
                        EDICIÓN DE HORARIO
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    @error('celda') <div class="alert alert-danger">{{ $message }}</div> @enderror
                    <div class="mb-3">
                        <label class="form-label">Materia</label>
                        <select wire:model="cursoMateriaSeleccionada" class="form-select">
                            <option value="">— Vaciar celda —</option>

                            @foreach($this->cursoMaterias as $cm)
                            <option value="{{ $cm->id }}">
                                {{ $cm->materia->nombre }}
                                ({{ $cm->horario_base_count }} / {{ $cm->horas_totales }} hs)
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" wire:click="guardarCelda">Guardar</button>
                </div>

            </div>
        </div>
    </div>
    @endif
</div>

<script>
    document.addEventListener('livewire:init', () => {
        const editarCeldaModalEl = document.getElementById('editarCelda');

        Livewire.on('abrir-modal-editar-celda', () => {
            if (!editarCeldaModalEl || typeof bootstrap === 'undefined') return;
            bootstrap.Modal.getOrCreateInstance(editarCeldaModalEl).show();
        });

        Livewire.on('cerrar-modal-editar-celda', () => {
            if (!editarCeldaModalEl || typeof bootstrap === 'undefined') return;
            bootstrap.Modal.getOrCreateInstance(editarCeldaModalEl).hide();
        });
    });
</script>
