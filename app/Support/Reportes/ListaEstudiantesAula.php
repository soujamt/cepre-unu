<?php

namespace App\Support\Reportes;

use App\Enums\EstadoInscripcion;
use App\Exports\ListaEstudiantesExport;
use App\Exports\ListaEstudiantesHoja;
use App\Models\Inscripcion;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\Turno;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Lista de estudiantes por aula en Excel para imprimir (entrega de libros, asistencia):
 * una hoja por aula con su carrera y estado. Se arma al momento, así refleja los
 * últimos cambios.
 */
class ListaEstudiantesAula
{
    /**
     * @var list<string>
     */
    public const COLUMNAS = ['N°', 'N° REG.', 'APELLIDOS Y NOMBRES', 'DNI', 'CARRERA', 'ESTADO', 'FIRMA'];

    /**
     * Todas las aulas del turno en el proceso, de cada sede.
     */
    public function delTurno(Proceso $proceso, Turno $turno): ListaEstudiantesExport
    {
        $asignaciones = ProcesoAula::query()
            ->select('tbl_proceso_aula.*')
            ->join('tbl_aula', 'tbl_aula.id_aul', '=', 'tbl_proceso_aula.id_aula')
            ->leftJoin('tbl_sede', 'tbl_sede.id_sed', '=', 'tbl_aula.id_sede')
            ->where('tbl_proceso_aula.id_proceso', $proceso->id_pro)
            ->where('tbl_proceso_aula.id_turno', $turno->id_tur)
            ->orderBy('tbl_sede.numero_sed')
            ->orderBy('tbl_aula.lugar_aul')
            ->orderBy('tbl_aula.piso_aul')
            ->orderBy('tbl_aula.orden_aul')
            ->orderBy('tbl_aula.nombre_aul')
            ->get();

        return $this->libro($proceso, $turno, $asignaciones);
    }

    /**
     * Una sola aula del proceso.
     */
    public function delAula(ProcesoAula $asignacion): ListaEstudiantesExport
    {
        $asignacion->loadMissing(['proceso', 'turno']);

        return $this->libro($asignacion->proceso, $asignacion->turno, new EloquentCollection([$asignacion]));
    }

    /**
     * @param  EloquentCollection<int, ProcesoAula>  $asignaciones
     */
    private function libro(Proceso $proceso, ?Turno $turno, EloquentCollection $asignaciones): ListaEstudiantesExport
    {
        $asignaciones->load(['aula.sede', 'inscripciones' => fn ($query) => $query
            ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value)
            ->with(['persona', 'carrera'])]);

        $nombreTurno = $turno?->descripcionConHorario() ?? $turno?->nombre_tur;
        $generado = now()->format('d/m/Y h:i a');

        return new ListaEstudiantesExport($asignaciones->map(function (ProcesoAula $asignacion) use ($proceso, $nombreTurno, $generado): ListaEstudiantesHoja {
            $aula = $asignacion->aula;
            $estudiantes = $asignacion->inscripciones
                ->sortBy(fn (Inscripcion $inscripcion): string => $inscripcion->nombrePostulante())
                ->values();

            return new ListaEstudiantesHoja(
                titulo: (string) $aula?->nombre_aul,
                encabezado: array_values(array_filter([
                    'UNIVERSIDAD NACIONAL DE UCAYALI · CENTRO PREUNIVERSITARIO',
                    "LISTA DE ESTUDIANTES · PROCESO {$proceso->nombre_pro}",
                    'SEDE: '.($aula?->sede?->nombre_sed ?? '-'),
                    'AULA: '.$aula?->nombre_aul.($aula?->ubicacion() ? " ({$aula->ubicacion()})" : '')." · TURNO: {$nombreTurno}",
                    "ESTUDIANTES: {$estudiantes->count()} de {$asignacion->capacidad_pau}",
                    $aula?->virtual_aul && $aula->enlace_aul ? "ENLACE DE LA CLASE: {$aula->enlace_aul}" : null,
                    "Generado el {$generado}.",
                ])),
                columnas: self::COLUMNAS,
                filas: $estudiantes->map(fn (Inscripcion $inscripcion, int $indice): array => [
                    $indice + 1,
                    $inscripcion->codigo_ins,
                    $inscripcion->nombrePostulante(),
                    $inscripcion->persona?->numero_documento_per,
                    $inscripcion->carrera?->nombre_car,
                    $inscripcion->estado_ins->getNombre(),
                    null,
                ])->all(),
            );
        })->values()->all());
    }
}
