<?php

namespace Tests\Feature;

use App\Livewire\CambioHorario;
use App\Livewire\HorarioCurso;
use App\Livewire\HorarioDocente;
use App\Models\CambioHorario as Tramite;
use App\Models\HorarioBase;
use App\Models\Institucion;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\GrillaSintetica;
use Tests\TestCase;

class ActaPermutaTest extends TestCase
{
    use GrillaSintetica, RefreshDatabase;

    private function formulario(bool $permuta = true)
    {
        $form = Livewire::test(CambioHorario::class)->call('nuevo')
            ->set('tipo_cambio', $permuta ? 'permuta' : 'cambio')
            ->set('docente_id', $this->matematica->cmDocenteVigente->docente_id)
            ->set('curso_id', $this->curso->id)
            ->set('materia_id', $this->matematica->materia_id)
            ->set('fecha_desde', '2026-05-04')->set('fecha_hasta', '2026-05-17');

        if ($permuta) {
            $form->set('segundoDocenteId', $this->biologia->cmDocenteVigente->docente_id)
                ->set('segundaAsignacionId', $this->biologia->id);
        }

        return $form;
    }

    public function test_intercambio_en_pares_y_modulo_adicional(): void
    {
        $form = $this->formulario();
        $form->set('moduloA', $this->horas[1]->id)->set('moduloB', $this->horas[2]->id)
            ->call('intercambiarModulos')->assertHasErrors('detalle')->assertSet('detallesCambio', []);

        foreach ([1 => 4, 2 => 5] as $a => $b) {
            $form->set('moduloA', $this->horas[$a]->id)->set('moduloB', $this->horas[$b]->id)
                ->call('intercambiarModulos')->assertHasNoErrors()->assertSet('moduloA', null)->assertSet('moduloB', null);
        }
        $this->agregar($form, [6 => 3]);
        $form->call('previsualizar')->assertHasNoErrors()->assertSee('6 celdas afectadas')
            ->call('eliminarDetalleCambio', 0)->assertSet('vistaPrevia', []);
        $this->assertCount(4, $form->get('detallesCambio'));
    }

    public function test_p02a_p02c_hueco_antes_o_despues_de_los_pares(): void
    {
        $vistas = [];
        $libre = 'libre:1:'.$this->bloques[3]->id;
        foreach ([[[0, 6], [1, 4], [2, 5]], [[1, 4], [2, 5], [0, 6]]] as $orden) {
            $form = $this->formulario()->assertSee('Libre en el curso');
            foreach ($orden as [$a,$b]) {
                $form->set('moduloA', $a ? $this->horas[$a]->id : $libre)->set('moduloB', $this->horas[$b]->id)
                    ->call('intercambiarModulos')->assertHasNoErrors();
            }
            $form->call('previsualizar')->assertSee('6 celdas afectadas');
            $vistas[] = $form->get('vistaPrevia');
            $form->set('moduloA', $libre)->set('moduloB', $this->horas[6]->id)
                ->call('intercambiarModulos')->assertHasErrors('detalle');
            $form->call('eliminarDetalleCambio', array_search($this->horas[6]->id, array_column($form->get('detallesCambio'), 'horario_base_id')))
                ->assertSet('vistaPrevia', [])->assertSee('Libre en el curso');
        }
        $this->assertSame(...$vistas);
    }

    public function test_p02b_hueco_inicial_con_participantes_invertidos_y_recreo(): void
    {
        [$this->matematica, $this->biologia] = [$this->biologia, $this->matematica];
        $form = $this->formulario();
        $libre = 'libre:1:'.$this->bloques[3]->id;
        $form->set('moduloA', $libre)->set('moduloB', $libre)->call('intercambiarModulos')->assertHasErrors('detalle');
        $form->set('moduloA', $this->horas[6]->id)->set('moduloB', 'libre:1:'.$this->bloques[8]->id)
            ->call('intercambiarModulos')->assertHasErrors('detalle');
        $form->set('moduloB', $libre)->call('intercambiarModulos')->assertHasNoErrors()
            ->assertSet('detallesCambio.0.bloque_nuevo_id', $this->bloques[3]->id)
            ->call('eliminarDetalleCambio', 0);
        $this->hora($this->materia($this->curso, 'Arte', 1), 3);
        $form->set('moduloA', $this->horas[6]->id)->set('moduloB', $libre)->call('intercambiarModulos')->assertHasErrors('detalle')->assertSet('detallesCambio', []);
    }

