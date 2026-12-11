<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Desde la 1.8.2 la inscripción es APTO solo con el pago completo. Las que quedaron APTO
     * con la primera cuota pasan a NO APTO; al registrar el pago que completa el total vuelven
     * solas a APTO. Solo cuenta el pago de la inscripción: el saldo de un cambio de carrera o
     * de turno no la cambia, y las de convenio no tienen pago, así que siguen como están.
     */
    public function up(): void
    {
        DB::table('tbl_inscripcion')
            ->where('estado_ins', 'ACTIVO')
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')
                ->from('tbl_inscripcion_obligacion_pago as obligacion')
                ->leftJoin('tbl_regla_pago as regla', 'regla.id_rpa', '=', 'obligacion.id_regla_pago')
                ->leftJoin('tbl_concepto_pago as concepto', 'concepto.id_cpg', '=', 'regla.id_concepto_pago')
                ->whereColumn('obligacion.id_inscripcion', 'tbl_inscripcion.id_ins')
                ->where(fn (Builder $uso) => $uso->whereNull('concepto.uso_cpg')->orWhere('concepto.uso_cpg', 'INSCRIPCION'))
                ->where('obligacion.saldo_iop', '>', 0))
            ->update(['estado_ins' => 'PENDIENTE']);
    }

    /**
     * No se deshace: con la regla nueva, quien debe parte del pago es NO APTO.
     */
    public function down(): void {}
};
