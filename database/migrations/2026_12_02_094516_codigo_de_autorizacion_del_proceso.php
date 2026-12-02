<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Código de autorización del proceso, cifrado: con él, el responsable de la matrícula
     * deja continuar una inscripción cuyo documento (resolución o constancia) aún no se
     * emite; queda en revisión hasta validarlo.
     */
    public function up(): void
    {
        Schema::table('tbl_proceso', function (Blueprint $table): void {
            $table->string('codigo_autorizacion_pro')->nullable()->after('anio_egreso_max_ordinario_pro');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_proceso', function (Blueprint $table): void {
            $table->dropColumn('codigo_autorizacion_pro');
        });
    }
};
