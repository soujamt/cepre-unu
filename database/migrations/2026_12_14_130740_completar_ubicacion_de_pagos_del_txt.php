<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Los pagos del TXT importados después de que se agregó la ubicación quedaron sin
     * ella y la ficha mostraba "-". Se completan con la cuenta recaudadora del CEPRE.
     */
    public function up(): void
    {
        DB::table('tbl_importacion_banco_detalle')
            ->where('origen_ibd', 'TXT')
            ->where(fn ($query) => $query->whereNull('ubicacion_ibd')->orWhere('ubicacion_ibd', ''))
            ->update(['ubicacion_ibd' => 'RECAUDACIÓN BBVA N° 13248']);
    }

    public function down(): void
    {
        // Los datos completados no se revierten.
    }
};