    public function test_p04a_el_hueco_corresponde_al_curso_que_recibe_la_clase(): void
    {
        $otro = $this->curso('B');
        $this->biologia = $this->materia($otro, 'Teatro', 1);
        $h = $this->hora($this->biologia, 5);
        $form = $this->formulario();
        $libre = 'libre:1:'.$this->bloques[3]->id;
        $this->hora($this->materia($this->curso, 'Arte', 1), 3);
        $form->set('moduloA', $libre)->set('moduloB', $h->id)->call('intercambiarModulos')->assertHasNoErrors()
            ->assertSet('detallesCambio.0.curso_id', $otro->id);
        $form->call('eliminarDetalleCambio', 0);
        $this->hora($this->materia($otro, 'Canto', 1), 3);
        $form->set('moduloA', $libre)->set('moduloB', $h->id)->call('intercambiarModulos')->assertHasErrors('detalle');
    }

    public function test_p05a_p05b_aviso_agrupado_por_clase_y_vigencia(): void
    {
        $id = $this->biologia->cmDocenteVigente->docente_id;
        $cm = $this->materia($this->curso('B'), 'Química', 3, $id);
        foreach ([1, 2, 3] as $i) {
            $ultima = $this->hora($cm, $i);
        }
        $form = $this->formulario();
        $this->agregar($form, [1 => 4, 2 => 5, 4 => 1, 5 => 2, 6 => 3]);
        $form->call('previsualizar')->assertHasErrors('simulacion')->assertSee('08:00–10:00')
            ->assertSee('Química en 1° B')->assertSee('Ver horario del docente');
        $this->assertCount(1, $form->get('avisosDocentes'));
        $ultima->update(['vigente_hasta' => '2026-05-10']);
        $form->call('previsualizar')->assertSee('08:00–09:20')->assertSee('09:20–10:00');
        $this->assertCount(2, $form->get('avisosDocentes'));
        $form->set('fecha_hasta', '2026-05-09')->assertSet('avisosDocentes', [])->assertDontSee('Ver horario del docente');
    }

    public function test_p05c_grilla_segun_fecha_de_suplencia(): void
    {
        $cm = $this->matematica;
        $id = $cm->cmDocenteVigente->docente_id;
        $cm->cmDocenteVigente->update(['es_vigente' => false, 'vigente_hasta' => '2026-05-10']);
        $cm->cmDocentes()->create(['docente_id' => $this->biologia->cmDocenteVigente->docente_id, 'vigente_desde' => '2026-05-11']);
        Livewire::test(HorarioDocente::class)->call('abrir', $id, '2026-05-10')->assertSee('1° A')
            ->set('fecha', '2026-05-11')->assertDontSee('1° A')->assertSee('Libre');
    }

    public function test_p05d_acceso_limitado_por_escuela_y_teachers_view(): void
    {
        $id = $this->matematica->cmDocenteVigente->docente_id;
        $otra = Institucion::create(['slug' => 'otra', 'nombre_institucion' => 'Otra']);
        auth()->user()->activarInstitucion($otra);
        $this->withSession(['institucion_id' => $otra->id]);
        Livewire::test(HorarioDocente::class)->call('abrir', $id)->assertNotFound();
        $this->withSession(['institucion_id' => $this->curso->institucion_id]);
        $user = User::factory()->create(['institucion_activa_id' => $this->curso->institucion_id]);
        $user->instituciones()->attach($this->curso->institucion_id, ['activo' => true]);
        $this->actingAs($user);
        Livewire::test(HorarioDocente::class)->call('abrir', $id)->assertForbidden();
    }

