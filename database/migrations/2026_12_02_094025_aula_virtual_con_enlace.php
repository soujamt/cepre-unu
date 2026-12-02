<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Las aulas virtuales (clases en línea) no tienen piso ni local: llevan el enlace de
     * la clase.
     */
    public function up(): void
    {
        Schema::table('tbl_aula', function (Blueprint $table): void {
            $table->boolean('virtual_aul')->default(false)->after('lugar_aul');
            $table->string('enlace_aul', 500)->nullable()->after('virtual_aul');
            $table->string('piso_aul')->nullable()->change();
            $table->string('lugar_aul')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('tbl_aula')->whereNull('piso_aul')->update(['piso_aul' => 'PISO 1']);
        DB::table('tbl_aula')->whereNull('lugar_aul')->update(['lugar_aul' => 'UNU']);

        Schema::table('tbl_aula', function (Blueprint $table): void {
            $table->string('piso_aul')->nullable(false)->change();
            $table->string('lugar_aul')->nullable(false)->change();
            $table->dropColumn(['virtual_aul', 'enlace_aul']);
        });
    }
};
