<?php

namespace App\Support;

use App\Models\Inscripcion;
use App\Models\Proceso;
use App\Models\Sede;

/**
 * Genera el número de registro de una inscripción nueva con el formato {AA}{P}{SS}{NNNN}:
 * los dos últimos dígitos del año y el número del periodo (del nombre del proceso, por
 * ejemplo "2026-II"), los dos dígitos de la sede y el correlativo de la sede en el proceso.
 * Ejemplo: 262010001 es la primera inscripción de la sede 01 en el proceso 2026-II.
 *
 * El correlativo es el mayor ya usado con ese prefijo más uno (incluye las inscripciones
 * eliminadas), así no se repite aunque una inscripción cambie de sede después. Las
 * inscripciones registradas antes de la versión 1.8 conservan su número de 7 dígitos.
 */
class GeneradorCodigoInscripcion
{
    public function generar(Inscripcion $inscripcion): string
    {
        $prefijo = $this->prefijo($inscripcion);

        // Bloquea la sede mientras calcula para que dos inscripciones no tomen el mismo número.
        Sede::withTrashed()->whereKey($inscripcion->id_sede)->lockForUpdate()->first();

        $ultimo = Inscripcion::withTrashed()
            ->where('codigo_ins', 'like', $prefijo.'____')
            ->max('codigo_ins');

        $correlativo = $ultimo === null ? 1 : (int) substr((string) $ultimo, -4) + 1;

        return $prefijo.str_pad((string) $correlativo, 4, '0', STR_PAD_LEFT);
    }

    /**
     * N° de registro del Drive: el correlativo de la inscripción en su proceso (1, 2, 3...),
     * que va en NRO_REG de la hoja DATA. Es el mayor ya usado en el proceso más uno (incluye
     * las anuladas y las eliminadas), así ningún alumno cambia de número.
     */
    public function numeroRegistroDrive(Inscripcion $inscripcion): int
    {
        // Bloquea el proceso mientras calcula para que dos inscripciones no tomen el mismo número.
        Proceso::query()->whereKey($inscripcion->id_proceso)->lockForUpdate()->first();

        return (int) Inscripcion::withTrashed()
            ->where('id_proceso', $inscripcion->id_proceso)
            ->max('numero_registro_drive_ins') + 1;
    }

    private function prefijo(Inscripcion $inscripcion): string
    {
        $proceso = Proceso::query()->find($inscripcion->id_proceso);
        $anio = $proceso?->anioPeriodo() ?? (int) now()->format('Y');
        $numeroPeriodo = $proceso?->numeroPeriodo() ?? 0;
        $numeroSede = (int) Sede::withTrashed()->whereKey($inscripcion->id_sede)->value('numero_sed');

        return substr((string) $anio, -2).$numeroPeriodo.str_pad((string) $numeroSede, 2, '0', STR_PAD_LEFT);
    }
}
