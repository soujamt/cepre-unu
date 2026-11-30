<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La modalidad de pago que pide un documento (constancia de parentesco o resolución
     * de beca) guarda también el documento escaneado, como sustento del beneficio.
     */
    public function up(): void
    {
        Schema::table('tbl_inscripcion_obligacion_pago', function (Blueprint $table): void {
            $table->string('archivo_documento_beneficio_iop')->nullable()->after('numero_documento_beneficio_iop');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_inscripcion_obligacion_pago', function (Blueprint $table): void {
            $table->dropColumn('archivo_documento_beneficio_iop');
        });
    }
};
