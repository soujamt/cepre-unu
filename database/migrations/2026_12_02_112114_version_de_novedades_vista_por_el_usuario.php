<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Última versión de las novedades que vio el usuario: mientras no sea la actual,
     * al entrar al sistema se le muestra el aviso con lo nuevo.
     */
    public function up(): void
    {
        Schema::table('tbl_usuario', function (Blueprint $table): void {
            $table->string('version_novedades_vista_usu', 20)->nullable()->after('estado_usu');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_usuario', function (Blueprint $table): void {
            $table->dropColumn('version_novedades_vista_usu');
        });
    }
};
