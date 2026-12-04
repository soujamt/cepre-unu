<?php

namespace Database\Seeders;

use App\Enums\LugarAula;
use App\Enums\PisoAula;
use App\Models\Aula;
use App\Models\Sede;
use Illuminate\Database\Seeder;

class AulaSeeder extends Seeder
{
    /**
     * Veinte aulas de la sede principal (número 1), en los locales UNU y UAP de Pucallpa.
     */
    public function run(): void
    {
        $idSede = Sede::query()->orderBy('numero_sed')->value('id_sed');

        $pisos = [
            PisoAula::Piso1,
            PisoAula::Piso2,
            PisoAula::Piso3,
            PisoAula::Piso4,
            PisoAula::Piso5,
        ];

        $lugares = [
            LugarAula::Unu,
            LugarAula::Uap,
        ];

        for ($i = 1; $i <= 20; $i++) {
            $numero = str_pad($i, 3, '0', STR_PAD_LEFT);
            $piso = $pisos[($i - 1) % count($pisos)];
            $lugar = $lugares[($i - 1) % count($lugares)];

            Aula::query()->updateOrCreate([
                'nombre_aul' => "Aula {$numero}",
            ], [
                'id_sede' => $idSede,
                'piso_aul' => $piso->value,
                'lugar_aul' => $lugar->value,
                'orden_aul' => $i,
                'estado_aul' => 'HABILITADO',
            ]);
        }
    }
}
