<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Al corregir el DNI de un pago del TXT (el alumno se equivocó o pagó con el DNI de un
     * familiar), el DNI con que llegó del banco se guarda aparte. Así se sigue mostrando y
     * el pago no se vuelve a importar como nuevo si llega otra vez en un TXT.
     */
    public function up(): void
    {
        Schema::table('tbl_importacion_banco_detalle', function (Blueprint $table): void {
            $table->string('numero_documento_banco_ibd')->nullable()->after('numero_documento_ibd');
            $table->index('numero_documento_banco_ibd', 'idx_ibd_numero_documento_banco');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_importacion_banco_detalle', function (Blueprint $table): void {
            $table->dropIndex('idx_ibd_numero_documento_banco');
            $table->dropColumn('numero_documento_banco_ibd');
        });
    }
};
