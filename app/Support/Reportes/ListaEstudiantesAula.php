<?php

namespace App\Support\Reportes;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\Turno;
use App\Support\DocumentosInscripcion;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DocumentoPdf;
use Illuminate\Support\Collection;

/**
 * Lista de estudiantes por aula para imprimir (entrega de libros, asistencia): una hoja
 * por aula con su carrera y estado. Se arma al momento, así refleja los últimos cambios.
 */
class ListaEstudiantesAula
{
    /**
     * Todas las aulas del turno en el proceso.
     */
    public function delTurno(Proceso $proceso, Turno $turno): DocumentoPdf
    {
        $asignaciones = ProcesoAula::query()
            ->select('tbl_proceso_aula.*')
            ->join('tbl_aula', 'tbl_aula.id_aul', '=', 'tbl_proceso_aula.id_aula')
            ->where('tbl_proceso_aula.id_proceso', $proceso->id_pro)
            ->where('tbl_proceso_aula.id_turno', $turno->id_tur)
            ->orderBy('tbl_aula.lugar_aul')
            ->orderBy('tbl_aula.piso_aul')
            ->orderBy('tbl_aula.orden_aul')
            ->orderBy('tbl_aula.nombre_aul')
            ->get();

        return $this->pdf($proceso, $turno, $asignaciones);
    }

    /**
     * Una sola aula del proceso.
     */
    public function delAula(ProcesoAula $asignacion): DocumentoPdf
    {
        $asignacion->loadMissing(['proceso', 'turno']);

        return $this->pdf($asignacion->proceso, $asignacion->turno, collect([$asignacion]));
    }

    /**
     * @param  Collection<int, ProcesoAula>  $asignaciones
     */
    private function pdf(Proceso $proceso, ?Turno $turno, Collection $asignaciones): DocumentoPdf
    {
        $asignaciones->load(['aula', 'inscripciones' => fn ($query) => $query
            ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value)
            ->with(['persona', 'carrera'])]);

        return Pdf::loadView('pdf.lista-aula', [
            'proceso' => $proceso->nombre_pro,
            'turno' => $turno?->descripcionConHorario() ?? $turno?->nombre_tur,
            'generado' => now()->format('d/m/Y h:i a'),
            'logo' => app(DocumentosInscripcion::class)->logo(),
            'aulas' => $asignaciones->map(fn (ProcesoAula $asignacion): array => [
                'nombre' => $asignacion->aula?->nombre_aul,
                'ubicacion' => $asignacion->aula?->ubicacion(),
                'enlace' => $asignacion->aula?->virtual_aul ? $asignacion->aula->enlace_aul : null,
                'capacidad' => $asignacion->capacidad_pau,
                'estudiantes' => $asignacion->inscripciones
                    ->sortBy(fn (Inscripcion $inscripcion): string => $inscripcion->nombrePostulante())
                    ->values()
                    ->map(fn (Inscripcion $inscripcion): array => [
                        'codigo' => $inscripcion->codigo_ins,
                        'nombre' => $inscripcion->nombrePostulante(),
                        'documento' => $inscripcion->persona?->numero_documento_per,
                        'carrera' => $inscripcion->carrera?->nombre_car,
                        'estado' => $inscripcion->estado_ins->getNombre(),
                    ])
                    ->all(),
            ])->all(),
        ])->setPaper('a4');
    }
}
