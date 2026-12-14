<?php

namespace App\Support\Inscripcion;

use App\Enums\CondicionEgresoModalidad;
use App\Enums\EstadoCatalogo;
use App\Enums\EstadoImportacionBancoDetalle;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoObligacionPago;
use App\Enums\TipoSede;
use App\Enums\UsoConceptoPago;
use App\Models\Carrera;
use App\Models\ImportacionBancoDetalle;
use App\Models\Inscripcion;
use App\Models\InscripcionCambio;
use App\Models\InscripcionObligacionPago;
use App\Models\ModalidadAdmision;
use App\Models\ProcesoAula;
use App\Models\ProcesoCarrera;
use App\Models\ReglaPago;
use App\Models\Sede;
use App\Models\Turno;
use App\Support\AsignadorAulaInscripcion;
use App\Support\InscripcionPagoManager;
use App\Support\ResolvedorModalidadEgreso;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cambio de año de egreso, modalidad, sede, carrera o turno de una inscripción ya
 * registrada. Valida contra la oferta del proceso de la inscripción, reasigna el aula
 * si cambia el turno y deja el cambio con su motivo en el historial.
 *
 * El año de egreso y la modalidad se corrigen sin costo: la modalidad sugerida es la que
 * corresponde al año, como en el alta, y el personal puede elegir otra. Si la nueva modalidad
 * no ofrece la carrera actual en la sede actual, la nueva carrera tampoco se cobra: el cambio
 * lo impone la corrección, no lo pide el postulante.
 *
 * El cambio de carrera y el de turno se cobran por separado: cada uno necesita la regla
 * de pago vigente de su concepto (sus fechas dicen cuándo se permite) y un pago libre del
 * postulante que alcance el monto; el pago queda asociado a la inscripción.
 */
class CambioPostulacion
{
    public function __construct(
        private AsignadorAulaInscripcion $asignador,
        private InscripcionPagoManager $pagos,
        private ResolvedorModalidadEgreso $resolvedor,
    ) {}

    /**
     * Regla de pago vigente hoy para un cambio, en el proceso y la modalidad de la inscripción.
     */
    public function reglaDeCambio(Inscripcion $inscripcion, UsoConceptoPago $uso): ?ReglaPago
    {
        $inscripcion->loadMissing('proceso');

        if ($inscripcion->proceso === null) {
            return null;
        }

        return ReglaPago::query()
            ->with('conceptoPago')
            ->vigentes($inscripcion->proceso)
            ->whereHas('conceptoPago', fn (Builder $concepto) => $concepto->where('uso_cpg', $uso->value))
            ->where(fn (Builder $query) => $query->whereNull('id_modalidad_admision')->orWhere('id_modalidad_admision', $inscripcion->id_modalidad_admision))
            ->orderByDesc('id_modalidad_admision')
            ->first();
    }

    /**
     * Lo que cuesta cada cambio y hasta cuándo se permite, para la pantalla. Una regla de
     * S/ 0 permite el cambio en sus fechas sin pedir pago.
     *
     * @return array<string, array{disponible: bool, concepto: ?string, monto: ?float, hasta: ?string}>
     */
    public function requisitosDeCambio(Inscripcion $inscripcion): array
    {
        return collect(['carrera' => UsoConceptoPago::CambioCarrera, 'turno' => UsoConceptoPago::CambioTurno])
            ->map(function (UsoConceptoPago $uso) use ($inscripcion): array {
                $regla = $this->reglaDeCambio($inscripcion, $uso);

                return [
                    'disponible' => $regla !== null,
                    'concepto' => $regla?->conceptoPago?->nombre_cpg,
                    'monto' => $regla === null ? null : (float) $regla->monto_total_rpa,
                    'hasta' => $regla?->vigente_hasta_rpa?->format('d/m/Y'),
                ];
            })
            ->all();
    }

    /**
     * Pagos LIBRES del DNI del postulante, para cobrar los cambios.
     *
     * @return list<array{id: int, operacion: ?string, monto: float, fecha: ?string, ubicacion: ?string}>
     */
    public function pagosLibres(Inscripcion $inscripcion): array
    {
        $inscripcion->loadMissing('persona');

        return ImportacionBancoDetalle::query()
            ->where('numero_documento_ibd', $inscripcion->persona?->numero_documento_per)
            ->where('estado_ibd', EstadoImportacionBancoDetalle::Pendiente->value)
            ->whereDoesntHave('inscripcionPago')
            ->orderByDesc('fecha_pago_ibd')
            ->get()
            ->map(fn (ImportacionBancoDetalle $pago): array => [
                'id' => $pago->id_ibd,
                'operacion' => $pago->numero_operacion_visible_ibd ?: $pago->numero_operacion_ibd,
                'monto' => (float) $pago->monto_ibd,
                'fecha' => $pago->fecha_pago_ibd?->format('d/m/Y'),
                'ubicacion' => $pago->ubicacion_ibd,
            ])
            ->values()
            ->all();
    }

