<?php

namespace App\Traits\InscripcionCrear;

use App\Enums\EstadoImportacionBancoDetalle;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoObligacionPago;
use App\Enums\EstadoValidacionPago;
use App\Models\ImportacionBancoDetalle;
use App\Models\Inscripcion;
use App\Models\InscripcionObligacionPago;
use App\Models\ProcesoConvenio;
use App\Models\ReglaPago;
use App\Models\Sede;
use App\Support\Inscripcion\DocumentoBeneficio;
use App\Support\InscripcionPagoManager;
use App\Support\ValidadorVigenciaInscripcion;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Paso 1 del asistente: validar el pago antes de inscribir, como en el
 * sistema anterior. Con DNI + N° de operación se buscan los pagos LIBRES del
 * postulante, se elige la modalidad de pago y se comprueba el mínimo. Los
 * pagos se asocian recién al guardar la postulación (paso 4).
 *
 * Las modalidades sin costo (S/ 0, como Parentesco UNU) no necesitan un pago: se elige
 * "Sin costo" y se ingresa el N° del documento; la obligación queda EXONERADA. Toda
 * modalidad que pide un documento (constancia o resolución) exige subirlo escaneado,
 * también en el portal, donde la inscripción queda en revisión hasta que el personal
 * verifica el original (si no, la anula).
 *
 * Los alumnos de un convenio con una municipalidad no pagan por su cuenta (paga la
 * municipalidad): el personal elige "Por convenio" y el convenio del proceso; se comprueba
 * que esté habilitado, en fechas y con cupo, y la sede queda fija en la municipalidad.
 *
 * Lo usa el componente pages::inscripciones.inscripcion-crear, que declara
 * el estado (formularios y propiedades) sobre el que trabajan estos métodos.
 */
trait GestionaPasoPago
{
    private function cargarPagoExistente(Inscripcion $inscripcion): void
    {
        $obligacion = $inscripcion->obligacionInscripcion();
        $convenio = $inscripcion->convenio();

        $this->pagoForm = array_merge($this->formularioPagoBase(), [
            'por_convenio' => $convenio !== null,
            'id_convenio' => (string) ($convenio?->id_pcv ?? ''),
            'requisitos_convenio' => $convenio !== null && ! $inscripcion->enRevision(),
            'id_regla_pago' => (string) ($obligacion?->id_regla_pago ?? ''),
            'numero_documento' => (string) ($inscripcion->persona?->numero_documento_per ?? ''),
            'numero_documento_beneficio' => (string) ($obligacion?->numero_documento_beneficio_iop ?? ''),
        ]);
        $this->pagoValidado = $this->tienePagoValidadoWizard;
    }

    public function updatedPagoFormNumeroDocumento(): void
    {
        $this->limpiarBusquedaPago();
    }

    public function updatedPagoFormIdReglaPago(): void
    {
        $this->pagoValidado = false;
        $this->documentoAutorizado = false;
    }

    public function updatedPagoFormDocumentoEnTramite(): void
    {
        $this->pagoValidado = false;
        $this->documentoAutorizado = false;
        $this->pagoForm['codigo_autorizacion'] = '';
    }

