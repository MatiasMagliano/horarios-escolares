<fieldset class="border rounded p-3 mb-4">
    <legend class="float-none w-auto px-2 fs-6">Segundo participante</legend>
    <div class="row g-3">
        <div class="col-md-5">
            <label for="segundo-docente" class="form-label">Docente</label>
            <select id="segundo-docente" wire:model.live="segundoDocenteId" class="form-select" @disabled(!$materia_id)>
                <option value="">Elegí otro docente</option>
                @foreach($docentes as $persona)
                    @if($persona->id != $docente_id)
                        <option value="{{ $persona->id }}">{{ $persona->nombre_completo }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div class="col-md-7">
            <label for="segunda-asignacion" class="form-label">Curso y materia</label>
            <select id="segunda-asignacion" wire:key="segunda-{{ $segundoDocenteId }}" wire:model.live="segundaAsignacionId"
                class="form-select" @disabled(!$segundoDocenteId)>
                <option value="">Elegí una asignación con horario</option>
                @foreach($this->segundasAsignaciones as $asignacion)
                    <option value="{{ $asignacion->id }}">{{ $asignacion->curso->nombre_completo }} · {{ $asignacion->materia->nombre }} ({{ $asignacion->horas_totales }} h)</option>
                @endforeach
            </select>
            @if($segundoDocenteId && $this->segundasAsignaciones->isEmpty())
                <div class="form-text">Este docente no tiene módulos vigentes.</div>
            @endif
            @error('segundaAsignacionId') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
    </div>
</fieldset>
