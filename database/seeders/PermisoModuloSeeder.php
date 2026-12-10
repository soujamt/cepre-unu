<?php

namespace Database\Seeders;

use App\Support\PermisosDelSistema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermisoModuloSeeder extends Seeder
{
    public function run(): void
    {
        $acciones = DB::table('tbl_accion')
            ->pluck('id_acc', 'clave_accion');

        foreach (self::modulos() as $modulo) {
            DB::table('tbl_permiso')->updateOrInsert(
                ['clave_permiso' => $modulo['clave_permiso']],
                [
                    'nombre_permiso' => $modulo['nombre_permiso'],
                    'clave_permiso' => $modulo['clave_permiso'],
                    'estado_permiso' => 'HABILITADO',
                    'eliminado_en' => null,
                ],
            );
        }

        $permisos = DB::table('tbl_permiso')
            ->pluck('id_permiso', 'clave_permiso');

        foreach (self::modulos() as $modulo) {
            $permisoId = $permisos[$modulo['clave_permiso']] ?? null;

            if (! is_numeric($permisoId)) {
                continue;
            }

            foreach ($modulo['acciones'] as $claveAccion) {
                $accionId = $acciones[$claveAccion] ?? null;

                if (! is_numeric($accionId)) {
                    continue;
                }

                DB::table('tbl_permiso_accion')->updateOrInsert(
                    ['clave_peracc' => "{$modulo['clave_permiso']}_{$claveAccion}"],
                    [
                        'id_permiso' => (int) $permisoId,
                        'id_accion' => (int) $accionId,
                        'clave_peracc' => "{$modulo['clave_permiso']}_{$claveAccion}",
                        'estado_peracc' => 'HABILITADO',
                        'eliminado_en' => null,
                    ],
                );
            }
        }
    }

    /**
     * Permisos del sistema (ver PermisosDelSistema).
     *
     * @return list<array{clave_permiso:string,nombre_permiso:string,acciones:list<string>}>
     */
    public static function modulos(): array
    {
        return PermisosDelSistema::modulos();
    }
}
