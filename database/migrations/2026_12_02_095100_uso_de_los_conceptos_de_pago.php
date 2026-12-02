<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada concepto indica para qué se cobra: inscripción, cambio de carrera, cambio de
     * turno u otro. El cambio de carrera y el de turno van por separado, cada uno con su
     * regla de pago (monto y fechas).
     */
    public function up(): void
    {
        Schema::table('tbl_concepto_pago', function (Blueprint $table): void {
            $table->string('uso_cpg', 20)->default('INSCRIPCION')->after('descripcion_cpg');
        });

        DB::table('tbl_concepto_pago')->whereIn('codigo_cpg', ['DUP_CAR', 'GUIA'])->update(['uso_cpg' => 'OTRO']);
        DB::table('tbl_concepto_pago')
            ->where('codigo_cpg', 'DUP_CAR')
            ->where('nombre_cpg', 'DUPLICADO CARNET / CAMBIO CARRERA')
            ->update(['nombre_cpg' => 'DUPLICADO DE CARNET', 'descripcion_cpg' => 'DUPLICADO DE CARNET']);

        // En una base nueva la tabla está vacía y el seeder crea estos conceptos con sus ids.
        if (! DB::table('tbl_concepto_pago')->exists()) {
            return;
        }

        foreach ([
            ['CAMBIO_CAR', 'CAMBIO DE CARRERA', 'CAMBIO DE CARRERA DENTRO DEL PROCESO', 'CAMBIO_CARRERA'],
            ['CAMBIO_TUR', 'CAMBIO DE TURNO', 'CAMBIO DE TURNO DENTRO DEL PROCESO', 'CAMBIO_TURNO'],
        ] as [$codigo, $nombre, $descripcion, $uso]) {
            if (DB::table('tbl_concepto_pago')->where('codigo_cpg', $codigo)->exists()) {
                DB::table('tbl_concepto_pago')->where('codigo_cpg', $codigo)->update(['uso_cpg' => $uso]);

                continue;
            }

            DB::table('tbl_concepto_pago')->insert([
                'codigo_cpg' => $codigo,
                'nombre_cpg' => $nombre,
                'descripcion_cpg' => $descripcion,
                'uso_cpg' => $uso,
                'permite_cuotas_cpg' => false,
                'estado_cpg' => 'HABILITADO',
                'creado_en' => now(),
                'actualizado_en' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $nuevos = DB::table('tbl_concepto_pago')->whereIn('codigo_cpg', ['CAMBIO_CAR', 'CAMBIO_TUR'])->pluck('id_cpg');

        if (! DB::table('tbl_regla_pago')->whereIn('id_concepto_pago', $nuevos)->exists()) {
            DB::table('tbl_concepto_pago')->whereIn('id_cpg', $nuevos)->delete();
        }

        DB::table('tbl_concepto_pago')
            ->where('codigo_cpg', 'DUP_CAR')
            ->where('nombre_cpg', 'DUPLICADO DE CARNET')
            ->update(['nombre_cpg' => 'DUPLICADO CARNET / CAMBIO CARRERA', 'descripcion_cpg' => 'DUPLICADO DE CARNET O CAMBIO DE CARRERA']);

        Schema::table('tbl_concepto_pago', function (Blueprint $table): void {
            $table->dropColumn('uso_cpg');
        });
    }
};
