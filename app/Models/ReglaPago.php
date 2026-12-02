<?php

namespace App\Models;

use App\Enums\EstadoCatalogo;
use App\Enums\UsoConceptoPago;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['id_concepto_pago', 'id_proceso', 'id_modalidad_admision', 'monto_total_rpa', 'permite_cuotas_rpa', 'monto_minimo_primera_cuota_rpa', 'numero_maximo_cuotas_rpa', 'requiere_pago_completo_rpa', 'documento_requerido_rpa', 'vigente_desde_rpa', 'vigente_hasta_rpa', 'estado_rpa'])]
#[Table('tbl_regla_pago', key: 'id_rpa')]
class ReglaPago extends LegacyModel
{
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'permite_cuotas_rpa' => 'boolean',
            'requiere_pago_completo_rpa' => 'boolean',
            'vigente_desde_rpa' => 'date',
            'vigente_hasta_rpa' => 'date',
            'estado_rpa' => EstadoCatalogo::class,
        ];
    }

    public function conceptoPago(): BelongsTo
    {
        return $this->belongsTo(ConceptoPago::class, 'id_concepto_pago', 'id_cpg');
    }

    public function proceso(): BelongsTo
    {
        return $this->belongsTo(Proceso::class, 'id_proceso', 'id_pro');
    }

    public function modalidadAdmision(): BelongsTo
    {
        return $this->belongsTo(ModalidadAdmision::class, 'id_modalidad_admision', 'id_mad');
    }

    public function obligacionesPago(): HasMany
    {
        return $this->hasMany(InscripcionObligacionPago::class, 'id_regla_pago', 'id_rpa');
    }

    /**
     * Reglas habilitadas del proceso que están vigentes en la fecha del día.
     */
    public function scopeVigentes(Builder $query, Proceso $proceso): void
    {
        $hoy = now()->toDateString();

        $query->where('id_proceso', $proceso->id_pro)
            ->where('estado_rpa', EstadoCatalogo::Habilitado->value)
            ->whereDate('vigente_desde_rpa', '<=', $hoy)
            ->where(fn (Builder $vigencia) => $vigencia->whereNull('vigente_hasta_rpa')->orWhereDate('vigente_hasta_rpa', '>=', $hoy));
    }

    /**
     * Reglas de los conceptos de inscripción (las que salen en el asistente), sin las de
     * cambio de carrera o de turno ni otros pagos.
     */
    public function scopeDeInscripcion(Builder $query): void
    {
        $query->whereHas('conceptoPago', fn (Builder $concepto) => $concepto->where('uso_cpg', UsoConceptoPago::Inscripcion->value));
    }

    /**
     * La regla del concepto sirve para inscribir (no para un cambio ni otro pago).
     */
    public function esDeInscripcion(): bool
    {
        return ($this->conceptoPago?->uso_cpg ?? UsoConceptoPago::Inscripcion) === UsoConceptoPago::Inscripcion;
    }

    /**
     * Modalidad de S/ 0, como Parentesco UNU: el postulante queda exonerado, sin pagos.
     */
    public function esSinCosto(): bool
    {
        return round((float) $this->monto_total_rpa, 2) <= 0;
    }

    /**
     * Exoneración: sin costo y con un documento que la sustenta (constancia o resolución).
     */
    public function esExoneracion(): bool
    {
        return $this->esSinCosto() && $this->documento_requerido_rpa !== null;
    }

    /**
     * Exoneraciones vigentes del proceso con el documento que piden, para avisar en el portal
     * que esos postulantes se inscriben con el personal administrativo.
     *
     * @return list<array{concepto: string, documento: string}>
     */
    public static function exoneracionesVigentes(Proceso $proceso): array
    {
        return static::resumenExoneraciones(static::query()->with('conceptoPago')->vigentes($proceso)->deInscripcion()->get());
    }

    /**
     * @param  iterable<int, self>  $reglas
     * @return list<array{concepto: string, documento: string}>
     */
    public static function resumenExoneraciones(iterable $reglas): array
    {
        return collect($reglas)
            ->filter(fn (self $regla): bool => $regla->esExoneracion())
            ->map(fn (self $regla): array => ['concepto' => (string) $regla->conceptoPago?->nombre_cpg, 'documento' => (string) $regla->nombreDocumento()])
            ->unique('concepto')
            ->values()
            ->all();
    }

    /**
     * Nombre corto del documento que pide: "constancia" o "resolución".
     */
    public function nombreDocumento(): ?string
    {
        if ($this->documento_requerido_rpa === null) {
            return null;
        }

        return Str::lower(trim(Str::after($this->documento_requerido_rpa, 'N° DE ')));
    }
}
