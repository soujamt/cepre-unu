<?php

namespace App\Models;

use App\Enums\EstadoCatalogo;
use App\Enums\LugarAula;
use App\Enums\PisoAula;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['id_sede', 'nombre_aul', 'piso_aul', 'lugar_aul', 'virtual_aul', 'enlace_aul', 'orden_aul', 'estado_aul'])]
#[Table('tbl_aula', key: 'id_aul')]
class Aula extends LegacyModel
{
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'id_sede' => 'integer',
            'piso_aul' => PisoAula::class,
            'virtual_aul' => 'boolean',
            'lugar_aul' => LugarAula::class,
            'orden_aul' => 'integer',
            'estado_aul' => EstadoCatalogo::class,
        ]);
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'id_sede', 'id_sed');
    }

    public function procesoAulas(): HasMany
    {
        return $this->hasMany(ProcesoAula::class, 'id_aula');
    }

    /**
     * Piso y local del aula, o VIRTUAL si las clases son en línea.
     */
    public function ubicacion(): string
    {
        return $this->virtual_aul ? 'VIRTUAL' : implode(' · ', array_filter([$this->piso_aul?->getNombre(), $this->lugar_aul?->getNombre()]));
    }
}
