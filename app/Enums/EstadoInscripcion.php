<?php

namespace App\Enums;

use App\Enums\Concerns\HasPresentableOptions;
use App\Enums\Contracts\PresentableEnum;

enum EstadoInscripcion: string implements PresentableEnum
{
    use HasPresentableOptions;

    case Pendiente = 'PENDIENTE';
    case Activo = 'ACTIVO';
    case Anulado = 'ANULADO';

    /**
     * Nombre que ve el usuario, como en el sistema anterior: APTO o NO APTO.
     */
    public function getNombre(): string
    {
        return match ($this) {
            self::Pendiente => 'NO APTO',
            self::Activo => 'APTO',
            self::Anulado => 'ANULADO',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendiente => 'amber',
            self::Activo => 'green',
            self::Anulado => 'red',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Pendiente => 'clock',
            self::Activo => 'check-square',
            self::Anulado => 'x-square',
        };
    }

    public function getIcono(): string
    {
        return $this->getIcon();
    }
}
