<?php

namespace App\Support\Horarios;

use App\Models\BloqueHorario;
use App\Models\HorarioBase;

final readonly class ModuloHorario
{
    public string $inicio;

    public string $fin;

    public string $celda;

    public string $franja;

    public function __construct(
        public HorarioBase $origen,
        public int $dia,
        public BloqueHorario $bloque,
    ) {
        $this->inicio = $bloque->hora_inicio->format('H:i:s');
        $this->fin = $bloque->hora_fin->format('H:i:s');
        $this->celda = "{$origen->curso_id}:{$dia}:{$bloque->id}";
        $this->franja = "{$dia}:{$this->inicio}:{$this->fin}";
    }

    public function posicion(): array
    {
        return [
            'curso_id' => $this->origen->curso_id,
            'dia_semana' => $this->dia,
            'bloque_id' => $this->bloque->id,
        ];
    }

    public function descripcion(): string
    {
        return TurnoHelper::designacionDia($this->dia).' '.substr($this->inicio, 0, 5).'–'.substr($this->fin, 0, 5);
    }

    public function coincide(self $otro): bool
    {
        return $this->dia === $otro->dia && $this->inicio < $otro->fin && $otro->inicio < $this->fin;
    }

    public function contiguo(self $otro): bool
    {
        return $this->dia === $otro->dia && ($this->fin === $otro->inicio || $otro->fin === $this->inicio);
    }
}
