<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitucion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CambioHorario extends Model
{
    use BelongsToInstitucion;

    protected $table = 'cambios_horario';

    const ESTADOS = [
        'borrador',
        'autorizado',
        'firmado',
        'activo',
        'finalizado',
        'anulado',
    ];


    protected $fillable = [
        'institucion_id',
        'numero_acta',
        'anio_acta',
        'duracion',
        'tipo_cambio',
        'docente_id',
        'curso_id',
        'materia_id',
        'ciclo_lectivo',
        'acta',
        'path_acta',
        'estado',
        'fecha_desde',
        'fecha_hasta',
        'autorizado_por',
        'autorizado_en',
        'firmado_por',
        'firmado_en',
        'firmas_verificadas_en',
        'activado_por',
        'activado_en',
        'finalizado_por',
        'finalizado_en',
        'anulado_por',
        'anulado_en',
        'pedido_por',
        'pedido_en',
    ];

    protected $casts = [
        'numero_acta' => 'integer',
        'anio_acta' => 'integer',
        'ciclo_lectivo' => 'integer',
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
        'autorizado_en' => 'date',
        'firmado_en' => 'date',
        'firmas_verificadas_en' => 'datetime',
        'activado_en' => 'date',
        'finalizado_en' => 'date',
        'anulado_en' => 'datetime',
        'pedido_en' => 'date',
    ];


    public function detalles()
    {
        return $this->hasMany(CambioHorarioDetalle::class);
    }

    public function documento()
    {
        return $this->hasOne(DocumentoCambio::class);
    }

    public function solicitante()
    {
        return $this->belongsTo(User::class, 'pedido_por');
    }

    public function docente()
    {
        return $this->belongsTo(Docente::class);
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    public function materia()
    {
        return $this->belongsTo(Materia::class);
    }

    public function puedeAutorizar(): bool
    {
        return $this->estado === 'borrador' && $this->detalles()->exists() && (bool) $this->acta;
    }

    public function puedeAnular(): bool
    {
        return in_array($this->estado, ['borrador', 'autorizado'], true);
    }

    public function estaActivoEnFecha($fecha): bool
    {
        return $this->estado === 'activo'
            && $fecha >= $this->fecha_desde
            && ($this->fecha_hasta === null || $fecha <= $this->fecha_hasta);
    }

    // método temporal que releva al momento de aprobar un cambio (estado activo)
    public function haySuperposicion(): bool
    {
        return CambioHorarioDetalle::where('horario_base_id', $this->horario_base_id)
            ->whereHas('cambio', function ($q) {
                $q->whereIn('estado', ['autorizado', 'firmado', 'activo'])
                    ->where(function ($query) {
                        $query->whereBetween('fecha_desde', [$this->fecha_desde, $this->fecha_hasta])
                            ->orWhereBetween('fecha_hasta', [$this->fecha_desde, $this->fecha_hasta])
                            ->orWhere(function ($q2) {
                                $q2->where('fecha_desde', '<=', $this->fecha_desde)
                                    ->where('fecha_hasta', '>=', $this->fecha_hasta);
                            });
                    });
            })
            ->exists();
    }

    // MÁQUINA DE ESTADOS: BORRADOR -> AUTORIZADO -> FIRMADO -> ACTIVO -> FINALIZADO
    public function autorizar(User $user)
    {
        if ($this->estado !== 'borrador') {
            throw new \Exception('Solo puede autorizarse un borrador.');
        }

        if (! $this->detalles()->exists()) {
            throw new \Exception('Debe cargar al menos un detalle antes de autorizar.');
        }

        if (! $this->acta) {
            throw new \Exception('Debe generar y finalizar el acta antes de autorizar.');
        }

        if (! Gate::forUser($user)->allows('schedule_changes.approve')) {
            throw new \Exception('No tiene permisos para autorizar.');
        }

        $this->update([
            'estado' => 'autorizado',
            'autorizado_por' => $user->id,
            'autorizado_en' => now(),
        ]);

        $this->olvidarCacheDashboard();
    }
    public function firmar(User $user, ?string $pathActa = null, bool $verificadas = false)
    {
        if ($this->estado !== 'autorizado') {
            throw new \Exception('Debe estar autorizado.');
        }

        if (! Gate::forUser($user)->allows('schedule_changes.sign')) {
            throw new \Exception('No tiene permisos para firmar.');
        }

        $data = [
            'estado' => 'firmado',
            'firmado_por' => $user->id,
            'firmado_en' => now(),
        ];

        if (!$pathActa || !$verificadas) {
            throw new \DomainException('Se requiere el documento y la verificación de firmas.');
        }
        $data['firmas_verificadas_en'] = now();

        $data['path_acta'] = $pathActa;

        $this->update($data);

        $this->olvidarCacheDashboard();
    }

    public function anular(User $user): void
    {
        if (!$this->puedeAnular()) {
            throw new \Exception('Solo puede anularse un cambio en borrador o autorizado.');
        }

        if (! Gate::forUser($user)->allows('schedule_changes.delete')) {
            throw new \Exception('No tiene permisos para anular este cambio.');
        }

        $this->update([
            'estado' => 'anulado',
            'anulado_por' => $user->id,
            'anulado_en' => now(),
        ]);

        $this->olvidarCacheDashboard();
    }
    public function activar(User $user)
    {
        if ($this->tipo_cambio === 'permuta') {
            throw new \DomainException('La aplicación de permutas a la grilla todavía no está habilitada.');
        }
        if ($this->estado !== 'firmado') {
            throw new \Exception('Debe estar firmado.');
        }

        if (! Gate::forUser($user)->allows('schedule_changes.effective')) {
            throw new \Exception('No tiene permisos para efectivizar.');
        }

        if (!$this->puedeActivarse()) {
            throw new \Exception('Existe superposición con otro cambio.');
        }

        $this->update([
            'estado' => 'activo',
            'activado_por' => $user->id,
            'activado_en' => now(),
        ]);

        $this->olvidarCacheDashboard();
    }
    public function finalizar(User $user)
    {
        if ($this->estado !== 'activo') {
            throw new \Exception('Solo puede finalizarse un cambio activo.');
        }

        if (! Gate::forUser($user)->allows('schedule_changes.effective')) {
            throw new \Exception('No tiene permisos para finalizar.');
        }

        $this->update([
            'estado' => 'finalizado',
            'finalizado_por' => $user->id,
            'finalizado_en' => now(),
        ]);

        $this->olvidarCacheDashboard();
    }

    public function puedeActivarse(): bool
    {
        if (! $this->detalles()->exists()) {
            return false;
        }

        foreach ($this->detalles as $detalle) {

            $conflicto = CambioHorarioDetalle::where('horario_base_id', $detalle->horario_base_id)
                ->whereHas('cambio', function ($q) {
                    $q->where('estado', 'activo')
                        ->where('id', '!=', $this->id)
                        ->where(function ($query) {
                            $query->where(function ($q2) {
                                $q2->whereNull('fecha_hasta')
                                    ->orWhere('fecha_hasta', '>=', $this->fecha_desde);
                            })->where('fecha_desde', '<=', $this->fecha_hasta ?? $this->fecha_desde);
                        });
                })
                ->exists();

            if ($conflicto) {
                return false;
            }
        }

        return true;
    }

    public function asignarNumeroActaSiCorresponde(): void
    {
        if ($this->numero_acta && $this->anio_acta) {
            return;
        }

        DB::transaction(function () {
            $cambio = static::query()
                ->whereKey($this->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cambio->numero_acta && $cambio->anio_acta) {
                $this->forceFill([
                    'numero_acta' => $cambio->numero_acta,
                    'anio_acta' => $cambio->anio_acta,
                ]);
                return;
            }

            $anio = (int) ($cambio->ciclo_lectivo ?: now()->format('Y'));

            $ultimoNumero = static::query()
                ->where('institucion_id', $cambio->institucion_id)
                ->where('anio_acta', $anio)
                ->whereNotNull('numero_acta')
                ->lockForUpdate()
                ->max('numero_acta');

            $cambio->update([
                'anio_acta' => $anio,
                'numero_acta' => ((int) $ultimoNumero) + 1,
            ]);

            $this->forceFill([
                'anio_acta' => $cambio->anio_acta,
                'numero_acta' => $cambio->numero_acta,
            ]);
        });
    }

    // método en progreso que pone envigencia un cambio de horario
    public function horarioEfectivo($fecha)
    {
        $detalle = $this->cambioActivoEnFecha($fecha);

        if (! $detalle) {
            return $this;
        }

        return (object) [
            'docente_id' => $detalle->n_doc_id ?? $this->docente_id,
            'bloque_id' => $detalle->n_blq_id ?? $this->bloque_id,
            'curso_id' => $detalle->n_curso_id ?? $this->curso_id,
            'dia' => $detalle->dia_nuevo ?? $this->dia,
            'es_cambio' => true,
            'cambio_id' => $detalle->cambio->id,
        ];
    }

    // accesor para acceder correctamente al dato de "duracion"
    public function getDuracionBDAttribute(): string
    {
        return match ($this->duracion) {
            'temporal' => 'Temporal',
            'permanente' => 'Permanente',
            default => '—',
        };
    }

    // accesor para acceder correctamente al dato de "tipo_cambio"
    public function getTipoCambioBDAttribute(): string
    {
        return match ($this->tipo_cambio) {
            'cambio' => 'Cambio de horario',
            'permuta' => 'Permuta de horario',
            default => '—',
        };
    }

    public function getCuerpoActaAttribute(): string
    {
        $html = (string) ($this->acta ?? '');

        if ($html === '' || (!str_contains($html, 'acta-documento') && !str_contains($html, 'id="acta"'))) {
            return $html;
        }

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return $html;
        }

        $xpath = new \DOMXPath($document);
        $nodes = $xpath->query(
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' acta-body ') or contains(concat(' ', normalize-space(@class), ' '), ' card-body ')]"
        );
        $body = $nodes?->item(0);

        if (!$body) {
            return $html;
        }

        $contenido = '';

        foreach ($body->childNodes as $child) {
            $contenido .= $document->saveHTML($child);
        }

        return trim($contenido);
    }

    private function olvidarCacheDashboard(): void
    {
        Cache::forget('dashboard.cambios_horarios');
        Cache::forget('dashboard.cambios_horarios.' . $this->institucion_id);
    }
}
