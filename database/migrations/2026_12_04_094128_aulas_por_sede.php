<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada aula pertenece a una sede: los alumnos solo se asignan a aulas de su sede y
     * cada sede ofrece los turnos donde tiene aulas. Las aulas existentes pasan a la
     * sede número 1 (Callería). El local (UNU o UAP) deja de ser obligatorio, porque
     * solo aplica a las aulas de Pucallpa.
     */
    public function up(): void
    {
        Schema::table('tbl_aula', function (Blueprint $table): void {
            $table->unsignedInteger('id_sede')->nullable()->after('id_aul');
        });

        $idSedePrincipal = DB::table('tbl_sede')->orderBy('numero_sed')->value('id_sed');

        if ($idSedePrincipal !== null) {
            DB::table('tbl_aula')->whereNull('id_sede')->update(['id_sede' => $idSedePrincipal]);
        }

        Schema::table('tbl_aula', function (Blueprint $table): void {
            $table->foreign('id_sede', 'fk_aula_sede')->references('id_sed')->on('tbl_sede')->restrictOnDelete();
            $table->index(['id_sede', 'estado_aul'], 'idx_aula_sede_estado');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_aula', function (Blueprint $table): void {
            $table->dropForeign('fk_aula_sede');
            $table->dropIndex('idx_aula_sede_estado');
        });

        Schema::table('tbl_aula', function (Blueprint $table): void {
            $table->dropColumn('id_sede');
        });
    }
};
