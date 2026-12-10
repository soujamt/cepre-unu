<?php

namespace App\Models;

use App\Enums\EstadoImportacionBancoDetalle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['id_importacion_banco', 'origen_ibd', 'numero_documento_ibd', 'numero_documento_banco_ibd', 'nombre_depositante_ibd', 'referencia_ibd', 'numero_operacion_raw_ibd', 'numero_operacion_visible_ibd', 'numero_operacion_ibd', 'codigo_canal_ibd', 'codigo_oficina_ibd', 'fecha_pago_ibd', 'monto_ibd', 'ubicacion_ibd', 'texto_linea_ibd', 'estado_ibd', 'observacion_ibd'])]
#[Table('tbl_importacion_banco_detalle', key: 'id_ibd')]
class ImportacionBancoDetalle extends LegacyModel
{
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'fecha_pago_ibd' => 'date',
            'monto_ibd' => 'decimal:2',
            'estado_ibd' => EstadoImportacionBancoDetalle::class,
        ];
    }

    public function importacionBanco(): BelongsTo
    {
        return $this->belongsTo(ImportacionBanco::class, 'id_importacion_banco', 'id_iba');
    }

    public function inscripcionPago(): HasOne
    {
        return $this->hasOne(InscripcionPago::class, 'id_importacion_banco_detalle', 'id_ibd');
    }

    /**
     * Pago libre: aún no se usa en ninguna inscripción, así que se puede eliminar, venga
     * del TXT del banco o se haya registrado a mano.
     */
    public function estaLibre(): bool
    {
        if ($this->estado_ibd !== EstadoImportacionBancoDetalle::Pendiente) {
            return false;
        }

        return $this->relationLoaded('inscripcionPago')
            ? $this->inscripcionPago === null
            : $this->inscripcionPago()->doesntExist();
    }

    /**
     * Un pago registrado a mano se puede corregir mientras siga libre; los del TXT y los
     * ya usados en una inscripción solo admiten observación.
     */
    public function esEditableAMano(): bool
    {
        return $this->origen_ibd === 'MANUAL' && $this->estaLibre();
    }

    /**
     * Al pago del TXT que sigue libre se le puede corregir el DNI (el alumno se equivocó o
     * pagó con el DNI de un familiar); los demás datos del banco no cambian.
     */
    public function admiteCorreccionDeDocumento(): bool
    {
        return $this->origen_ibd === 'TXT' && $this->estaLibre();
    }
}
