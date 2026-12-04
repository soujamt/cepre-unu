<?php

namespace App\Models;

use App\Enums\EstadoCatalogo;
use App\Enums\EstadoInscripcion;
use App\Enums\TipoSede;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Convenio de una municipalidad (sede de tipo CONVENIO) en un proceso: el número del
 * convenio firmado, el cupo de alumnos y, si son distintas, las fechas en que se inscribe.
 * Sus alumnos no pagan: paga la municipalidad.
 */
#[Fillable(['id_proceso', 'id_sede', 'numero_convenio_pcv', 'cupo_maximo_pcv', 'fecha_inicio_pcv', 'fecha_fin_pcv', 'estado_pcv'])]
#[Table('tbl_proceso_convenio', key: 'id_pcv')]
class ProcesoConvenio extends LegacyModel
{
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'cupo_maximo_pcv' => 'integer',
            'fecha_inicio_pcv' => 'date',
            'fecha_fin_pcv' => 'date',
            'estado_pcv' => EstadoCatalogo::class,
        ];
    }

    public function proceso(): BelongsTo
    {
        return $this->belongsTo(Proceso::class, 'id_proceso', 'id_pro');
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'id_sede', 'id_sed');
    }

    /**
     * Inscripciones del convenio (su sede en el proceso) que ocupan cupo: todas menos las anuladas.
     *
     * @return Builder<Inscripcion>
     */
    public function inscripciones(): Builder
    {
        return Inscripcion::query()
            ->where('id_proceso', $this->id_proceso)
            ->where('id_sede', $this->id_sede)
            ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value);
    }

    /**
     * Alumnos que ocupan cupo; $sinContar deja fuera la inscripción que se está registrando.
     */
    public function inscritos(?int $sinContar = null): int
    {
        return $this->inscripciones()->when($sinContar !== null, fn (Builder $query) => $query->where('id_ins', '!=', $sinContar))->count();
    }

    /**
     * Convenios habilitados del proceso con su municipalidad habilitada, para elegir al inscribir.
     *
     * @param  Builder<ProcesoConvenio>  $query
     */
    public function scopeDisponiblesEn(Builder $query, Proceso $proceso): void
    {
        $query->with('sede')
            ->where('id_proceso', $proceso->id_pro)
            ->where('estado_pcv', EstadoCatalogo::Habilitado->value)
            ->whereHas('sede', fn (Builder $sede) => $sede->where('tipo_sed', TipoSede::Convenio->value)->where('estado_sed', EstadoCatalogo::Habilitado->value));
    }

    /**
     * Por qué hoy no se puede inscribir por este convenio, o null si se puede. Con
     * $sinContar se excluye del cupo la inscripción que se está registrando.
     */
    public function motivoNoDisponible(?int $sinContar = null): ?string
    {
        $hoy = now()->toDateString();

        return match (true) {
            $this->estado_pcv !== EstadoCatalogo::Habilitado, $this->sede?->estado_sed !== EstadoCatalogo::Habilitado => 'El convenio está deshabilitado.',
            $this->fecha_inicio_pcv !== null && $this->fecha_inicio_pcv->toDateString() > $hoy => 'El convenio aún no empieza: se inscribe desde el '.$this->fecha_inicio_pcv->format('d/m/Y').'.',
            $this->fecha_fin_pcv !== null && $this->fecha_fin_pcv->toDateString() < $hoy => 'El convenio ya cerró sus inscripciones el '.$this->fecha_fin_pcv->format('d/m/Y').'.',
            $this->inscritos($sinContar) >= $this->cupo_maximo_pcv => "El convenio llegó a su cupo de {$this->cupo_maximo_pcv} alumnos. Para inscribir más se necesita una adenda que amplíe el cupo.",
            default => null,
        };
    }

    /**
     * Nombre para listas y avisos: la municipalidad y el número del convenio.
     */
    public function etiqueta(): string
    {
        return trim(($this->sede?->nombre_sed ?? 'CONVENIO').' · N° '.$this->numero_convenio_pcv);
    }
}
