<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, array{nombre: string, acciones: list<string>}>
     */
    private array $permisos = [
        'convenio' => ['nombre' => 'CONVENIOS', 'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar']],
    ];

    /**
     * Convenios con municipalidades en cada proceso. La municipalidad es una sede de tipo
     * CONVENIO (con sus aulas, turnos y carreras); aquí van el número del convenio firmado,
     * el cupo de alumnos (se amplía con una adenda) y las fechas, si son distintas de las
     * del proceso. Los alumnos del convenio no pagan: paga la municipalidad.
     */
    public function up(): void
    {
        Schema::create('tbl_proceso_convenio', function (Blueprint $table): void {
            $table->increments('id_pcv');
            $table->unsignedInteger('id_proceso');
            $table->unsignedInteger('id_sede');
            $table->string('numero_convenio_pcv', 100);
            $table->unsignedSmallInteger('cupo_maximo_pcv')->default(100);
            $table->date('fecha_inicio_pcv')->nullable();
            $table->date('fecha_fin_pcv')->nullable();
            $table->string('estado_pcv', 20)->default('HABILITADO');
            $table->timestamp('creado_en')->useCurrent();
            $table->timestamp('actualizado_en')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('eliminado_en')->nullable();
            $table->unsignedBigInteger('id_usuario_creador')->nullable();
            $table->unsignedBigInteger('id_usuario_actualizador')->nullable();
            $table->unsignedBigInteger('id_usuario_eliminador')->nullable();

            $table->unique(['id_proceso', 'id_sede'], 'uk_proceso_convenio');
            $table->index('id_sede', 'idx_proceso_convenio_sede');
            $table->foreign('id_proceso', 'fk_proceso_convenio_proceso')->references('id_pro')->on('tbl_proceso')->restrictOnDelete();
            $table->foreign('id_sede', 'fk_proceso_convenio_sede')->references('id_sed')->on('tbl_sede')->restrictOnDelete();
            $table->foreign('id_usuario_creador', 'tbl_proceso_convenio_fk_usuario_creador')->references('id_usu')->on('tbl_usuario')->restrictOnDelete();
            $table->foreign('id_usuario_actualizador', 'tbl_proceso_convenio_fk_usuario_actualizador')->references('id_usu')->on('tbl_usuario')->restrictOnDelete();
            $table->foreign('id_usuario_eliminador', 'tbl_proceso_convenio_fk_usuario_eliminador')->references('id_usu')->on('tbl_usuario')->restrictOnDelete();
        });

        $this->registrarPermisos();
    }

    public function down(): void
    {
        $idsPermiso = DB::table('tbl_permiso')->whereIn('clave_permiso', array_keys($this->permisos))->pluck('id_permiso');
        $idsPermisoAccion = DB::table('tbl_permiso_accion')->whereIn('id_permiso', $idsPermiso)->pluck('id_peracc');
        DB::table('tbl_rol_permiso_accion')->whereIn('id_peracc', $idsPermisoAccion)->delete();
        DB::table('tbl_permiso_accion')->whereIn('id_peracc', $idsPermisoAccion)->delete();
        DB::table('tbl_permiso')->whereIn('id_permiso', $idsPermiso)->delete();

        Schema::dropIfExists('tbl_proceso_convenio');
    }

    private function registrarPermisos(): void
    {
        $idsAccion = DB::table('tbl_accion')->pluck('id_acc', 'clave_accion');

        foreach ($this->permisos as $clave => $permiso) {
            DB::table('tbl_permiso')->updateOrInsert(
                ['clave_permiso' => $clave],
                ['nombre_permiso' => $permiso['nombre'], 'estado_permiso' => 'HABILITADO', 'eliminado_en' => null],
            );

            $idPermiso = DB::table('tbl_permiso')->where('clave_permiso', $clave)->value('id_permiso');

            foreach ($permiso['acciones'] as $accion) {
                if (! isset($idsAccion[$accion])) {
                    continue;
                }

                DB::table('tbl_permiso_accion')->updateOrInsert(
                    ['clave_peracc' => "{$clave}_{$accion}"],
                    ['id_permiso' => $idPermiso, 'id_accion' => $idsAccion[$accion], 'estado_peracc' => 'HABILITADO', 'eliminado_en' => null],
                );
            }
        }
    }
};
