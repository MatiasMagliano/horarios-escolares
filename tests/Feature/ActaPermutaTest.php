<?php

namespace Tests\Feature;
use App\Models\User;

use App\Livewire\CambioHorario;
use App\Livewire\HorarioCurso;
use App\Models\CambioHorario as Tramite;
use App\Models\HorarioBase;
use App\Models\Institucion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $user = User::factory()->create(['institucion_activa_id' => $id]);
        $user->instituciones()->attach($id, ['activo' => true]);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($id);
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
