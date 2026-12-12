<h5>4. Cambio de horario</h5>
@php
    $horas = $this->horariosBaseCambio->sortBy(fn($h) => [$h->dia_semana, $h->bloque->hora_inicio->format('H:i')]);
    $primera = $horas->first();
@endphp
@if(!$materia_id)
    <p class="text-muted">Elegí docente, curso y materia para ver los horarios.</p>
@elseif(!$primera && !$detallesCambio)
    <p class="text-muted">La materia seleccionada no tiene módulos vigentes.</p>
@else
    <p>Marcá la clase que querés mover y elegí un día y un bloque de destino.</p>
    <div class="row g-3" wire:key="traslado-{{ $curso_id }}-{{ $materia_id }}-{{ $docente_id }}">
        <div class="col-md-6">
            <section class="border rounded h-100 overflow-hidden">
                <header class="p-3 bg-primary-subtle">
                    <div class="d-flex justify-content-between gap-2">
                        <strong>Horario actual · {{ $primera?->cursoMateria->materia->nombre }}</strong>
                        <span class="badge bg-primary align-self-start">{{ count($detallesCambio) }} de {{ $horas->count() }}</span>
                    </div>
                    <div class="small">{{ $primera?->docenteVigente->nombre_completo }} · {{ $primera?->curso->nombre_completo }}</div>
                </header>
                @foreach($horas as $hora)
                    @continue(in_array($hora->id, array_column($detallesCambio, 'horario_base_id')))
                    <label class="border-top p-3 d-flex gap-2 align-items-center" wire:key="origen-{{ $hora->id }}">
                        <input type="radio" class="form-check-input mt-0 flex-shrink-0" name="origen"
                            wire:model.live="horario_base_id" value="{{ $hora->id }}">
                        <span>{{ $this->diaSemanaTexto($hora->dia_semana) }} · {{ $this->bloqueTextoActa($hora->bloque) }}</span>
                    </label>
                @endforeach
                @foreach($detallesCambio as $indice => $d)
                    <div class="border-top p-3 d-flex align-items-center justify-content-between gap-2" wire:key="traslado-{{ $d['horario_base_id'] }}">
                        <div class="small">
                            <div class="text-muted">{{ $d['dia_original_texto'] }} · {{ $d['bloque_original_texto'] }}</div>
                            <strong class="text-success">→ {{ $d['dia_nuevo_texto'] }} · {{ $d['bloque_nuevo_texto'] }}</strong>
                            @if($d['observaciones']) <div class="text-break">{{ $d['observaciones'] }}</div> @endif
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="eliminarDetalleCambio({{ $indice }})">Quitar</button>
                    </div>
                @endforeach
                @error('horario_base_id') <div class="text-danger small p-2">{{ $message }}</div> @enderror
            </section>
        </div>
        <div class="col-md-6">
            <section class="border rounded h-100 overflow-hidden">
                <header class="p-3 bg-success-subtle">
                    <strong>Nuevo horario</strong>
                    <div class="small">Disponibilidad del curso · {{ $primera?->curso->nombre_completo }}</div>
                </header>
                <div class="d-flex flex-wrap gap-1 p-2" role="group" aria-label="Día de destino">
                    @foreach(range(1, 5) as $dia)
                        <input class="btn-check" type="radio" id="destino-dia-{{ $dia }}" name="destino-dia" wire:model.live="dia_nuevo" value="{{ $dia }}">
                        <label class="btn btn-sm btn-outline-success flex-grow-1" for="destino-dia-{{ $dia }}">{{ $this->diaSemanaTexto($dia) }}</label>
                    @endforeach
                </div>
                @error('dia_nuevo') <div class="text-danger small p-2">{{ $message }}</div> @enderror
                <div wire:key="destinos-{{ $dia_nuevo }}-{{ $horario_base_id }}">
                    @if(!$dia_nuevo)
                        <p class="text-muted small px-3 py-2">Elegí un día para consultar los bloques del curso.</p>
                    @elseif(!$this->estadosDestino)
                        <p class="text-muted small px-3">Revisá las fechas y los bloques habilitados para este curso.</p>
                    @else
                        @foreach($this->bloquesCambioPorFranja as $franja => $bloques)
                            <div class="small fw-semibold bg-body-tertiary px-3 py-1">{{ $this->designacionTurno($franja) }}</div>
                            @foreach($bloques as $bloque)
                                @php($estado = $this->estadosDestino[$bloque->id])
                                <label class="border-top d-flex gap-2 align-items-center px-3 py-2 {{ $estado ? 'text-muted' : '' }}">
                                    <input type="radio" class="form-check-input mt-0 flex-shrink-0" name="destino"
                                        wire:model="nuevo_bloque_id" value="{{ $bloque->id }}" @disabled($estado)>
                                    <span>{{ $this->bloqueTextoActa($bloque) }}</span>
                                    <small class="ms-auto {{ $estado ? '' : 'text-success' }}">{{ $estado ?? 'Libre' }}</small>
                                </label>
                            @endforeach
                        @endforeach
                    @endif
                </div>
                @error('nuevo_bloque_id') <div class="text-danger small p-2">{{ $message }}</div> @enderror
            </section>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 my-3">
        <input type="text" wire:model="observaciones_detalle" class="form-control flex-fill w-auto"
            aria-label="Observaciones del movimiento" placeholder="Observaciones (opcional)" maxlength="255">
        <button type="button" class="btn btn-primary" wire:click="agregarDetalleCambio" wire:loading.attr="disabled">
            Mover módulo
        </button>
    </div>
    @error('observaciones_detalle') <div class="text-danger small">{{ $message }}</div> @enderror
@endif