    /**
     * Solo se editan las inscripciones vigentes (aptas o no aptas), no las anuladas.
     */
    public function esEditable(Inscripcion $inscripcion): bool
    {
        return in_array($inscripcion->estado_ins, [EstadoInscripcion::Activo, EstadoInscripcion::Pendiente], true);
    }

    /**
     * Modalidades que se pueden asignar, cada una con su oferta de sedes y carreras. La
     * sugerida de cada condición de egreso es la que el alta asigna según el año.
     *
     * @return list<array{valor: string, nombre: string, condicion: ?string, sugerida: bool, sedes: list<array{valor: string, nombre: string, carreras: list<array{valor: string, nombre: string}>}>}>
     */
    public function modalidades(Inscripcion $inscripcion): array
    {
        $inscripcion->loadMissing('proceso');
        $sugeridas = collect(CondicionEgresoModalidad::cases())
            ->map(fn (CondicionEgresoModalidad $condicion): ?int => $inscripcion->proceso === null ? null : $this->resolvedor->deCondicion($inscripcion->proceso, $condicion)?->id_mad)
            ->filter()
            ->all();

        return $this->modalidadesDisponibles($inscripcion)
            ->map(fn (ModalidadAdmision $modalidad): array => [
                'valor' => (string) $modalidad->id_mad,
                'nombre' => (string) $modalidad->nombre_mad,
                'condicion' => $modalidad->condicion_egreso_mad?->value,
                'sugerida' => in_array($modalidad->id_mad, $sugeridas, true),
                'sedes' => $this->sedes($inscripcion, $modalidad->id_mad),
            ])
            ->values()
            ->all();
    }

    public function modalidadValida(Inscripcion $inscripcion, int $modalidad): bool
    {
        return $this->modalidadesDisponibles($inscripcion)->contains('id_mad', $modalidad);
    }

    /**
     * Sedes con sus carreras habilitadas en el proceso para una modalidad (por defecto, la de
     * la inscripción); en la modalidad actual incluye la sede y la carrera actuales aunque ya
     * no estén habilitadas. El alumno de un convenio solo cambia dentro de su municipalidad, y
     * los demás no pasan a una sede de convenio: para eso se anula la inscripción y se vuelve
     * a inscribir.
     *
     * @return list<array{valor: string, nombre: string, carreras: list<array{valor: string, nombre: string}>}>
     */
    public function sedes(Inscripcion $inscripcion, ?int $modalidad = null): array
    {
        $modalidad ??= $inscripcion->id_modalidad_admision;
        $porConvenio = $inscripcion->esPorConvenio();
        $ofertas = ProcesoCarrera::query()
            ->with(['sede', 'carrera'])
            ->where('id_proceso', $inscripcion->id_proceso)
            ->where('id_modalidad_admision', $modalidad)
            ->where('estado_pca', EstadoCatalogo::Habilitado->value)
            ->whereHas('sede', fn (Builder $query) => $query
                ->where('estado_sed', EstadoCatalogo::Habilitado->value)
                ->when(
                    $porConvenio,
                    fn (Builder $sede) => $sede->whereKey($inscripcion->id_sede),
                    fn (Builder $sede) => $sede->where('tipo_sed', '!=', TipoSede::Convenio->value),
                ))
            ->whereHas('carrera', fn (Builder $query) => $query->where('estado_car', EstadoCatalogo::Habilitado->value))
            ->get()
            ->map(fn (ProcesoCarrera $oferta): array => [
                'sede' => (string) $oferta->id_sede,
                'nombreSede' => (string) $oferta->sede?->nombre_sed,
                'carrera' => (string) $oferta->id_carrera,
                'nombreCarrera' => (string) $oferta->carrera?->nombre_car,
            ]);

        $actual = ['sede' => (string) $inscripcion->id_sede, 'carrera' => (string) $inscripcion->id_carrera];

        $esModalidadActual = (int) $modalidad === (int) $inscripcion->id_modalidad_admision;

        if ($esModalidadActual && ! $ofertas->contains(fn (array $oferta): bool => $oferta['sede'] === $actual['sede'] && $oferta['carrera'] === $actual['carrera'])) {
            $ofertas->push([
                ...$actual,
                'nombreSede' => (string) $inscripcion->sede?->nombre_sed,
                'nombreCarrera' => (string) $inscripcion->carrera?->nombre_car,
            ]);
        }

        return $ofertas
            ->groupBy('sede')
            ->map(fn (Collection $grupo, string $sede): array => [
                'valor' => $sede,
                'nombre' => $grupo->first()['nombreSede'],
                'carreras' => $grupo
                    ->map(fn (array $oferta): array => ['valor' => $oferta['carrera'], 'nombre' => $oferta['nombreCarrera']])
                    ->sortBy('nombre')
                    ->values()
                    ->all(),
            ])
            ->sortBy('nombre')
            ->values()
            ->all();
    }

