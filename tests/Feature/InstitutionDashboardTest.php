<?php

namespace Tests\Feature;

use App\Livewire\DashboardCursosAsignacion;
use App\Livewire\DashboardSuperposicionesDocentes;
use App\Models\BloqueHorario;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Institucion;
use App\Models\Materia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstitutionDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        request()->setUserResolver(fn () => auth()->user());
        request()->setLaravelSession(app('session.store'));
    }

    public function test_cards_are_isolated_and_refresh_after_a_course_edit(): void
    {
        $schools = [];
        foreach (['A', 'B'] as $division) {
            $school = Institucion::create(['nombre_institucion' => $division, 'slug' => $division]);
            $schools[$division] = $school->id;
            Curso::create([
                'institucion_id' => $school->id, 'anio' => 1, 'division' => $division,
                'ciclo' => 'CB', 'turno' => 'maniana',
            ]);
        }

        foreach (['A', 'B', 'A'] as $division) {
            $this->withSession(['institucion_id' => $schools[$division]]);
            $card = new DashboardCursosAsignacion;
            $card->mount();
            $this->assertSame([$division], array_column($card->cursosPendientes, 'division'));
        }

        Curso::firstOrFail()->update(['division' => 'C']);
        $card->cargarEstadisticas();
        $this->assertSame(['C'], array_column($card->cursosPendientes, 'division'));
    }

    public function test_conflicts_are_isolated_and_refresh_when_a_lesson_moves(): void
    {
        $a = Institucion::create(['nombre_institucion' => 'A', 'slug' => 'a']);
        $b = Institucion::create(['nombre_institucion' => 'B', 'slug' => 'b']);
        $this->withSession(['institucion_id' => $a->id]);

        $teacher = Docente::create([
            'nombre' => 'Prueba', 'nombre_completo' => 'Docente de prueba',
            'dni' => '00000000', 'nacimiento' => '1990-01-01',
        ]);
        $block = BloqueHorario::create([
            'nombre' => 'Primero', 'turno' => 'maniana', 'orden' => 1,
            'hora_inicio' => '08:00', 'hora_fin' => '08:40', 'duracion_minutos' => 40,
        ]);
        $subject = Materia::create(['nombre' => 'Prueba']);
        foreach (['A', 'B'] as $division) {
            $course = Curso::create(['anio' => 1, 'division' => $division, 'ciclo' => 'CB', 'turno' => 'maniana']);
            $assignment = $course->cursoMaterias()->create(['materia_id' => $subject->id, 'horas_totales' => 1]);
            $assignment->cmDocentes()->create(['docente_id' => $teacher->id, 'vigente_desde' => today()]);
            $lesson = $course->horariosBase()->create([
                'curso_materia_id' => $assignment->id, 'bloque_id' => $block->id,
                'dia_semana' => 1, 'vigente_desde' => today(), 'es_vigente' => true,
            ]);
        }

        $alerts = fn () => (new DashboardSuperposicionesDocentes)->render()->getData()['conflictos'];
        $this->assertCount(1, $alerts());
        $this->withSession(['institucion_id' => $b->id]);
        $this->assertCount(0, $alerts());
        $this->withSession(['institucion_id' => $a->id]);
        $this->assertCount(1, $alerts());
        $lesson->update(['dia_semana' => 2]);
        $this->assertCount(0, $alerts());
    }
}
