<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cambio_horario_detalles', function (Blueprint $table) {
            $table->foreignId('cm_docente_id')->nullable()->constrained('cm_docente')->restrictOnDelete();
        });
        Schema::table('cambios_horario', function (Blueprint $table) {
            $table->timestamp('firmas_verificadas_en')->nullable();
        });
        Schema::table('datos_institucionales', function (Blueprint $table) {
            // Las escuelas anteriores a la carga inicial protegida conservan la grilla cerrada.
            $table->boolean('grilla_frizada')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('datos_institucionales', fn (Blueprint $table) => $table->dropColumn('grilla_frizada'));
        Schema::table('cambios_horario', fn (Blueprint $table) => $table->dropColumn('firmas_verificadas_en'));
        Schema::table('cambio_horario_detalles', fn (Blueprint $table) => $table->dropConstrainedForeignId('cm_docente_id'));
    }
};