    /**
     * Turnos de cada sede (los que tienen aulas habilitadas de la sede en el proceso) con sus
     * cupos libres; incluye el turno actual en la sede actual.
     *
     * @return list<array{valor: string, sede: string, nombre: string, libres: int}>
     */
    public function turnos(Inscripcion $inscripcion): array
    {
        $turnos = ProcesoAula::query()
            ->with(['turno', 'aula'])
            ->withCount(['inscripciones as ocupados' => fn (Builder $query) => $query
                ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value)
                ->where('id_ins', '!=', $inscripcion->id_ins)])
            ->where('id_proceso', $inscripcion->id_proceso)
            ->where('estado_pau', EstadoCatalogo::Habilitado->value)
            ->whereHas('aula', fn (Builder $query) => $query->whereNotNull('id_sede')->where('estado_aul', EstadoCatalogo::Habilitado->value))
            ->get()
            ->groupBy(fn (ProcesoAula $aula): string => $aula->aula->id_sede.'|'.$aula->id_turno)
            ->map(fn (Collection $aulas): array => [
                'valor' => (string) $aulas->first()->id_turno,
                'sede' => (string) $aulas->first()->aula->id_sede,
                'nombre' => $aulas->first()->turno?->descripcionConHorario() ?? 'SIN TURNO',
                'libres' => (int) $aulas->sum(fn (ProcesoAula $aula): int => max(0, $aula->capacidad_pau - $aula->ocupados)),
            ]);

        $actual = $inscripcion->id_sede.'|'.$inscripcion->id_turno;

        if (! $turnos->has($actual) && $inscripcion->turno !== null) {
            $turnos->put($actual, [
                'valor' => (string) $inscripcion->id_turno,
                'sede' => (string) $inscripcion->id_sede,
                'nombre' => $inscripcion->turno->descripcionConHorario(),
                'libres' => 0,
            ]);
        }

