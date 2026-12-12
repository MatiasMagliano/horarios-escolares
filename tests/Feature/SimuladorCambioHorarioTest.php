<?php

namespace Tests\Feature;

use App\Models\BloqueHorario;
use App\Models\CambioHorario;
use App\Models\Curso;
use App\Models\CursoMateria;
use App\Models\Docente;
use App\Models\EspacioFisico;
use App\Models\HorarioBase;
use App\Models\Institucion;
use App\Models\Materia;
use App\Models\User;
use App\Support\Horarios\SimuladorCambioHorario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SimuladorCambioHorarioTest extends TestCase
{
    use RefreshDatabase;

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

    private function movimiento(int $de, int $a, int $dia = 1): array
    {
        return ['horario_base_id' => $this->horas[$de]->id, 'dia_nuevo' => $dia, 'bloque_nuevo_id' => $this->bloques[$a]->id];
    }

    private function simular(array $destinos, string $tipo = 'permuta', ?CambioHorario $actual = null): array
    {
        $detalles = [];
        foreach ($destinos as $de => $a) {
            $detalles[] = is_array($a) ? $a : $this->movimiento($de, $a);
        }

        return app(SimuladorCambioHorario::class)->simular($tipo, $detalles, '2026-05-04', '2026-05-17', $actual);
    }

    public function test_p01_p02_intercambio_completo_sin_escrituras(): void
    {
        DB::enableQueryLog();
        $pares = [1 => 4, 2 => 5, 4 => 1, 5 => 2];
        foreach ([$pares, $pares + [6 => 3]] as $movimientos) {
            $resultado = $this->simular($movimientos);
            $this->assertSame([], $resultado['conflictos']);
            $final = array_column($resultado['celdas'], 'despues', 'bloque_id');
            $this->assertCount(count($movimientos) === 4 ? 4 : 6, $final);
            foreach ($movimientos as $de => $a) {
                $this->assertSame($this->horas[$de]->curso_materia_id, $final[$this->bloques[$a]->id]);
            }
            if (isset($movimientos[6])) {
                $this->assertNull($final[$this->bloques[6]->id]);
            }
        }
        foreach (DB::getQueryLog() as $query) {
            $this->assertStringStartsWith('select', strtolower($query['query']));
        }
    }

    public function test_p03_modulo_adicional_debe_ser_libre_y_contiguo(): void
    {
        $movimientos = [1 => 4, 2 => 5, 4 => 1, 5 => 2];
        $this->assertArrayHasKey('permuta', $this->simular($movimientos + [6 => 7])['conflictos']);
        $this->hora($this->materia($this->curso, 'Historia', 1), 3);
        $r = $this->simular($movimientos + [6 => 3]);
        $this->assertArrayHasKey('curso', $r['conflictos']);
        $this->assertSame([], $r['celdas']);
    }

    public function test_p04_dos_cursos_comparten_laboratorio(): void
    {
        $lab = EspacioFisico::create(['nombre' => 'Laboratorio', 'tipo' => 'lab-informatica']);
        $this->matematica->update(['espacio_fisico_id' => $lab->id]);
        $otra = $this->materia($this->curso('B'), 'Informática', 1);
        $otra->update(['espacio_fisico_id' => $lab->id]);
        $this->horas[3] = $this->hora($otra, 3);
        $r = $this->simular([1 => 3, 3 => 1]);
        $this->assertSame([], $r['conflictos']);
        $this->assertCount(4, $r['celdas']);
        $tercera = $this->materia($this->curso('C'), 'Física', 1);
        $tercera->update(['espacio_fisico_id' => $lab->id]);
        $this->hora($tercera, 3);
        $this->assertArrayHasKey('espacio', $this->simular([1 => 3, 3 => 1])['conflictos']);
    }

    public function test_p05_docente_en_otro_bloque_con_solapamiento_parcial(): void
    {
        $otra = $this->materia($this->curso('B'), 'Física', 1, $this->matematica->cmDocenteVigente->docente_id);
        $this->bloques[7]->update(['hora_inicio' => '09:50', 'hora_fin' => '10:30']);
        $this->hora($otra, 7);
        $this->assertArrayHasKey('docente', $this->simular([1 => 3], 'cambio')['conflictos']);
    }

    public function test_p06_rechaza_movimientos_invalidos_sin_resultado_parcial(): void
    {
        foreach ([
            [$this->movimiento(1, 3), $this->movimiento(1, 7)], [1 => 3, 2 => 3],
            [1 => 8], [1 => 1], [$this->movimiento(1, 3, 6)], [$this->movimiento(1, 3, 7)],
            [], [1 => 3, 4 => 7], [1 => 2, 2 => 1],
        ] as $caso) {
            $r = $this->simular($caso, 'cambio');
            $this->assertNotEmpty($r['conflictos']);
            $this->assertSame([], $r['celdas']);
        }
        $this->assertNotEmpty($this->simular([1 => 3])['conflictos']);
        $this->assertNotEmpty($this->simular([1 => 3, 4 => 7])['conflictos']);
    }

    public function test_p18_cambio_simple_a_otro_dia(): void
    {
        $r = $this->simular([$this->movimiento(1, 3, 3)], 'cambio');
        $this->assertSame([], $r['conflictos']);
        $this->assertSame([1 => null, 3 => $this->matematica->id], array_column($r['celdas'], 'despues', 'dia_semana'));
    }

    public function test_p22_reserva_origen_y_destino_del_mismo_inicio(): void
    {
        $cambio = CambioHorario::create([
            'docente_id' => $this->matematica->cmDocenteVigente->docente_id, 'curso_id' => $this->curso->id,
            'materia_id' => $this->matematica->materia_id, 'tipo_cambio' => 'cambio',
            'duracion' => 'temporal', 'fecha_desde' => '2026-05-04', 'fecha_hasta' => '2026-05-10', 'estado' => 'borrador',
        ]);
        $cambio->detalles()->create($this->movimiento(1, 3));
        foreach ([[1 => 7], [2 => 3]] as $caso) {
            $this->assertArrayHasKey('reserva', $this->simular($caso, 'cambio')['conflictos']);
        }
        $this->assertSame([], $this->simular([2 => 7], 'cambio')['conflictos']);
        $this->assertSame([], $this->simular([1 => 3], 'cambio', $cambio)['conflictos']);
        $cambio->update(['estado' => 'anulado']);
        $this->assertSame([], $this->simular([1 => 3], 'cambio')['conflictos']);
    }

    public function test_reserva_de_otro_curso_solo_afecta_recursos_en_fechas_coincidentes(): void
    {
        $id = $this->matematica->cmDocenteVigente->docente_id;
        $otra = $this->materia($this->curso('B'), 'Física', 1, $id);
        $this->horas[7] = $this->hora($otra, 7);
        $cambio = CambioHorario::create([
            'docente_id' => $id, 'curso_id' => $otra->curso_id, 'materia_id' => $otra->materia_id,
            'tipo_cambio' => 'cambio', 'duracion' => 'temporal', 'estado' => 'firmado',
            'fecha_desde' => '2026-05-11', 'fecha_hasta' => '2026-05-25',
        ]);
        $cambio->detalles()->create($this->movimiento(7, 3));
        $this->assertArrayHasKey('docente', $this->simular([1 => 3], 'cambio')['conflictos']);
        $cambio->update(['fecha_desde' => '2026-05-18']);
        $this->assertSame([], $this->simular([1 => 3], 'cambio')['conflictos']);
        $permanente = app(SimuladorCambioHorario::class)->simular('cambio', [$this->movimiento(1, 3)], '2026-05-04');
        $this->assertArrayHasKey('docente', $permanente['conflictos']);
    }

    public function test_el_retorno_previsto_de_un_temporal_protege_al_docente(): void
    {
        $id = $this->matematica->cmDocenteVigente->docente_id;
        $otra = $this->materia($this->curso('B'), 'Física', 1, $id);
        $this->horas[3] = $this->hora($otra, 3);
        $this->horas[3]->update(['es_vigente' => false, 'vigente_hasta' => '2026-04-29']);
        $cambio = CambioHorario::create([
            'docente_id' => $id, 'curso_id' => $otra->curso_id, 'materia_id' => $otra->materia_id,
            'tipo_cambio' => 'cambio', 'duracion' => 'temporal', 'estado' => 'activo',
            'fecha_desde' => '2026-04-30', 'fecha_hasta' => '2026-05-10',
        ]);
        $cambio->detalles()->create($this->movimiento(3, 7));
        $this->horas[7] = $this->hora($otra, 7);
        $this->horas[7]->update(['vigente_desde' => '2026-04-30', 'cambio_horario_id' => $cambio->id]);
        $vencido = app(SimuladorCambioHorario::class)->simular('cambio', [$this->movimiento(7, 1)], '2026-05-11');
        $this->assertArrayHasKey('origen', $vencido['conflictos']);
        $this->assertArrayHasKey('docente', $this->simular([1 => 3], 'cambio')['conflictos']);
        $breve = app(SimuladorCambioHorario::class)->simular('cambio', [$this->movimiento(1, 3)], '2026-05-04', '2026-05-09');
        $this->assertSame([], $breve['conflictos']);
    }

    public function test_rechaza_turno_no_habilitado_y_periodos_invalidos(): void
    {
        $this->bloques[3]->update(['turno' => 'tarde']);
        $this->assertArrayHasKey('bloque', $this->simular([1 => 3], 'cambio')['conflictos']);
        $simulador = app(SimuladorCambioHorario::class);
        $this->assertArrayHasKey('hasta', $simulador->simular('cambio', [$this->movimiento(1, 7)], '2026-05-04', '2026-05-03')['conflictos']);
        $this->assertArrayHasKey('origen', $simulador->simular('cambio', [$this->movimiento(1, 7)], '2026-02-01')['conflictos']);
    }

    public function test_rechaza_permuta_entre_dos_materias_del_mismo_docente(): void
    {
        $this->biologia->cmDocenteVigente->update(['docente_id' => $this->matematica->cmDocenteVigente->docente_id]);
        $this->assertArrayHasKey('permuta', $this->simular([1 => 4, 4 => 1])['conflictos']);
    }

    public function test_no_acepta_origenes_de_otra_institucion(): void
    {
        $otra = Institucion::create(['nombre_institucion' => 'Otra', 'slug' => 'otra']);
        $this->withSession(['institucion_id' => $otra->id]);
        $this->assertNotEmpty($this->simular([1 => 3], 'cambio')['conflictos']);
    }

    public function test_un_usuario_con_acceso_pero_sin_permiso_no_simula(): void
    {
        $usuario = User::factory()->create();
        $usuario->instituciones()->attach(session('institucion_id'), ['activo' => true]);
        $this->actingAs($usuario);
        $this->expectException(AuthorizationException::class);
        $this->simular([1 => 3], 'cambio');
    }

    public function test_exige_acceso_a_la_institucion(): void
    {
        $this->actingAs(User::factory()->create());
        $this->expectException(AuthorizationException::class);
        $this->simular([1 => 3], 'cambio');
    }
}