    public function test_el_aviso_sin_teachers_view_bloquea_sin_revelar_la_clase(): void
    {
        $id = $this->biologia->cmDocenteVigente->docente_id;
        $this->hora($this->materia($this->curso('B'), 'Química', 1, $id), 1);
        $this->usuarioConRol('administrador');
        auth()->user()->roles->first()->revokePermissionTo('teachers.view');
        auth()->user()->unsetRelation('roles');
        $form = $this->formulario();
        $this->agregar($form, [1 => 4, 4 => 1]);
        $form->call('previsualizar')->assertHasErrors('simulacion')->assertSee('Hay una superposición docente')
            ->assertSet('avisosDocentes', [])->assertDontSee('Ver horario del docente')->assertDontSee('Química en');
    }

    public function test_p05e_reserva_sobrevenida_antes_de_guardar(): void
    {
        $form = $this->formulario();
        $this->agregar($form, [1 => 4, 2 => 5, 4 => 1, 5 => 2, 6 => 3]);
        $form->call('previsualizar')->assertHasNoErrors();
        $reserva = Tramite::create([
            'docente_id' => $this->matematica->cmDocenteVigente->docente_id, 'curso_id' => $this->curso->id,
            'materia_id' => $this->matematica->materia_id, 'tipo_cambio' => 'cambio',
            'duracion' => 'temporal', 'fecha_desde' => '2026-05-11', 'fecha_hasta' => '2026-05-17', 'estado' => 'firmado',
        ]);
        $reserva->detalles()->create(['horario_base_id' => $this->horas[1]->id, 'dia_nuevo' => 1, 'bloque_nuevo_id' => $this->bloques[3]->id]);
        $form->call('guardar')->assertHasErrors('simulacion')->assertSee('11/05/2026');
        $this->assertCount(5, $form->get('detallesCambio'));
        $form->set('fecha_hasta', '2026-05-10')->call('previsualizar')->assertHasNoErrors();
    }

    public function test_cambio_simple_en_dos_columnas_controla_la_ocupacion_del_curso(): void
    {
        $form = $this->formulario(false)->assertSee('Horario actual')->assertSee('Nuevo horario')
            ->set('horario_base_id', $this->horas[1]->id)->set('dia_nuevo', 1)
            ->assertSee('Ocupado')->assertSee('Libre')
            ->set('nuevo_bloque_id', $this->bloques[4]->id)->call('agregarDetalleCambio')
            ->assertHasErrors('nuevo_bloque_id')->assertSet('detallesCambio', [])
            ->set('nuevo_bloque_id', $this->bloques[3]->id)->set('observaciones_detalle', 'Reubicación')
            ->call('agregarDetalleCambio')->assertHasNoErrors()->assertSee('Reubicación')
            ->assertSet('dia_nuevo', 1)->assertSee('Seleccionado');
        $form->set('horario_base_id', $this->horas[2]->id)
            ->set('nuevo_bloque_id', $this->bloques[3]->id)->call('agregarDetalleCambio')
            ->assertHasErrors('nuevo_bloque_id')->call('eliminarDetalleCambio', 0)
            ->assertDontSee('Seleccionado')->assertSet('detallesCambio', []);
        $form->set('dia_nuevo', 3)->set('nuevo_bloque_id', $this->bloques[1]->id)
            ->call('agregarDetalleCambio')->call('previsualizar')->assertSee('2 celdas afectadas')
            ->call('guardar')->assertHasNoErrors();
        $form->call('editar', Tramite::sole()->id)->assertSee('Miércoles')->assertSee('Quitar');
    }

    private function agregar($form, array $movimientos): void
    {
        foreach ($movimientos as $de => $a) {
            $form->set('horario_base_id', $this->horas[$de]->id)
                ->set('dia_nuevo', 1)->set('nuevo_bloque_id', $this->bloques[$a]->id)
                ->call('agregarDetalleCambio')->assertHasNoErrors();
        }
    }

