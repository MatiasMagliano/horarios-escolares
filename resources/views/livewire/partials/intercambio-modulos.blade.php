<h5>4. Intercambio de módulos</h5>
@if(!$segundaAsignacionId || !$materia_id)
    <p class="text-muted">Elegí los dos docentes y sus materias para ver los horarios disponibles.</p>
@else
    <p>Marcá una clase de cada lado para intercambiarlas. Para mover un módulo adicional, marcá una clase y un hueco del otro lado.</p>
    <div class="row g-3">
        @foreach(['moduloA' => $docente_id, 'moduloB' => $segundoDocenteId] as $campo => $persona)
            @php
                $horas = $this->lados[$campo];
                $primera = $horas->first();
                $movidos = collect($detallesCambio)->where('docente_id', $persona);
                $color = $loop->first ? 'primary' : 'success';
            @endphp
            <div class="col-md-6" wire:key="lado-{{ $campo }}-{{ $persona }}-{{ $primera?->curso_materia_id }}">
                <section class="border rounded h-100 overflow-hidden">
                    <header class="p-3 bg-{{ $color }}-subtle">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <strong>{{ $primera?->cursoMateria->materia->nombre ?? 'Sin módulos vigentes' }}</strong>
                            <span class="badge bg-{{ $color }}">{{ $movidos->count() }} de {{ $horas->count() }}</span>
                        </div>
                        <div class="small">{{ $primera?->docenteVigente->nombre_completo }} · {{ $primera?->curso->nombre_completo }}</div>
                    </header>
                    @php
                        $filas = $horas->toBase()->map(fn($h) => ['hora' => $h, 'dia' => $h->dia_semana, 'bloque' => $h->bloque])
                            ->union($this->huecos[$campo])
                            ->sortBy(fn($f) => [$f['dia'], $f['bloque']->hora_inicio->format('H:i')]);
                    @endphp
                    @foreach($filas as $clave => $fila)
                        @if(!isset($fila['hora']))
                            <label class="border-top p-3 d-flex gap-2 align-items-center bg-body-tertiary" wire:key="{{ $campo }}-{{ $clave }}">
                                <input type="radio" name="{{ $campo }}" wire:model="{{ $campo }}" value="{{ $clave }}"
                                    @disabled($fila['estado']) class="form-check-input mt-0 flex-shrink-0">
                                <span>
                                    {{ $this->diaSemanaTexto($fila['dia']) }} · {{ $this->bloqueTextoActa($fila['bloque']) }}
                                    <small class="d-block {{ $fila['estado'] ? 'text-muted' : 'text-success' }}">
                                        {{ $fila['estado'] ?? 'Libre en el curso' }} · {{ $fila['curso']->nombre_completo }}
                                    </small>
                                </span>
                            </label>
                            @continue
                        @endif
                        @php($hora = $fila['hora'])
                        @php($indice = $movidos->search(fn($d) => $d['horario_base_id'] == $hora->id))
                        <div class="border-top" wire:key="modulo-{{ $hora->id }}-{{ $indice === false ? 'libre' : 'movido' }}">
                            @if($indice === false)
                                <label class="btn w-100 text-start p-3 d-flex gap-2 align-items-center">
                                    <input type="radio" name="{{ $campo }}" wire:model="{{ $campo }}" value="{{ $hora->id }}" class="form-check-input mt-0 flex-shrink-0">
                                    <span>{{ $this->diaSemanaTexto($hora->dia_semana) }} · {{ $this->bloqueTextoActa($hora->bloque) }}</span>
                                </label>
                            @else
                                @php($d = $detallesCambio[$indice])
                                <div class="p-3 d-flex align-items-center justify-content-between gap-2">
                                    <div class="small">
                                        <div class="text-muted">{{ $d['dia_original_texto'] }} · {{ $d['bloque_original_texto'] }}</div>
                                        <strong class="text-{{ $color }}">→ {{ $d['dia_nuevo_texto'] }} · {{ $d['bloque_nuevo_texto'] }}</strong>
                                        @if($d['observaciones']) <div>{{ $d['observaciones'] }}</div> @endif
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="eliminarDetalleCambio({{ $indice }})">Quitar</button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </section>
            </div>
        @endforeach
    </div>
    <div class="text-center mt-3">
        <button type="button" class="btn btn-primary" wire:click="intercambiarModulos" wire:loading.attr="disabled">
            <span aria-hidden="true">⇄</span> Intercambiar
        </button>
    </div>
@endif
