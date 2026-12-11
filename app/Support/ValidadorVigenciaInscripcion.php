<?php

namespace App\Support;

use App\Enums\EstadoCatalogo;
use App\Models\Inscripcion;
use App\Models\Proceso;
use App\Models\ProcesoCarrera;
use App\Models\ProcesoModalidad;
use App\Models\ReglaPago;
use RuntimeException;

/**
 * Comprueba que la postulación y la regla de pago elegidas en una
 * inscripcion sigan vigentes para el proceso activo. Cada metodo lanza una
 * RuntimeException con un mensaje listo para mostrar al usuario.
 */
class ValidadorVigenciaInscripcion
{
    /**
     * Comprueba que la sede, carrera y modalidad de la postulación sigan
     * habilitadas en el proceso activo (la carrera, en esa sede y modalidad).
     */
    public function postulacionVigente(int $idSede, int $idCarrera, int $idModalidad, Proceso $procesoActivo): void
    {
        $carreraHabilitada = ProcesoCarrera::query()
            ->where('id_proceso', $procesoActivo->id_pro)
            ->where('id_sede', $idSede)
            ->where('id_modalidad_admision', $idModalidad)
            ->where('id_carrera', $idCarrera)
            ->where('estado_pca', EstadoCatalogo::Habilitado->value)
            ->exists();

        if (! $carreraHabilitada) {
            throw new RuntimeException('La carrera seleccionada ya no se encuentra habilitada en esa sede y modalidad para el proceso activo.');
        }

        $modalidadHabilitada = ProcesoModalidad::query()
            ->where('id_proceso', $procesoActivo->id_pro)
            ->where('id_modalidad_admision', $idModalidad)
            ->where('estado_pmo', EstadoCatalogo::Habilitado->value)
            ->exists();

        if (! $modalidadHabilitada) {
            throw new RuntimeException('La modalidad de la postulación ya no se encuentra habilitada para el proceso activo.');
        }
    }

    /**
     * Devuelve la regla elegida en el paso 1 si sigue sirviendo para la inscripción: vigente
     * en el proceso con el mismo criterio con que el paso 1 la ofreció (una regla sin fecha
     * final no vence) y para todas las modalidades o para la de la postulación.
     */
    public function reglaPagoVigente(int $idReglaPago, Inscripcion $inscripcion): ReglaPago
    {
        $proceso = $inscripcion->proceso;

        if ($proceso === null) {
            throw new RuntimeException('La inscripción ya no tiene un proceso válido para continuar con el pago.');
        }

        $modalidadId = $inscripcion->id_modalidad_admision;

        $reglaPago = ReglaPago::query()
            ->with([
                'conceptoPago',
                'modalidadAdmision',
            ])
            ->vigentes($proceso)
            ->where('id_rpa', $idReglaPago)
            ->where(function ($query) use ($modalidadId): void {
                $query->whereNull('id_modalidad_admision');

                if ($modalidadId !== null) {
                    $query->orWhere('id_modalidad_admision', $modalidadId);
                }
            })
            ->first();

        if ($reglaPago === null) {
            throw new RuntimeException($this->motivoReglaNoVigente($idReglaPago, $inscripcion));
        }

        return $reglaPago;
    }

    /**
     * Explica por qué la regla ya no sirve: venció o es de otra modalidad de admisión.
     */
    private function motivoReglaNoVigente(int $idReglaPago, Inscripcion $inscripcion): string
    {
        $reglaPago = ReglaPago::query()->with('modalidadAdmision')->find($idReglaPago);

        if ($reglaPago?->vigente_hasta_rpa?->lt(today())) {
            return 'La regla de pago seleccionada ya no se encuentra vigente para esta inscripción. Su vigencia terminó el '.$reglaPago->vigente_hasta_rpa->format('d/m/Y').'.';
        }

        if ($reglaPago?->modalidadAdmision !== null && (int) $reglaPago->id_modalidad_admision !== (int) $inscripcion->id_modalidad_admision) {
            return 'La modalidad de pago elegida es solo para postulantes de la modalidad '.$reglaPago->modalidadAdmision->nombre_mad.'. Vuelva al paso 1 y elija otra modalidad de pago.';
        }

        return 'La regla de pago seleccionada ya no se encuentra vigente para esta inscripción.';
    }
}
