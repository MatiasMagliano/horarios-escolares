<div class="border rounded p-3 my-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h5 class="mb-1">Vista previa del horario</h5>
            <div class="text-muted small">Simular no modifica la grilla vigente.</div>
        </div>
        <button type="button" class="btn btn-outline-primary" wire:click="previsualizar" @disabled(!$detallesCambio)>
            Comprobar movimientos
        </button>
    </div>
    @if($errors->has('simulacion'))
        <div class="alert alert-danger mt-3 mb-0" role="alert">
            <strong>Revisá los movimientos antes de continuar.</strong>
            <ul class="mb-0">
                @foreach($errors->get('simulacion') as $motivo)
                    <li class="mb-1">{{ $motivo }}
                        @can('teachers.view')
                            @if($aviso = collect($avisosDocentes)->firstWhere('mensaje', $motivo))
                                @php($datos = ['docente' => $aviso['docente'], 'fecha' => $aviso['desde'], 'franja' => array_intersect_key($aviso, array_flip(['dia','inicio','fin','desde','hasta']))])
                                <button type="button" class="btn btn-sm btn-outline-dark"
                                    x-on:click="$dispatch('consultar-docente', @js($datos))">Ver horario del docente</button>
                            @endif
                        @endcan
                    </li>
                @endforeach
            </ul>
        </div>
    @elseif($vistaPrevia)
        <div class="table-responsive mt-3" role="status">
            <table class="table table-sm align-middle mb-0">
                <caption class="caption-top text-success">Sin conflictos · {{ count($vistaPrevia) }} celdas afectadas</caption>
                <thead><tr><th>Curso</th><th>Día y bloque</th><th>Antes</th><th>Después</th></tr></thead>
                <tbody>
                    @foreach($vistaPrevia as $celda)
                        <tr>
                            <td>{{ $celda['curso'] }}</td>
                            <td>{{ $celda['dia'] }} · {{ $celda['bloque'] }}</td>
                            <td>{{ $celda['antes'] }}</td>
                            <td class="table-success">{{ $celda['despues'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
