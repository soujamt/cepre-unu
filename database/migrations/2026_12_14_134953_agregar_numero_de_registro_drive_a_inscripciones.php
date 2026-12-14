<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * N° de registro del Drive: el correlativo (1, 2, 3...) de la inscripción en su proceso,
     * que va en la columna NRO_REG de la hoja DATA. Se asigna al registrar la inscripción y no
     * cambia aunque se anulen otras. Las inscripciones que ya existen se numeran por orden de
     * registro; las anuladas y las eliminadas quedan sin número.
     */
    public function up(): void
    {
        Schema::table('tbl_inscripcion', function (Blueprint $table): void {
            $table->unsignedInteger('numero_registro_drive_ins')->nullable()->after('codigo_ins');
        });

        DB::table('tbl_inscripcion')
            ->whereNull('eliminado_en')
            ->where('estado_ins', '!=', 'ANULADO')
            ->whereNotNull('id_proceso')
            ->orderBy('id_proceso')
            ->orderBy('id_ins')
            ->get(['id_ins', 'id_proceso'])
            ->groupBy('id_proceso')
            ->each(fn ($inscripciones) => $inscripciones->values()->each(
                fn (object $inscripcion, int $indice) => DB::table('tbl_inscripcion')
                    ->where('id_ins', $inscripcion->id_ins)
                    ->update(['numero_registro_drive_ins' => $indice + 1]),
            ));

        Schema::table('tbl_inscripcion', function (Blueprint $table): void {
            $table->unique(['id_proceso', 'numero_registro_drive_ins'], 'uk_inscripcion_numero_registro_drive');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_inscripcion', function (Blueprint $table): void {
            $table->dropUnique('uk_inscripcion_numero_registro_drive');
            $table->dropColumn('numero_registro_drive_ins');
        });
    }
};