    public function documentoEnTramite(): bool
    {
        return filter_var($this->pagoForm['documento_en_tramite'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Se puede continuar sin el documento si la modalidad lo pide y el proceso tiene código.
     */
    public function puedeDocumentoEnTramite(?ReglaPago $reglaPago): bool
    {
        return $reglaPago?->documento_requerido_rpa !== null && (bool) $this->procesoPostulacionActivo()?->tieneCodigoAutorizacion();
    }

    /**
     * Límite de intentos del código; el portal lo restringe.
     */
    protected function permitirIntentoCodigo(): bool
    {
        return true;
    }

    /**
     * Cambia entre "Con pago" y "Sin costo". El documento cargado se descarta: una
     * resolución no sirve como constancia ni al revés.
     */
    public function updatedPagoFormSinPago(mixed $valor): void
    {
        $sinPago = filter_var($valor, FILTER_VALIDATE_BOOLEAN);

        $this->pagoForm['sin_pago'] = $sinPago;
        $this->dejarConvenio();
        $this->pagoForm['id_regla_pago'] = '';
        $this->pagoForm['numero_operacion'] = '';
        $this->pagoForm['numero_documento_beneficio'] = '';
        $this->descartarDocumentoBeneficio();
        $this->limpiarBusquedaPago();
        $this->ajustarSedeAlConvenio();

        $reglasSinCosto = $this->reglasSinCosto();

        if ($sinPago && $reglasSinCosto->count() === 1) {
            $this->pagoForm['id_regla_pago'] = (string) $reglasSinCosto->first()->id_rpa;
        }
    }

    /**
     * Elige "Por convenio" (solo el personal): no se buscan pagos ni documentos. Si el
     * proceso tiene un solo convenio, queda elegido.
     */
    public function updatedPagoFormPorConvenio(mixed $valor): void
    {
        $porConvenio = ! $this->esModoPublico() && filter_var($valor, FILTER_VALIDATE_BOOLEAN);

        $this->updatedPagoFormSinPago(false);
        $this->pagoForm['por_convenio'] = $porConvenio;

        $convenios = $this->conveniosDisponibles();

        if ($porConvenio && $convenios->count() === 1) {
            $this->pagoForm['id_convenio'] = (string) $convenios->first()->id_pcv;
        }

        $this->ajustarSedeAlConvenio();
    }

    public function updatedPagoFormIdConvenio(): void
    {
        $this->pagoValidado = false;
        $this->ajustarSedeAlConvenio();
    }

    public function updatedPagosSeleccionados(): void
    {
        $this->pagoValidado = false;
    }

    public function esPorConvenio(): bool
    {
        return ! $this->esModoPublico() && filter_var($this->pagoForm['por_convenio'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Convenios habilitados del proceso activo, para el personal (el portal no los muestra).
     *
     * @return EloquentCollection<int, ProcesoConvenio>
     */
    public function conveniosDisponibles(): EloquentCollection
    {
        $proceso = $this->procesoPostulacionActivo();

        if ($this->esModoPublico() || $proceso === null) {
            return new EloquentCollection;
        }

        return ProcesoConvenio::query()
            ->disponiblesEn($proceso)
            ->get()
            ->sortBy(fn (ProcesoConvenio $convenio): string => (string) $convenio->sede?->nombre_sed)
            ->values();
    }

    public function convenioSeleccionado(): ?ProcesoConvenio
    {
        $idConvenio = (string) ($this->pagoForm['id_convenio'] ?? '');

        if (! $this->esPorConvenio() || $idConvenio === '') {
            return null;
        }

        return $this->conveniosDisponibles()->first(fn (ProcesoConvenio $convenio): bool => (string) $convenio->id_pcv === $idConvenio);
    }

    /**
     * Por convenio, la sede es la municipalidad; al dejar el convenio se quita esa sede.
     */
    private function ajustarSedeAlConvenio(): void
    {
        $sedeConvenio = (string) ($this->convenioSeleccionado()?->id_sede ?? '');
        $sedeActual = (string) ($this->postulacionForm['id_sede'] ?? '');

        if ($sedeConvenio === $sedeActual) {
            return;
        }

        if ($sedeConvenio !== '' || ($sedeActual !== '' && (bool) Sede::query()->find((int) $sedeActual)?->esConvenio())) {
            $this->postulacionForm['id_sede'] = $sedeConvenio;
            $this->updatedPostulacionFormIdSede();
        }
    }

    private function dejarConvenio(): void
    {
        $this->pagoForm['por_convenio'] = false;
        $this->pagoForm['id_convenio'] = '';
        $this->pagoForm['requisitos_convenio'] = false;
    }

    /**
     * El alumno presentó los requisitos del convenio (certificado de estudios y constancia de morador).
     */
    public function cumpleRequisitosConvenio(): bool
    {
        return filter_var($this->pagoForm['requisitos_convenio'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Reglas vigentes del proceso activo. Las que dependen de la modalidad se
     * comprueban al guardar la postulación, cuando ya se conoce el año de egreso.
     */
    public function reglasPagoDisponibles(): EloquentCollection
    {
        $proceso = $this->procesoPostulacionActivo();

        if ($proceso === null) {
            return new EloquentCollection;
        }

        return ReglaPago::query()
            ->with(['conceptoPago', 'modalidadAdmision'])
            ->vigentes($proceso)
            ->deInscripcion()
            ->orderByDesc('monto_total_rpa')
            ->get();
    }

    /**
     * Modalidades que se validan con los pagos del postulante (monto mayor a 0).
     */
    public function reglasConPago(): EloquentCollection
    {
        return $this->reglasPagoDisponibles()->reject(fn (ReglaPago $regla): bool => $regla->esSinCosto())->values();
    }

    /**
     * Modalidades sin costo que piden un documento, como Parentesco UNU.
     */
    public function reglasSinCosto(): EloquentCollection
    {
        return $this->reglasPagoDisponibles()->filter(fn (ReglaPago $regla): bool => $regla->esExoneracion())->values();
    }

    public function esPagoSinCosto(): bool
    {
        return filter_var($this->pagoForm['sin_pago'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    public function reglaPagoSeleccionada(): ?ReglaPago
    {
        if ($this->pagoForm['id_regla_pago'] === '') {
            return null;
        }

        return ($this->esPagoSinCosto() ? $this->reglasSinCosto() : $this->reglasConPago())
            ->first(fn (ReglaPago $regla): bool => (string) $regla->id_rpa === (string) $this->pagoForm['id_regla_pago']);
    }

    /**
     * Si la modalidad pide un documento (constancia o resolución), se sube escaneado.
     */
    public function pideDocumentoEscaneado(?ReglaPago $reglaPago): bool
    {
        return $reglaPago?->documento_requerido_rpa !== null;
    }

    public function tieneDocumentoBeneficio(): bool
    {
        return app(DocumentoBeneficio::class)->existe($this->documentoBeneficio['ruta'] ?? null);
    }

    /**
     * Sube el documento escaneado del beneficio (constancia o resolución) en el paso 1.
     */
    public function guardarDocumentoBeneficio(?UploadedFile $archivo, DocumentoBeneficio $documentos): void
    {
        $this->autorizarSubidaDocumento();

        Validator::make(
            ['documentoBeneficio' => $archivo],
            DocumentoBeneficio::reglas('documentoBeneficio'),
            DocumentoBeneficio::mensajes('documentoBeneficio'),
        )->validate();

        $reglaPago = $this->reglaPagoSeleccionada();

        if ($reglaPago?->documento_requerido_rpa === null) {
            $this->addError('documentoBeneficio', 'Primero elija la modalidad de pago que pide el documento.');

            return;
        }

        $documentos->descartarTemporal($this->documentoBeneficio['ruta'] ?? null);
        $this->documentoBeneficio = [
            'ruta' => $documentos->guardarTemporal($archivo),
            'nombre' => Str::limit($archivo->getClientOriginalName(), 80),
        ];
        $this->pagoValidado = false;
        $this->dispatch('toast', message: Str::ucfirst((string) $reglaPago->nombreDocumento()).' escaneada cargada.', type: 'success');
    }

    /**
     * Quién puede subir el documento escaneado desde el asistente.
     */
    abstract protected function autorizarSubidaDocumento(): void;

    public function detallesPagoEncontrados(): EloquentCollection
    {
        if ($this->resultadoPagoDetalleIds === []) {
            return new EloquentCollection;
        }

        return ImportacionBancoDetalle::query()
            ->whereIn('id_ibd', $this->resultadoPagoDetalleIds)
            ->orderByDesc('fecha_pago_ibd')
            ->orderByDesc('id_ibd')
            ->get();
    }

    public function montoPagosSeleccionados(): float
    {
        return round((float) $this->detallesPagoEncontrados
            ->whereIn('id_ibd', $this->idsPagosSeleccionados())
            ->sum(fn (ImportacionBancoDetalle $detalle): float => (float) $detalle->monto_ibd), 2);
    }

    /**
     * Monto que deben sumar los pagos para inscribir con la regla elegida.
     */
    public function montoMinimoRegla(?ReglaPago $reglaPago): float
    {
        if ($reglaPago === null) {
            return 0;
        }

        $total = round((float) $reglaPago->monto_total_rpa, 2);

        if ($reglaPago->permite_cuotas_rpa && ! $reglaPago->requiere_pago_completo_rpa) {
            return min(round((float) $reglaPago->monto_minimo_primera_cuota_rpa, 2), $total);
        }

        return $total;
    }

    public function tienePagoValidadoWizard(): bool
    {
        if ($this->inscripcionId === null) {
            return false;
        }

        if ((bool) Inscripcion::query()->find($this->inscripcionId)?->esPorConvenio()) {
            return true;
        }

        return InscripcionObligacionPago::query()
            ->where('id_inscripcion', $this->inscripcionId)
            ->where(function ($query): void {
                $query->where('estado_iop', EstadoObligacionPago::Exonerado->value)
                    ->orWhereHas('pagos', fn ($pagos) => $pagos->where('estado_validacion_ipa', EstadoValidacionPago::Verificado->value));
            })
            ->exists();
    }

    public function buscarPagosPasoPago(InscripcionPagoManager $manager): void
    {
        $data = $this->validate([
            'pagoForm.numero_documento' => ['required', 'regex:/^\d{8,12}$/'],
            'pagoForm.numero_operacion' => ['required', 'string', 'max:30'],
        ], [
            'pagoForm.numero_documento.required' => 'Ingrese el DNI o CE del postulante.',
            'pagoForm.numero_documento.regex' => 'El documento debe tener entre 8 y 12 dígitos.',
            'pagoForm.numero_operacion.required' => 'Ingrese el número de operación del pago.',
        ]);

        $dni = trim($data['pagoForm']['numero_documento']);
        $pagoBuscado = $manager->buscarDetallesDisponibles($dni, trim($data['pagoForm']['numero_operacion']))->first();

        if ($pagoBuscado === null) {
            $this->limpiarBusquedaPago();
            $this->addError('busquedaPago', $this->esModoPublico()
                ? 'Revise el DNI y el número de operación de su voucher. Si pagó hoy, el pago puede tardar en aparecer; intente más tarde o acérquese al CEPRE-UNU.'
                : 'Revise el DNI y el número de operación del voucher. El pago debe estar cargado desde el TXT del banco o registrado en Pagos, y no debe estar usado en otra inscripción.');

            return;
        }

        $this->resultadoPagoDetalleIds = $manager->buscarDetallesDisponibles($dni)
            ->pluck('id_ibd')
            ->map(fn (int|string $id): int => (int) $id)
            ->all();
        $this->pagosSeleccionados = [$pagoBuscado->id_ibd => true];
        $this->busquedaPagoRealizada = true;
        $this->pagoValidado = false;
        unset($this->detallesPagoEncontrados, $this->montoPagosSeleccionados);
    }

    public function confirmarPasoPago(): void
    {
        $contextoProceso = $this->refrescarContextoProcesoPostulacion();

        if (! $contextoProceso['disponible']) {
            $this->dispatch('toast', message: $contextoProceso['mensaje'], type: 'warning');

            return;
        }

        if ($this->esPorConvenio()) {
            $this->confirmarPagoPorConvenio();

            return;
        }

        if ($this->esPagoSinCosto()) {
            $this->confirmarPagoSinCosto();

            return;
        }

        $this->validate(
            ['pagoForm.id_regla_pago' => ['required']],
            ['pagoForm.id_regla_pago.required' => 'Seleccione la modalidad de pago.'],
        );

        $reglaPago = $this->reglaPagoSeleccionada();

        if ($reglaPago === null) {
            $this->addError('pagoForm.id_regla_pago', 'La modalidad de pago no está vigente para el proceso activo.');

            return;
        }

        if ($this->idsPagosSeleccionados() === []) {
            $this->addError('pagosSeleccionados', 'Marque al menos un pago del postulante.');

            return;
        }

        if (! $this->documentoBeneficioCompleto($reglaPago)) {
            return;
        }

        unset($this->montoPagosSeleccionados);
        $minimo = $this->montoMinimoRegla($reglaPago);

        if ($this->montoPagosSeleccionados < $minimo) {
            $this->addError(
                'pagosSeleccionados',
                'Los pagos marcados suman S/ '.number_format($this->montoPagosSeleccionados, 2)
                .' y '.($reglaPago->conceptoPago?->nombre_cpg ?? 'la modalidad de pago').' exige al menos S/ '.number_format($minimo, 2).'.',
            );

            return;
        }

        $this->pagoConfirmado('Pago validado. Continúe con los datos del postulante.');
    }

    /**
     * Exonerado (S/ 0): basta el DNI, la modalidad sin costo y su documento.
     */
    private function confirmarPagoSinCosto(): void
    {
        $this->validate([
            'pagoForm.numero_documento' => ['required', 'regex:/^\d{8,12}$/'],
            'pagoForm.id_regla_pago' => ['required'],
        ], [
            'pagoForm.numero_documento.required' => 'Ingrese el DNI o CE del postulante.',
            'pagoForm.numero_documento.regex' => 'El documento debe tener entre 8 y 12 dígitos.',
            'pagoForm.id_regla_pago.required' => 'Seleccione la modalidad sin costo.',
        ]);

        $reglaPago = $this->reglaPagoSeleccionada();

        if ($reglaPago === null) {
            $this->addError('pagoForm.id_regla_pago', 'La modalidad sin costo no está vigente para el proceso activo.');

            return;
        }

        if (! $this->documentoBeneficioCompleto($reglaPago)) {
            return;
        }

        $this->pagoConfirmado('Exoneración validada. Continúe con los datos del postulante.');
    }

    /**
     * Por convenio: basta el DNI y un convenio habilitado, en fechas y con cupo.
     */
    private function confirmarPagoPorConvenio(): void
    {
        $this->validate([
            'pagoForm.numero_documento' => ['required', 'regex:/^\d{8,12}$/'],
            'pagoForm.id_convenio' => ['required'],
        ], [
            'pagoForm.numero_documento.required' => 'Ingrese el DNI o CE del postulante.',
            'pagoForm.numero_documento.regex' => 'El documento debe tener entre 8 y 12 dígitos.',
            'pagoForm.id_convenio.required' => 'Seleccione el convenio de la municipalidad.',
        ]);

        $convenio = $this->convenioSeleccionado();

        if ($convenio === null) {
            $this->addError('pagoForm.id_convenio', 'El convenio no está habilitado en el proceso activo.');

            return;
        }

        if (($motivo = $convenio->motivoNoDisponible($this->inscripcionId)) !== null) {
            $this->addError('pagoForm.id_convenio', $motivo);

            return;
        }

        $this->ajustarSedeAlConvenio();
        $this->pagoConfirmado('Convenio validado. Continúe con los datos del postulante.');
    }

    /**
     * Si la modalidad pide documento: su N°, que la constancia no sea de otro postulante y,
     * en el asistente del personal, el documento escaneado.
     */
    private function documentoBeneficioCompleto(ReglaPago $reglaPago): bool
    {
        $documento = $reglaPago->documento_requerido_rpa;

        if ($documento === null) {
            return true;
        }

        if ($this->documentoEnTramite()) {
            return $this->autorizarDocumentoEnTramite($reglaPago);
        }

        if (blank($this->pagoForm['numero_documento_beneficio'])) {
            $this->addError('pagoForm.numero_documento_beneficio', "Ingrese el {$documento}.");

            return false;
        }

        if (($mensaje = $this->constanciaDeOtroPostulante($reglaPago)) !== null) {
            $this->addError('pagoForm.numero_documento_beneficio', $mensaje);

            return false;
        }

        if ($this->pideDocumentoEscaneado($reglaPago) && ! $this->tieneDocumentoBeneficio()) {
            $this->addError('documentoBeneficio', 'Suba la '.$reglaPago->nombreDocumento().' escaneada (PDF, JPG o PNG).');

            return false;
        }

        return true;
    }

    /**
     * Documento aún no emitido: el responsable de la matrícula escribe el código del proceso.
     * El código no se guarda; la inscripción quedará en revisión hasta validar el documento.
     */
    private function autorizarDocumentoEnTramite(ReglaPago $reglaPago): bool
    {
        $proceso = $this->procesoPostulacionActivo();
        $codigo = (string) ($this->pagoForm['codigo_autorizacion'] ?? '');
        $this->pagoForm['codigo_autorizacion'] = '';

        if (! $this->puedeDocumentoEnTramite($reglaPago)) {
            $this->addError('pagoForm.codigo_autorizacion', 'El proceso no tiene código de autorización: ingrese el '.$reglaPago->documento_requerido_rpa.'.');

            return false;
        }

        if (! $this->permitirIntentoCodigo()) {
            $this->addError('pagoForm.codigo_autorizacion', 'Demasiados intentos. Espere un minuto e intente de nuevo.');

            return false;
        }

        if (blank($codigo) || ! $proceso->codigoAutorizacionValido($codigo)) {
            $this->documentoAutorizado = false;
            $this->addError('pagoForm.codigo_autorizacion', 'El código de autorización no es correcto. Lo da el responsable de la matrícula.');

            return false;
        }

        $this->documentoAutorizado = true;
        $this->pagoForm['numero_documento_beneficio'] = '';

        return true;
    }

    /**
     * La constancia de parentesco es personal: si otro postulante ya la usó, se rechaza.
     */
    private function constanciaDeOtroPostulante(ReglaPago $reglaPago): ?string
    {
        if ($reglaPago->documento_requerido_rpa !== DocumentoBeneficio::CONSTANCIA) {
            return null;
        }

        $numero = mb_strtoupper(trim((string) $this->pagoForm['numero_documento_beneficio']), 'UTF-8');
        $usada = app(DocumentoBeneficio::class)->constanciaUsadaPorOtro($numero, preg_replace('/\D+/', '', (string) $this->pagoForm['numero_documento']));

        if ($usada === null) {
            return null;
        }

        return $this->esModoPublico()
            ? 'Esa constancia ya está registrada para otro postulante. Acérquese al personal administrativo del CEPRE-UNU.'
            : "La constancia {$numero} ya se usó en la inscripción {$usada->codigo_ins} de otro postulante.";
    }

    private function pagoConfirmado(string $mensaje): void
    {
        $this->resetErrorBag();
        $this->pagoValidado = true;

        if ($this->personaId === null) {
            $this->personaForm['numero_documento'] = trim($this->pagoForm['numero_documento']);
            $this->preseleccionarTipoDocumento();

            if ($this->puedeBuscarDatosPersona()) {
                $this->autocompletarPersonaRegistrada();
            }
        }

        $this->pasoActual = 2;
        $this->dispatch('toast', message: $mensaje, type: 'success');
    }

    /**
     * Ids de los pagos marcados para esta inscripción.
     *
     * @return list<int>
     */
    private function idsPagosSeleccionados(): array
    {
        $marcados = array_map('intval', array_keys(array_filter($this->pagosSeleccionados)));

        return array_values(array_intersect($marcados, array_map('intval', $this->resultadoPagoDetalleIds)));
    }

    /**
     * Crea la obligación de la inscripción y le asocia los pagos marcados en el paso 1
     * (o la deja EXONERADA si la modalidad es sin costo), con el documento del beneficio.
     * Se llama dentro de la transacción que guarda la postulación.
     */
    private function registrarPagosDeInscripcion(Inscripcion $inscripcion): void
    {
        if ($this->esPorConvenio()) {
            $this->registrarInscripcionPorConvenio($inscripcion);

            return;
        }

        if ($inscripcion->sede()->first()?->esConvenio()) {
            throw new RuntimeException('La sede es de un convenio: para inscribir en ella, elija "Por convenio" en el paso 1.');
        }

        $sinCosto = $this->esPagoSinCosto();
        $ids = $this->idsPagosSeleccionados();

        if (! $this->pagoValidado || (! $sinCosto && $ids === [])) {
            return;
        }

        $reglaPago = app(ValidadorVigenciaInscripcion::class)
            ->reglaPagoVigente((int) $this->pagoForm['id_regla_pago'], $inscripcion);

        if ($sinCosto !== $reglaPago->esSinCosto()) {
            throw new RuntimeException('La modalidad de pago ya no corresponde. Vuelva a validar el pago.');
        }

        $this->verificarDocumentoBeneficio($reglaPago);

        // Sin el documento emitido, la inscripción espera en revisión aunque el pago alcance.
        if ($reglaPago->documento_requerido_rpa !== null && $this->documentoPendienteAutorizado()) {
            $inscripcion->update(['requiere_revision_ins' => true]);
        }

        $obligacion = InscripcionObligacionPago::query()->firstOrNew([
            'id_inscripcion' => $inscripcion->id_ins,
            'id_regla_pago' => $reglaPago->id_rpa,
        ]);

        if (! $obligacion->exists) {
            $montoTotal = round((float) $reglaPago->monto_total_rpa, 2);
            $obligacion->monto_total_iop = $montoTotal;
            $obligacion->monto_pagado_iop = 0;
            $obligacion->saldo_iop = $montoTotal;
            $obligacion->numero_cuotas_iop = max(1, (int) $reglaPago->numero_maximo_cuotas_rpa);
            $obligacion->estado_iop = EstadoObligacionPago::Pendiente;
        }

        $obligacion->numero_documento_beneficio_iop = $this->nullableUpper($this->pagoForm['numero_documento_beneficio']);
        $obligacion->save();

        if ($sinCosto) {
            app(InscripcionPagoManager::class)->exonerar($obligacion);
        } else {
            $this->asociarPagosMarcados($obligacion, $reglaPago, $ids);
        }

        if ($this->pideDocumentoEscaneado($reglaPago) && ! $this->documentoPendienteAutorizado()) {
            app(DocumentoBeneficio::class)->adjuntarTemporal($obligacion, $this->documentoBeneficio['ruta'] ?? null);
        }
    }

    /**
     * Sin obligaciones de pago: paga la municipalidad. El cupo se vuelve a comprobar con
     * el convenio bloqueado, para que dos registros a la vez no lo pasen. La inscripción
     * nueva queda APTA si el alumno presentó los requisitos del convenio; si no, NO APTA y
     * en revisión hasta que el personal los verifique y apruebe la revisión.
     */
    private function registrarInscripcionPorConvenio(Inscripcion $inscripcion): void
    {
        $seleccionado = $this->convenioSeleccionado();

        if (! $this->pagoValidado || $seleccionado === null) {
            throw new RuntimeException('El convenio ya no está habilitado. Vuelva al paso 1 y elija el convenio.');
        }

        $convenio = ProcesoConvenio::query()->with('sede')->lockForUpdate()->findOrFail($seleccionado->id_pcv);

        if ((int) $convenio->id_sede !== (int) $inscripcion->id_sede || (int) $convenio->id_proceso !== (int) $inscripcion->id_proceso) {
            throw new RuntimeException('La sede de la postulación no es la del convenio. Vuelva al paso 1 y elija el convenio.');
        }

        if (($motivo = $convenio->motivoNoDisponible($inscripcion->id_ins)) !== null) {
            throw new RuntimeException($motivo);
        }

        if ($this->inscripcionId === null) {
            $inscripcion->update($this->cumpleRequisitosConvenio()
                ? ['estado_ins' => EstadoInscripcion::Activo->value, 'requiere_revision_ins' => false]
                : ['estado_ins' => EstadoInscripcion::Pendiente->value, 'requiere_revision_ins' => true]);
        }
    }

    private function documentoPendienteAutorizado(): bool
    {
        return $this->documentoEnTramite() && $this->documentoAutorizado;
    }

    /**
     * @param  list<int>  $ids
     */
    private function asociarPagosMarcados(InscripcionObligacionPago $obligacion, ReglaPago $reglaPago, array $ids): void
    {
        $detalles = ImportacionBancoDetalle::query()
            ->whereIn('id_ibd', $ids)
            ->where('estado_ibd', EstadoImportacionBancoDetalle::Pendiente->value)
            ->whereDoesntHave('inscripcionPago')
            ->orderBy('fecha_pago_ibd')
            ->get();

        if ($detalles->count() !== count($ids)) {
            throw new RuntimeException('Uno de los pagos marcados ya fue usado en otra inscripción. Vuelva a validar el pago.');
        }

        if (round((float) $detalles->sum('monto_ibd'), 2) < $this->montoMinimoRegla($reglaPago)) {
            throw new RuntimeException('Los pagos marcados no alcanzan el mínimo de la modalidad de pago. Vuelva a validar el pago.');
        }

        app(InscripcionPagoManager::class)->asociarDetalles($obligacion, $detalles);
    }

    /**
     * Repite al registrar los controles del documento del paso 1.
     */
    private function verificarDocumentoBeneficio(ReglaPago $reglaPago): void
    {
        if ($reglaPago->documento_requerido_rpa === null || $this->documentoPendienteAutorizado()) {
            return;
        }

        if (blank($this->pagoForm['numero_documento_beneficio'])) {
            throw new RuntimeException("Falta el {$reglaPago->documento_requerido_rpa}. Vuelva a validar el pago.");
        }

        if (($mensaje = $this->constanciaDeOtroPostulante($reglaPago)) !== null) {
            throw new RuntimeException($mensaje);
        }

        if ($this->pideDocumentoEscaneado($reglaPago) && ! $this->tieneDocumentoBeneficio()) {
            throw new RuntimeException('Falta la '.$reglaPago->nombreDocumento().' escaneada. Vuelva al paso 1 y súbala.');
        }
    }

    private function descartarDocumentoBeneficio(): void
    {
        app(DocumentoBeneficio::class)->descartarTemporal($this->documentoBeneficio['ruta'] ?? null);
        $this->documentoBeneficio = null;
    }

    public function descripcionReglaPago(ReglaPago $reglaPago): string
    {
        $partes = [
            $reglaPago->conceptoPago?->nombre_cpg ?? 'REGLA DE PAGO',
            'S/ '.number_format((float) $reglaPago->monto_total_rpa, 2),
        ];

        if ($reglaPago->modalidadAdmision !== null) {
            $partes[] = 'solo '.$reglaPago->modalidadAdmision->nombre_mad;
        }

        return implode(' | ', $partes);
    }

    /**
     * Resumen de la postulación: carrera, sede, modalidad y turno.
     */
    public function descripcionPostulacion(?Inscripcion $inscripcion): string
    {
        if ($inscripcion === null) {
            return 'SIN POSTULACION';
        }

        return implode(' | ', [
            $inscripcion->carrera?->nombre_car ?? 'SIN CARRERA',
            $inscripcion->sede?->nombre_sed ?? 'SIN SEDE',
            $inscripcion->modalidadAdmision?->nombre_mad ?? 'SIN MODALIDAD',
            $inscripcion->turno?->nombre_tur ?? 'SIN TURNO',
        ]);
    }

    /**
     * @return array{sin_pago:bool,por_convenio:bool,id_convenio:string,requisitos_convenio:bool,documento_en_tramite:bool,codigo_autorizacion:string,id_regla_pago:string,numero_documento:string,numero_operacion:string,numero_documento_beneficio:string}
     */
    private function formularioPagoBase(): array
    {
        return [
            'sin_pago' => false,
            'por_convenio' => false,
            'id_convenio' => '',
            'requisitos_convenio' => false,
            'documento_en_tramite' => false,
            'codigo_autorizacion' => '',
            'id_regla_pago' => '',
            'numero_documento' => '',
            'numero_operacion' => '',
            'numero_documento_beneficio' => '',
        ];
    }

    private function limpiarBusquedaPago(): void
    {
        $this->resultadoPagoDetalleIds = [];
        $this->pagosSeleccionados = [];
        $this->busquedaPagoRealizada = false;
        $this->pagoValidado = false;
        $this->documentoAutorizado = false;
        unset($this->detallesPagoEncontrados, $this->montoPagosSeleccionados);
    }
}
