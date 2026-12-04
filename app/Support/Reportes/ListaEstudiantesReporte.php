<?php

namespace App\Support\Reportes;

use App\Exports\ListaEstudiantesExport;
use App\Exports\ListaEstudiantesHoja;
use App\Models\Inscripcion;
use App\Models\Proceso;
use App\Models\ProcesoConvenio;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Lista de estudiantes de Reportes › Inscripciones en Excel, con los filtros del reporte:
 * una hoja por sede, filial o convenio, ordenada por apellidos. Con un convenio y el
 * estado APTO es la lista oficial que se imprime y se entrega a la municipalidad.
 */
class ListaEstudiantesReporte
{
    /**
     * @var list<string>
     */
    public const COLUMNAS = ['N°', 'N° REG.', 'DNI', 'APELLIDOS Y NOMBRES', 'CARRERA', 'TURNO', 'AULA', 'ESTADO'];

    /**
     * @param  EloquentCollection<int, Inscripcion>  $inscripciones
     * @param  list<string>  $filtros  Líneas con los filtros aplicados (modalidad, turno, estado).
     */
    public function libro(?Proceso $proceso, EloquentCollection $inscripciones, array $filtros): ListaEstudiantesExport
    {
        $inscripciones->loadMissing(['persona', 'sede', 'carrera', 'turno', 'procesoAula.aula']);
        $generado = now()->format('d/m/Y h:i a');

        $porSede = $inscripciones
            ->groupBy('id_sede')
            ->sortBy(fn (Collection $grupo): int => (int) ($grupo->first()->sede?->numero_sed ?? PHP_INT_MAX))
            ->values();

        if ($porSede->isEmpty()) {
            $porSede = collect([collect()]);
        }

        return new ListaEstudiantesExport($porSede->map(function (Collection $grupo) use ($proceso, $filtros, $generado): ListaEstudiantesHoja {
            $sede = $grupo->first()?->sede;
            $convenio = $sede?->esConvenio() && $proceso !== null
                ? ProcesoConvenio::query()->where('id_proceso', $proceso->id_pro)->where('id_sede', $sede->id_sed)->first()
                : null;
            $estudiantes = $grupo->sortBy(fn (Inscripcion $inscripcion): string => $inscripcion->nombrePostulante())->values();

            return new ListaEstudiantesHoja(
                titulo: $sede?->nombre_sed ?? 'Lista',
                encabezado: array_values(array_filter([
                    'UNIVERSIDAD NACIONAL DE UCAYALI · CENTRO PREUNIVERSITARIO',
                    'LISTA DE ESTUDIANTES · '.($proceso === null ? 'TODOS LOS PROCESOS' : "PROCESO {$proceso->nombre_pro}"),
                    $sede === null ? null : mb_strtoupper($sede->etiquetaTipo(), 'UTF-8').": {$sede->nombre_sed}".($convenio === null ? '' : " · CONVENIO N° {$convenio->numero_convenio_pcv}"),
                    ...$filtros,
                    "ESTUDIANTES: {$estudiantes->count()}",
                    "Generado el {$generado}.",
                ])),
                columnas: self::COLUMNAS,
                filas: $estudiantes->map(fn (Inscripcion $inscripcion, int $indice): array => [
                    $indice + 1,
                    $inscripcion->codigo_ins,
                    $inscripcion->persona?->numero_documento_per,
                    $inscripcion->nombrePostulante(),
                    $inscripcion->carrera?->nombre_car,
                    $inscripcion->turno?->nombre_tur,
                    $inscripcion->procesoAula?->aula?->nombre_aul,
                    $inscripcion->estado_ins->getNombre(),
                ])->all(),
            );
        })->all());
    }
}