    private function guardar()
    {
        $form = $this->formulario();
        $this->agregar($form, [1 => 4, 2 => 5, 4 => 1, 5 => 2, 6 => 3]);

        return $form->call('previsualizar')->assertHasNoErrors()->assertSee('6 celdas afectadas')
            ->call('generarActa')->assertSee('Firma segundo docente')
            ->call('finalizarActa')->call('guardar')->assertHasNoErrors();
    }

    public function test_p07_p08_p21_permuta_hasta_firma_sin_escribir_horarios(): void
    {
        Storage::fake('local');
        $antes = HorarioBase::all()->toArray();
        $form = $this->guardar();
        $c = Tramite::sole();
        $this->assertCount(5, $c->detalles);
        $this->assertCount(2, $c->detalles->pluck('cm_docente_id')->unique());
        $this->assertStringContainsString('Matemática', $c->acta);
        $this->assertStringContainsString('Biología', $c->acta);
        $form->call('autorizar', $c->id)->assertSee('PDF acta');
        $this->get(route('pdf.cambio-horario-acta', $c))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $form->call('firmar', $c->id)->assertHasErrors(["actasFirmadas.$c->id", "firmasVerificadas.$c->id"])
            ->set("actasFirmadas.$c->id", UploadedFile::fake()->create('acta.pdf', 5, 'application/pdf'))
            ->call('firmar', $c->id)->assertHasErrors(["firmasVerificadas.$c->id"]);
        $this->assertSame('autorizado', $c->refresh()->estado);
        $form->set("firmasVerificadas.$c->id", true)->call('firmar', $c->id)->assertHasNoErrors();
        $this->assertSame('firmado', $c->refresh()->estado);
        $this->assertNotNull($c->firmas_verificadas_en);
        Storage::disk('local')->assertExists($c->path_acta);
        $this->get(route('pdf.cambio-horario-acta-firmada', $c))->assertOk();
        $form->call('activar', $c->id)->call('anular', $c->id);
        $this->assertSame('firmado', $c->refresh()->estado);
        $this->assertSame($antes, HorarioBase::all()->toArray());
    }

    public function test_edicion_invalida_acta_y_cancelar_conserva_borrador(): void
    {
        $form = $this->guardar();
        $c = Tramite::sole();
        $form->call('editar', $c->id)->assertSet('segundaAsignacionId', $this->biologia->id)
            ->call('eliminarDetalleCambio', 0)->assertSet('acta', '')->assertSet('vistaPrevia', [])
            ->call('guardar')->assertHasErrors(['simulacion']);
        $this->assertCount(5, $c->refresh()->detalles);
        $this->assertNotEmpty($c->acta);
        $form->call('editar', $c->id)->set('fecha_hasta', '2026-05-18')->call('guardar')->assertHasNoErrors();
        $this->assertNull($c->refresh()->acta);
    }

    public function test_p03_conflicto_impide_guardar_y_generar_acta(): void
    {
        $form = $this->formulario();
        $this->agregar($form, [1 => 4, 2 => 5, 4 => 1, 5 => 2, 6 => 3]);
        $form->call('previsualizar')->assertHasNoErrors();
        $this->hora($this->materia($this->curso, 'Historia', 1), 3);
        $form->call('generarActa')->assertHasErrors(['simulacion'])->assertSet('vistaPrevia', [])
            ->call('guardar')->assertHasErrors(['simulacion']);
        $this->assertDatabaseCount('cambios_horario', 0);
    }

    public function test_p09_p18_cambio_simple_y_anulacion(): void
    {
        $form = $this->formulario(false);
        $this->agregar($form, [1 => 3]);
        $form->call('generarActa')->assertDontSee('Firma segundo docente')
            ->call('finalizarActa')->call('guardar')->assertHasNoErrors();
        $c = Tramite::sole();
        $form->call('anular', $c->id);
        $this->assertSame('anulado', $c->refresh()->estado);
    }