        return $turnos->sortBy('nombre')->values()->all();
    }

    public function sedeValida(Inscripcion $inscripcion, int $modalidad, int $sede): bool
    {
        return collect($this->sedes($inscripcion, $modalidad))->contains('valor', (string) $sede);
    }

    public function carreraValida(Inscripcion $inscripcion, int $modalidad, int $sede, int $carrera): bool
    {
        $opcion = collect($this->sedes($inscripcion, $modalidad))->firstWhere('valor', (string) $sede);

        return $opcion !== null && collect($opcion['carreras'])->contains('valor', (string) $carrera);
    }

    public function turnoValido(Inscripcion $inscripcion, int $sede, int $turno): bool
    {
        return collect($this->turnos($inscripcion))->contains(fn (array $opcion): bool => $opcion['sede'] === (string) $sede && $opcion['valor'] === (string) $turno);
    }

    /**
     * Aplica el cambio y lo registra en el historial.
     *
     * @throws RuntimeException si no hay cambios o el nuevo turno no tiene aulas con cupo
     */
    public function aplicar(
        int $idInscripcion,
        int $anioEgreso,
        int $modalidad,
        int $sede,
        int $carrera,
        int $turno,
        string $motivo,
        ?int $pagoCarrera = null,
        ?int $pagoTurno = null,
    ): InscripcionCambio {
        return DB::transaction(function () use ($idInscripcion, $anioEgreso, $modalidad, $sede, $carrera, $turno, $motivo, $pagoCarrera, $pagoTurno): InscripcionCambio {
            $inscripcion = Inscripcion::query()->with(['modalidadAdmision', 'sede', 'carrera', 'turno', 'procesoAula.aula'])->lockForUpdate()->findOrFail($idInscripcion);
            $anioActual = $inscripcion->anio_graduacion_ins === null ? null : (int) $inscripcion->anio_graduacion_ins;

            if (! $this->esEditable($inscripcion)) {
                throw new RuntimeException('Solo se pueden editar inscripciones que no estén anuladas.');
            }

            $cambios = array_values(array_filter([
                $this->cambio('Año de egreso', $anioActual, $anioEgreso, $anioActual === null ? null : (string) $anioActual, fn (): string => (string) $anioEgreso),
                $this->cambio('Modalidad', $inscripcion->id_modalidad_admision, $modalidad, $inscripcion->modalidadAdmision?->nombre_mad, fn () => ModalidadAdmision::query()->find($modalidad)?->nombre_mad),
                $this->cambio('Sede', $inscripcion->id_sede, $sede, $inscripcion->sede?->nombre_sed, fn () => Sede::query()->find($sede)?->nombre_sed),
                $this->cambio('Carrera', $inscripcion->id_carrera, $carrera, $inscripcion->carrera?->nombre_car, fn () => Carrera::query()->find($carrera)?->nombre_car),
                $this->cambio('Turno', $inscripcion->id_turno, $turno, $inscripcion->turno?->nombre_tur, fn () => Turno::query()->find($turno)?->nombre_tur),
            ]));

            if ($cambios === []) {
                throw new RuntimeException('No hay cambios: el año de egreso, la modalidad, la sede, la carrera y el turno son los mismos.');
            }

            $carreraForzada = $inscripcion->id_carrera !== $carrera && $this->modalidadQuitaLaCarrera($inscripcion, $modalidad);

            if ($carreraForzada) {
                $cambios[] = ['campo' => 'Pago del cambio de carrera', 'antes' => null, 'despues' => 'Sin costo: la nueva modalidad no ofrece la carrera anterior'];
            }

            $cobros = array_filter([
                'carrera' => $inscripcion->id_carrera !== $carrera && ! $carreraForzada ? [UsoConceptoPago::CambioCarrera, $pagoCarrera] : null,
                'turno' => $inscripcion->id_turno !== $turno ? [UsoConceptoPago::CambioTurno, $pagoTurno] : null,
            ]);

            if ($pagoCarrera !== null && $pagoCarrera === $pagoTurno && count($cobros) === 2) {
                throw new RuntimeException('Use un pago distinto para el cambio de carrera y para el de turno.');
            }

            foreach ($cobros as [$uso, $pago]) {
                $cambios[] = $this->cobrarCambio($inscripcion, $uso, $pago);
            }

            $aulaAnterior = $inscripcion->procesoAula?->aula?->nombre_aul;
            $cambiaAula = $inscripcion->id_turno !== $turno || $inscripcion->id_sede !== $sede;

            $inscripcion->update([
                'anio_graduacion_ins' => $anioEgreso,
                'id_modalidad_admision' => $modalidad,
                'id_sede' => $sede,
                'id_carrera' => $carrera,
                'id_turno' => $turno,
            ]);

            if ($cambiaAula) {
                $inscripcion->update(['id_proceso_aula' => null]);

                try {
                    $aulaNueva = $this->asignador->asignarDisponible($inscripcion, $inscripcion->id_proceso, $turno);
                } catch (RuntimeException) {
                    throw new RuntimeException('El turno elegido no tiene aulas con cupo libre en la sede. Amplíe la capacidad o elija otro turno.');
                }

                $cambios[] = ['campo' => 'Aula', 'antes' => $aulaAnterior ?? 'Sin aula', 'despues' => $aulaNueva?->aula?->nombre_aul ?? 'Sin aula'];
            }

            return $inscripcion->cambios()->create(['cambios_ica' => $cambios, 'motivo_ica' => trim($motivo)]);
        });
    }

    /**
     * Si la inscripción pasa a otra modalidad que no ofrece su carrera actual en su sede
     * actual, el cambio de carrera es forzado y no se cobra.
     */
    public function modalidadQuitaLaCarrera(Inscripcion $inscripcion, int $modalidad): bool
    {
        return $modalidad !== (int) $inscripcion->id_modalidad_admision
            && ! $this->carreraValida($inscripcion, $modalidad, (int) $inscripcion->id_sede, (int) $inscripcion->id_carrera);
    }

    /**
     * Modalidades habilitadas en el proceso con condición de egreso (al convenio solo le
     * corresponde la de egresados), más la actual aunque ya no esté habilitada.
     *
     * @return EloquentCollection<int, ModalidadAdmision>
     */
    private function modalidadesDisponibles(Inscripcion $inscripcion): EloquentCollection
    {
        $inscripcion->loadMissing('modalidadAdmision');

        $modalidades = ModalidadAdmision::query()
            ->where('estado_mad', EstadoCatalogo::Habilitado->value)
            ->when(
                $inscripcion->esPorConvenio(),
                fn (Builder $query) => $query->where('condicion_egreso_mad', CondicionEgresoModalidad::Egresado->value),
                fn (Builder $query) => $query->whereNotNull('condicion_egreso_mad'),
            )
            ->whereHas('procesoModalidades', fn (Builder $query) => $query
                ->where('id_proceso', $inscripcion->id_proceso)
                ->where('estado_pmo', EstadoCatalogo::Habilitado->value))
            ->orderBy('id_mad')
            ->get();

        if ($inscripcion->modalidadAdmision !== null && ! $modalidades->contains('id_mad', $inscripcion->id_modalidad_admision)) {
            $modalidades->push($inscripcion->modalidadAdmision);
        }

        return $modalidades;
    }

    /**
     * Cobra un cambio con su regla vigente y un pago libre del postulante que alcance el monto.
     *
     * @return array{campo: string, antes: ?string, despues: ?string}
     */
    private function cobrarCambio(Inscripcion $inscripcion, UsoConceptoPago $uso, ?int $idPago): array
    {
        $nombre = mb_strtolower($uso->getNombre(), 'UTF-8');
        $regla = $this->reglaDeCambio($inscripcion, $uso);

        if ($regla === null) {
            throw new RuntimeException("El {$nombre} no está habilitado en estas fechas: no hay una regla de pago vigente para ese concepto.");
        }

        $monto = round((float) $regla->monto_total_rpa, 2);

        if ($monto <= 0) {
            return ['campo' => 'Pago del '.$nombre, 'antes' => null, 'despues' => 'Sin costo'];
        }

        if ($idPago === null) {
            throw new RuntimeException("Elija el pago del {$nombre}.");
        }

        $pago = ImportacionBancoDetalle::query()->lockForUpdate()->find($idPago);

        if ($pago === null || $pago->estado_ibd !== EstadoImportacionBancoDetalle::Pendiente || $pago->inscripcionPago()->exists()) {
            throw new RuntimeException("El pago elegido para el {$nombre} ya no está libre.");
        }

        if ((string) $pago->numero_documento_ibd !== (string) $inscripcion->persona?->numero_documento_per) {
            throw new RuntimeException("El pago del {$nombre} debe ser del DNI del postulante.");
        }

        if (round((float) $pago->monto_ibd, 2) < $monto) {
            throw new RuntimeException('El pago del '.$nombre.' es de S/ '.number_format((float) $pago->monto_ibd, 2).' y la regla pide S/ '.number_format($monto, 2).'.');
        }

        $obligacion = new InscripcionObligacionPago([
            'id_inscripcion' => $inscripcion->id_ins,
            'id_regla_pago' => $regla->id_rpa,
            'monto_total_iop' => $monto,
            'numero_cuotas_iop' => 1,
            'estado_iop' => EstadoObligacionPago::Pendiente->value,
        ]);
        $obligacion->monto_pagado_iop = 0;
        $obligacion->saldo_iop = $monto;
        $obligacion->save();

        try {
            $this->pagos->asociarDetalleAObligacion($obligacion, $pago);
        } catch (DomainException $excepcion) {
            throw new RuntimeException($excepcion->getMessage(), previous: $excepcion);
        }
        $operacion = $pago->numero_operacion_visible_ibd ?: $pago->numero_operacion_ibd;

        return ['campo' => 'Pago del '.$nombre, 'antes' => null, 'despues' => 'Op. '.$operacion.' · S/ '.number_format((float) $pago->monto_ibd, 2)];
    }

    /**
     * @param  callable(): ?string  $nombreNuevo
     * @return array{campo: string, antes: ?string, despues: ?string}|null
     */
    private function cambio(string $campo, ?int $actual, int $nuevo, ?string $nombreActual, callable $nombreNuevo): ?array
    {
        return $actual === $nuevo ? null : ['campo' => $campo, 'antes' => $nombreActual, 'despues' => $nombreNuevo()];
    }
}
