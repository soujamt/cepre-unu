<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Actualiza la tabla de ubigeos con la lista oficial del RENIEC (database/seeders/data/ubigeos.json),
 * tomada de sus datos abiertos: población identificada con DNI a septiembre de 2026.
 *
 * Agrega los 18 distritos que faltaban (Huipoca, Boquerón, Alto Trujillo, Santa Lucía y otros) y
 * corrige los nombres equivocados. Boquerón estaba con el código de Huipoca (250207): quien lo eligió
 * pasa al código correcto de Boquerón (250206). Corre antes que la actualización de colegios, que
 * usa los distritos nuevos.
 *
 * Los códigos antiguos, de cuando algunas provincias no existían (por ejemplo, Masisea en Loreto),
 * se eliminan, salvo los que ya usa alguna persona, colegio o sede: esos quedan deshabilitados para
 * no perder el dato, y el buscador ya no los ofrece.
 */
return new class extends Migration
{
    /**
     * Columnas que guardan un ubigeo, por tabla.
     *
     * @var array<string, list<string>>
     */
    private const REFERENCIAS = [
        'tbl_persona' => ['id_ubigeo_nacimiento', 'id_ubigeo_domicilio'],
        'tbl_colegio' => ['id_ubigeo'],
        'tbl_sede' => ['id_ubigeo'],
    ];

    public function up(): void
    {
        // En una instalación nueva la tabla está vacía y UbigeoSeeder carga la lista.
        if (DB::table('tbl_ubigeo')->doesntExist()) {
            return;
        }

        $ubigeos = $this->ubigeosDelArchivo();
        $ahora = now();

        DB::transaction(function () use ($ubigeos, $ahora): void {
            $boqueronConElCodigoDeHuipoca = DB::table('tbl_ubigeo')->where('id_ubi', '250207')->value('nombre_distrito_ubi') === 'BOQUERON';

            foreach (array_chunk($ubigeos, 500) as $lote) {
                DB::table('tbl_ubigeo')->upsert(
                    array_map(fn (array $ubigeo): array => [
                        ...$ubigeo,
                        'estado_ubi' => 'HABILITADO',
                        'creado_en' => $ahora,
                        'actualizado_en' => $ahora,
                        'eliminado_en' => null,
                    ], $lote),
                    ['id_ubi'],
                    ['nombre_departamento_ubi', 'nombre_provincia_ubi', 'nombre_distrito_ubi', 'estado_ubi', 'actualizado_en', 'eliminado_en'],
                );
            }

            if ($boqueronConElCodigoDeHuipoca) {
                $this->moverReferencias('250207', '250206');
            }

            $delArchivo = array_flip(array_column($ubigeos, 'id_ubi'));
            $antiguos = DB::table('tbl_ubigeo')->pluck('id_ubi')
                ->reject(fn (string $id): bool => isset($delArchivo[$id]));
            $enUso = $this->enUso($antiguos);

            [$usados, $sinUso] = $antiguos->partition(fn (string $id): bool => isset($enUso[$id]));

            DB::table('tbl_ubigeo')->whereIn('id_ubi', $usados->values()->all())
                ->update(['estado_ubi' => 'DESHABILITADO', 'actualizado_en' => $ahora]);
            DB::table('tbl_ubigeo')->whereIn('id_ubi', $sinUso->values()->all())->delete();
        });
    }

    /**
     * No se deshace: la lista anterior tenía distritos con el código equivocado.
     */
    public function down(): void {}

    private function moverReferencias(string $codigoAnterior, string $codigoNuevo): void
    {
        foreach (self::REFERENCIAS as $tabla => $columnas) {
            foreach ($columnas as $columna) {
                DB::table($tabla)->where($columna, $codigoAnterior)->update([$columna => $codigoNuevo]);
            }
        }
    }

    /**
     * @param  Collection<int, string>  $codigos
     * @return array<string, true>
     */
    private function enUso(Collection $codigos): array
    {
        $enUso = [];

        foreach (self::REFERENCIAS as $tabla => $columnas) {
            foreach ($columnas as $columna) {
                foreach (DB::table($tabla)->whereIn($columna, $codigos->values()->all())->distinct()->pluck($columna) as $codigo) {
                    $enUso[$codigo] = true;
                }
            }
        }

        return $enUso;
    }

    /**
     * @return list<array{id_ubi:string,codigo_departamento_ubi:string,codigo_provincia_ubi:string,codigo_distrito_ubi:string,nombre_departamento_ubi:string,nombre_provincia_ubi:string,nombre_distrito_ubi:string,estado_ubi:string}>
     */
    private function ubigeosDelArchivo(): array
    {
        $contenido = (string) file_get_contents(database_path('seeders/data/ubigeos.json'));

        return json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $contenido) ?? $contenido, true, 512, JSON_THROW_ON_ERROR);
    }
};