    public function test_p31_frizado_institucional_y_sin_excepcion_para_super_admin(): void
    {
        $b = Institucion::create(['slug' => 'b', 'nombre_institucion' => 'B']);
        $id = session('institucion_id');
        Livewire::test(HorarioCurso::class)->call('frizar')->assertSee('Grilla frizada')
            ->call('editarCelda', $this->bloques[1]->id, 1)->assertForbidden();
        $this->assertTrue(Institucion::findOrFail($id)->grilla_frizada);
        $this->assertFalse($b->refresh()->grilla_frizada);
    }

    private function usuarioConRol(string $nombre): void
    {
        $id = $this->curso->institucion_id;
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->create(['institucion_activa_id' => $id]);
        $user->instituciones()->attach($id, ['activo' => true]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($id);
        $user->assignRole($nombre);
        $this->actingAs($user);
    }

    public function test_p24_revalida_frizado_al_guardar_una_celda_abierta(): void
    {
        $this->usuarioConRol('administrador');
        $ui = Livewire::test(HorarioCurso::class, ['cursoId' => $this->curso->id])
            ->call('editarCelda', $this->bloques[1]->id, 1)
            ->set('cursoMateriaSeleccionada', null);
        Institucion::whereKey($this->curso->institucion_id)->update(['grilla_frizada' => true]);
        $ui->call('guardarCelda')->assertForbidden();
        $this->assertSame($this->matematica->id, $this->horas[1]->refresh()->curso_materia_id);
    }

    public function test_p25_protege_origen_y_destino_libre_en_preparacion(): void
    {
        $this->guardar();
        $this->usuarioConRol('administrador');
        foreach ([1, 3] as $orden) {
            Livewire::test(HorarioCurso::class, ['cursoId' => $this->curso->id])
                ->call('editarCelda', $this->bloques[$orden]->id, 1)
                ->call('guardarCelda')->assertHasErrors('celda');
        }
    }

    public function test_un_preceptor_no_puede_cargar_ni_frizar(): void
    {
        $this->usuarioConRol('preceptor');
        Livewire::test(CambioHorario::class)->assertDontSee('Nuevo cambio')->call('nuevo')->assertForbidden();
        Livewire::test(HorarioCurso::class)->call('frizar')->assertForbidden();
    }

    public function test_p04_permuta_de_dos_cursos_y_revalidacion_al_autorizar(): void
    {
        $this->biologia = $this->materia($this->curso('B'), 'Laboratorio', 1);
        $this->horas[3] = $this->hora($this->biologia, 3);
        $form = $this->formulario();
        $this->agregar($form, [1 => 3, 3 => 1]);
        $form->call('generarActa')->assertSee('4 celdas afectadas')
            ->call('finalizarActa')->call('guardar')->assertHasNoErrors();
        $tramite = Tramite::sole();
        $this->hora($this->materia($this->curso, 'Historia', 1), 3);
        $form->call('autorizar', $tramite->id)->assertSee('ocupado');
        $this->assertSame('borrador', $tramite->refresh()->estado);
    }

    public function test_p32_cambiar_de_docente_no_reescribe_la_grilla_ni_el_acta(): void
    {
        $form = $this->guardar();
        $c = Tramite::sole();
        $antes = HorarioBase::all()->toArray();
        $this->matematica->cmDocenteVigente->update(['es_vigente' => false, 'vigente_hasta' => '2026-05-01']);
        $this->matematica->cmDocentes()->create([
            'docente_id' => $this->biologia->cmDocenteVigente->docente_id,
            'vigente_desde' => '2026-05-02',
        ]);
        $form->call('autorizar', $c->id)->assertSee('Cambió la asignación docente');
        $this->assertSame($c->acta, $c->fresh()->acta);
        $this->assertSame($antes, HorarioBase::all()->toArray());
    }
}
