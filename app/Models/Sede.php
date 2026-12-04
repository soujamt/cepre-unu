<?php

namespace App\Models;

use App\Enums\EstadoCatalogo;
use App\Enums\TipoSede;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['codigo_sed', 'numero_sed', 'nombre_sed', 'tipo_sed', 'id_ubigeo', 'direccion_sed', 'estado_sed'])]
#[Table('tbl_sede', key: 'id_sed')]
class Sede extends LegacyModel
{
    /**
     * Una sede nueva sin número toma el siguiente libre, contando las eliminadas.
     */
    protected static function booted(): void
    {
        static::creating(function (Sede $sede): void {
            $sede->numero_sed ??= static::siguienteNumero();
            $sede->tipo_sed ??= TipoSede::Sede;
        });
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'numero_sed' => 'integer',
            'tipo_sed' => TipoSede::class,
            'estado_sed' => EstadoCatalogo::class,
        ]);
    }

    public static function siguienteNumero(): int
    {
        return (int) static::withTrashed()->max('numero_sed') + 1;
    }

    public function esConvenio(): bool
    {
        return $this->tipo_sed === TipoSede::Convenio;
    }

    /**
     * Etiqueta del tipo para la ficha y el carnet: "Sede", "Filial" o "Convenio".
     */
    public function etiquetaTipo(): string
    {
        return ($this->tipo_sed ?? TipoSede::Sede)->etiqueta();
    }

    public function aulas(): HasMany
    {
        return $this->hasMany(Aula::class, 'id_sede', 'id_sed');
    }

    /**
     * Convenios de la municipalidad en cada proceso (solo las sedes de tipo convenio).
     */
    public function procesoConvenios(): HasMany
    {
        return $this->hasMany(ProcesoConvenio::class, 'id_sede', 'id_sed');
    }

    public function ubigeo(): BelongsTo
    {
        return $this->belongsTo(Ubigeo::class, 'id_ubigeo', 'id_ubi');
    }

    public function procesoCarreras(): HasMany
    {
        return $this->hasMany(ProcesoCarrera::class, 'id_sede', 'id_sed');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'id_sede', 'id_sed');
    }

    public function lugaresInscripcion(): HasMany
    {
        return $this->hasMany(LugarInscripcion::class, 'id_sede', 'id_sed');
    }

    public function sedeCarreras(): HasMany
    {
        return $this->hasMany(SedeCarrera::class, 'id_sede', 'id_sed');
    }
}
