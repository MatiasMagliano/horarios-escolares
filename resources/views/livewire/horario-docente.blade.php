<div x-data x-on:mostrar-semana="if (!$refs.semana.open) $refs.semana.showModal()">
    <dialog wire:ignore.self x-ref="semana" aria-labelledby="titulo-horario-docente"
        class="border-0 shadow rounded p-0" style="width:min(1100px,96vw);max-height:90vh">
        @if($docente)
            <div class="sticky-top bg-body border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 id="titulo-horario-docente" class="mb-1">{{ $docente->nombre_completo }}</h5>
                    <small>Horario semanal de la institución</small>
                </div>
                <label class="small">Vigente al
                    <input type="date" class="form-control" wire:model.live="fecha">
                </label>
                <button type="button" class="btn btn-outline-secondary" x-on:click="$refs.semana.close()">Cerrar</button>
            </div>
            <div class="p-3">
                @if(!$filas)
                    <p>Elegí una fecha válida.</p>
                @endif
                @foreach($filas as $turno => $bloques)
                    <h6>{{ \App\Support\Horarios\TurnoHelper::designacionTurno($turno) }}</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered small align-middle text-center">
                            <thead class="table-light"><tr>
                                <th>Bloque</th>
                                @foreach(['Lunes','Martes','Miércoles','Jueves','Viernes'] as $dia)
                                    <th scope="col">{{ $dia }}</th>
                                @endforeach
                            </tr></thead>
                            <tbody>
                            @foreach($bloques as $b)
                                @php
                                    $inicio = $b->hora_inicio->format('H:i');
                                    $fin = $b->hora_fin->format('H:i');
                                @endphp
                                <tr>
                                    <th scope="row" class="text-nowrap">{{ $b->nombre }}<br>{{ $inicio }}–{{ $fin }}</th>
                                    @for($dia = 1; $dia <= 5; $dia++)
                                        @php
                                            $conflicto = isset($franja['dia'], $franja['inicio'], $franja['fin'], $franja['hasta'])
                                                && $dia == $franja['dia'] && $inicio < $franja['fin'] && $fin > $franja['inicio']
                                                && $fecha >= ($franja['desde'] ?? '') && $fecha <= $franja['hasta']
                                                && isset($celdas[$b->id][$dia]);
                                        @endphp
                                        <td @class(['table-warning' => $conflicto])>
                                            @if($conflicto)<strong>Superposición</strong>@endif
                                            @forelse($celdas[$b->id][$dia] ?? [] as [$curso, $materia, $nota])
                                                <div><strong>{{ $materia }}</strong><br>{{ $curso }}</div>
                                                @if($nota)<small class="text-primary">{{ $nota }}</small>@endif
                                            @empty
                                                <span class="text-muted">{{ $b->tipo === 'recreo' ? 'Recreo' : ($b->es_editable ? 'Libre' : '—') }}</span>
                                            @endforelse
                                        </td>
                                    @endfor
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @endif
    </dialog>
</div>
