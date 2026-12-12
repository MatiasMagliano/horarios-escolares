<?php

namespace Tests\Support;

use App\Models\BloqueHorario;
use App\Models\Curso;
use App\Models\CursoMateria;
use App\Models\Docente;
use App\Models\HorarioBase;
use App\Models\Institucion;
use App\Models\Materia;
use App\Models\User;

trait GrillaSintetica
{
    private Curso $curso;

    private CursoMateria $matematica;

    private CursoMateria $biologia;

    private array $bloques = [];

    private array $horas = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        request()->setUserResolver(fn () => auth()->user());
        request()->setLaravelSession(app('session.store'));
        $escuela = Institucion::create(['nombre_institucion' => 'Prueba', 'slug' => 'prueba']);
        $this->withSession(['institucion_id' => $escuela->id]);
        auth()->user()->activarInstitucion($escuela);
        $this->curso = $this->curso('A');
        $this->matematica = $this->materia($this->curso, 'Matemática', 5);
        $this->biologia = $this->materia($this->curso, 'Biología', 3);
        for ($i = 1; $i <= 8; $i++) {
            $inicio = today()->setTime(8, 0)->addMinutes(($i - 1) * 40);
            $this->bloques[$i] = BloqueHorario::create([
                'nombre' => "M$i", 'orden' => $i, 'turno' => 'maniana',
                'hora_inicio' => $inicio->toTimeString(), 'hora_fin' => $inicio->addMinutes(40)->toTimeString(),
                'duracion_minutos' => 40, 'tipo' => $i === 8 ? 'recreo' : 'clase', 'es_editable' => $i !== 8,
            ]);
        }
        foreach ([1, 2, 4, 5, 6] as $i) {
            $this->horas[$i] = $this->hora($i < 3 ? $this->matematica : $this->biologia, $i);
        }
        foreach ([1, 2, 3] as $i) {
            $this->hora($this->matematica, $i, 2);
        }
    }

    private function curso(string $division): Curso
    {
        return Curso::create(['anio' => 1, 'division' => $division, 'ciclo' => 'CB', 'turno' => 'maniana']);
    }

    private function materia(Curso $curso, string $nombre, int $horas, ?int $docente = null): CursoMateria
    {
        $cm = $curso->cursoMaterias()->create([
            'materia_id' => Materia::create(['nombre' => $nombre])->id, 'horas_totales' => $horas,
        ]);
        $docente ??= Docente::create([
            'nombre' => $nombre, 'nombre_completo' => $nombre, 'dni' => 'test-'.$cm->id, 'nacimiento' => '1990-01-01',
        ])->id;
        $cm->cmDocentes()->create(['docente_id' => $docente, 'vigente_desde' => '2026-03-01']);

        return $cm;
    }

    private function hora(CursoMateria $cm, int $bloque, int $dia = 1): HorarioBase
    {
        return HorarioBase::create([
            'curso_id' => $cm->curso_id, 'curso_materia_id' => $cm->id, 'dia_semana' => $dia,
            'bloque_id' => $this->bloques[$bloque]->id, 'vigente_desde' => '2026-03-01', 'es_vigente' => true,
        ]);
    }
}
