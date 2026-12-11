<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reemplaza el catálogo de colegios por el de códigos modulares que entregó el CEPRE
 * (database/seeders/data/colegios.json). El catálogo anterior usaba los ubigeos del INEI
 * sobre la tabla de ubigeos del sistema, que es del RENIEC: muchos colegios aparecían en
 * otro distrito (Padre Abad como Atalaya) y faltaban los de varios distritos.
 *
 * Cada colegio conserva su código (el código modular), así que las inscripciones que lo
 * usan pasan a mostrar los datos nuevos. El archivo no trae el tipo (nacional o particular)
 * ni la dirección: los colegios que ya estaban conservan los suyos. Los colegios que no
 * están en el archivo se eliminan, salvo los que ya usa alguna inscripción: esos quedan
 * deshabilitados para no perder el dato.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tbl_colegio', 'nivel_col')) {
            Schema::table('tbl_colegio', function (Blueprint $table): void {
                $table->string('nivel_col')->nullable()->after('nombre_col');
            });
        }

        // En una instalación nueva la tabla está vacía y ColegioSeeder carga el catálogo.
        if (DB::table('tbl_colegio')->doesntExist()) {
            return;
        }

        $colegios = $this->colegiosDelArchivo();
        $ubigeos = DB::table('tbl_ubigeo')->pluck('id_ubi')->flip();
        $tipos = DB::table('tbl_tipo_colegio')->pluck('id_tco')->flip();
        $ahora = now();

        DB::transaction(function () use ($colegios, $ubigeos, $tipos, $ahora): void {
            foreach (array_chunk($colegios, 500) as $lote) {
                DB::table('tbl_colegio')->upsert(
                    array_map(fn (array $colegio): array => [
                        'id_col' => $colegio['id_col'],
                        'codigo_modular_col' => $colegio['codigo_modular_col'],
                        'nombre_col' => $colegio['nombre_col'],
                        'nivel_col' => $colegio['nivel_col'],
                        'id_tipo_colegio' => isset($tipos[$colegio['id_tipo_colegio']]) ? $colegio['id_tipo_colegio'] : null,
                        'id_ubigeo' => isset($ubigeos[$colegio['id_ubigeo']]) ? $colegio['id_ubigeo'] : null,
                        'direccion_col' => $colegio['direccion_col'],
                        'estado_col' => 'HABILITADO',
                        'creado_en' => $ahora,
                        'actualizado_en' => $ahora,
                        'eliminado_en' => null,
                    ], $lote),
                    ['id_col'],
                    ['codigo_modular_col', 'nombre_col', 'nivel_col', 'id_ubigeo', 'estado_col', 'actualizado_en', 'eliminado_en'],
                );
            }

            $delArchivo = array_flip(array_column($colegios, 'id_col'));
            $usados = DB::table('tbl_inscripcion')->whereNotNull('id_colegio')->distinct()->pluck('id_colegio')->flip();
            $sobran = DB::table('tbl_colegio')->pluck('id_col')
                ->reject(fn (string $id): bool => isset($delArchivo[$id]));

            foreach ($sobran->chunk(500) as $lote) {
                [$conInscripciones, $sinInscripciones] = $lote->partition(fn (string $id): bool => isset($usados[$id]));

                DB::table('tbl_colegio')->whereIn('id_col', $conInscripciones->values()->all())
                    ->update(['estado_col' => 'DESHABILITADO', 'actualizado_en' => $ahora]);
                DB::table('tbl_colegio')->whereIn('id_col', $sinInscripciones->values()->all())->delete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('tbl_colegio', 'nivel_col')) {
            Schema::table('tbl_colegio', function (Blueprint $table): void {
                $table->dropColumn('nivel_col');
            });
        }
    }

    /**
     * @return list<array{id_col:string,codigo_modular_col:string,nombre_col:string,nivel_col:?string,id_tipo_colegio:?int,id_ubigeo:?string,direccion_col:?string}>
     */
    private function colegiosDelArchivo(): array
    {
        $contenido = (string) file_get_contents(database_path('seeders/data/colegios.json'));

        return json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $contenido) ?? $contenido, true, 512, JSON_THROW_ON_ERROR);
    }
};
