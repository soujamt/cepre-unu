<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada sede lleva su número (dos dígitos del número de registro de sus inscripciones)
     * y su tipo: sede, filial o convenio con una municipalidad. Las sedes existentes se
     * numeran por orden de registro; las que se llaman FILIAL… quedan como filial.
     */
    public function up(): void
    {
        Schema::table('tbl_sede', function (Blueprint $table): void {
            $table->unsignedTinyInteger('numero_sed')->nullable()->after('codigo_sed');
            $table->string('tipo_sed', 20)->default('SEDE')->after('nombre_sed');
        });

        $numero = 0;

        foreach (DB::table('tbl_sede')->orderBy('id_sed')->pluck('id_sed') as $idSede) {
            DB::table('tbl_sede')->where('id_sed', $idSede)->update(['numero_sed' => ++$numero]);
        }

        DB::table('tbl_sede')->where('nombre_sed', 'like', 'FILIAL%')->update(['tipo_sed' => 'FILIAL']);

        Schema::table('tbl_sede', function (Blueprint $table): void {
            $table->unsignedTinyInteger('numero_sed')->nullable(false)->change();
            $table->unique('numero_sed', 'uk_numero_sed');
            $table->index('tipo_sed', 'idx_sede_tipo');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_sede', function (Blueprint $table): void {
            $table->dropUnique('uk_numero_sed');
            $table->dropIndex('idx_sede_tipo');
        });

        Schema::table('tbl_sede', function (Blueprint $table): void {
            $table->dropColumn(['numero_sed', 'tipo_sed']);
        });
    }
};
