<?php

namespace App\Enums;

use App\Enums\Concerns\HasPresentableOptions;
use App\Enums\Contracts\PresentableEnum;

/**
 * Dónde se registra el postulante: la sede central, una filial o el convenio con una
 * municipalidad (sus alumnos estudian en la municipalidad y no pagan por su cuenta).
 */
enum TipoSede: string implements PresentableEnum
{
    use HasPresentableOptions;

    case Sede = 'SEDE';
    case Filial = 'FILIAL';
    case Convenio = 'CONVENIO';

    public function getNombre(): string
    {
        return $this->value;
    }

    /**
     * Etiqueta para la ficha y el carnet: "Sede", "Filial" o "Convenio".
     */
    public function etiqueta(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Sede => 'sky',
            self::Filial => 'violet',
            self::Convenio => 'amber',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Sede => 'building',
            self::Filial => 'location-pin',
            self::Convenio => 'handshake',
        };
    }

    public function getIcono(): string
    {
        return $this->getIcon();
    }
}
