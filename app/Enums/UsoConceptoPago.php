<?php

namespace App\Enums;

use App\Enums\Concerns\HasPresentableOptions;
use App\Enums\Contracts\PresentableEnum;

/**
 * Para qué se cobra un concepto: la inscripción (sus reglas salen en el asistente), los
 * cambios de carrera o de turno (se piden al editar la postulación) u otro pago.
 */
enum UsoConceptoPago: string implements PresentableEnum
{
    use HasPresentableOptions;

    case Inscripcion = 'INSCRIPCION';
    case CambioCarrera = 'CAMBIO_CARRERA';
    case CambioTurno = 'CAMBIO_TURNO';
    case Otro = 'OTRO';

    public function getNombre(): string
    {
        return match ($this) {
            self::Inscripcion => 'Inscripción',
            self::CambioCarrera => 'Cambio de carrera',
            self::CambioTurno => 'Cambio de turno',
            self::Otro => 'Otro pago',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Inscripcion => 'green',
            self::CambioCarrera, self::CambioTurno => 'sky',
            self::Otro => 'slate',
        };
    }

    public function getIcon(): string
    {
        return 'receipt';
    }

    public function getIcono(): string
    {
        return $this->getIcon();
    }
}
