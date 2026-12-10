<?php

use App\Http\Requests\Seguridad\PermisoRequest;
use Database\Seeders\PermisoModuloSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Devuelve su clave a los permisos del sistema que cambiaron de clave al editarlos en
     * Seguridad › Permisos. Por ejemplo, PAGOS pasó de "pago" a "pagos" y ningún rol, salvo
     * ADMINISTRADOR, volvió a ver Pagos. Se corrigen las mismas filas, así que los roles
     * conservan las acciones que ya tenían marcadas.
     */
    public function up(): void
    {
        $modulos = PermisoModuloSeeder::modulos();
        $clavesDelSistema = array_column($modulos, 'clave_permiso');
        $acciones = DB::table('tbl_accion')->pluck('clave_accion', 'id_acc');

        foreach ($modulos as $modulo) {
            $clave = $modulo['clave_permiso'];

            if (DB::table('tbl_permiso')->where('clave_permiso', $clave)->exists()) {
                continue;
            }

            $idPermiso = DB::table('tbl_permiso')
                ->whereNotIn('clave_permiso', $clavesDelSistema)
                ->where(fn ($query) => $query
                    ->where('nombre_permiso', $modulo['nombre_permiso'])
                    ->orWhere('clave_permiso', PermisoRequest::claveDesdeNombre($modulo['nombre_permiso'])))
                ->orderBy('id_permiso')
                ->value('id_permiso');

            if ($idPermiso === null) {
                continue;
            }

            DB::table('tbl_permiso')->where('id_permiso', $idPermiso)->update(['clave_permiso' => $clave]);

            DB::table('tbl_permiso_accion')
                ->where('id_permiso', $idPermiso)
                ->get(['id_peracc', 'id_accion'])
                ->filter(fn (object $permisoAccion): bool => isset($acciones[$permisoAccion->id_accion]))
                ->each(fn (object $permisoAccion): int => DB::table('tbl_permiso_accion')
                    ->where('id_peracc', $permisoAccion->id_peracc)
                    ->update(['clave_peracc' => "{$clave}_{$acciones[$permisoAccion->id_accion]}"]));
        }
    }

    /**
     * No se deshace: la clave anterior dejaba a los roles sin acceso.
     */
    public function down(): void {}
};
