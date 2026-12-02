<?php

namespace App\Support\Inscripcion;

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\DocumentoInscripcionController;
use App\Models\FotoPostulante;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Support\InscripcionPagoManager;
use App\Traits\InscripcionCrear\GestionaAsistenteInscripcion;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Inscripción en línea del postulante, sin iniciar sesión. Usa el mismo asistente del
 * personal, pero todo se ata al DNI del pago validado, no se sube foto, no se permite
 * una segunda inscripción en el proceso y la inscripción queda en revisión.
 *
 * El exonerado (Parentesco UNU) se inscribe con "Sin costo" y sube su constancia: como
 * ningún pago respalda su DNI, no se traen datos registrados ni de RENIEC y no se tocan
 * los de una persona ya registrada (la atiende el personal). El personal verifica la
 * constancia original al revisar; si no se verifica, la inscripción se anula.
 */
class AsistentePortal extends AsistenteInscripcion
{
    use GestionaAsistenteInscripcion {
        buscarPagosPasoPago as protected buscarPagosAsistente;
        confirmarPasoPago as protected confirmarPagoAsistente;
        updatedPagoFormSinPago as protected cambiarTipoPagoAsistente;
        guardarPasoPersonal as protected guardarPersonalAsistente;
        buscarDatosPersona as protected buscarDatosPersonaAsistente;
        guardarPasoGeneral as protected guardarGeneralAsistente;
        guardarPasoPostulacion as protected guardarPostulacionAsistente;
        cancelarYReiniciarWizard as protected reiniciarAsistente;
    }

    private const INTENTOS_POR_MINUTO = 8;

    private const MENSAJE_DNI_REGISTRADO = 'Su DNI ya está registrado en el CEPRE-UNU. Para inscribirse sin costo, acérquese al personal administrativo con su constancia original.';

    /**
     * DNI con el que se encontró el pago; el resto del asistente queda atado a él.
     */
    public string $documentoPagado = '';

    public ?int $inscripcionRegistradaId = null;

    /**
     * El postulante no confirma duplicados: no puede tener dos inscripciones en el proceso.
     *
     * @return list<string>
     */
    public function accionesPermitidas(): array
    {
        return array_values(array_diff(parent::accionesPermitidas(), ['confirmarGuardadoDuplicado', 'cancelarDuplicadoPostulacion']));
    }

    public function esModoPublico(): bool
    {
        return true;
    }

    public function volverListado(): void
    {
        $this->redirect(route('publico.portal'));
    }

    public function buscarPagosPasoPago(InscripcionPagoManager $manager): void
    {
        if (! $this->permitirIntento('pago')) {
            $this->addError('pagoForm.numero_operacion', 'Demasiados intentos. Espere un minuto e intente de nuevo.');

            return;
        }

        $this->buscarPagosAsistente($manager);

        $this->documentoPagado = $this->busquedaPagoRealizada
            ? (preg_replace('/\D+/', '', (string) $this->pagoForm['numero_documento']) ?? '')
            : '';
    }

    public function confirmarPasoPago(): void
    {
        if ($this->esPagoSinCosto()) {
            $this->confirmarSinCosto();

            return;
        }

        if (! $this->busquedaPagoRealizada || $this->documentoPagado === '') {
            $this->addError('pagoForm.numero_operacion', 'Primero verifique su pago.');

            return;
        }

        $this->pagoForm['numero_documento'] = $this->documentoPagado;
        $this->confirmarPagoAsistente();

        if ($this->pagoValidado) {
            $this->personaForm['numero_documento'] = $this->documentoPagado;
        }
    }

    /**
     * Exonerado: el DNI que valida aquí queda fijo para el resto del asistente.
     */
    private function confirmarSinCosto(): void
    {
        if (! $this->permitirIntento('pago')) {
            $this->addError('pagoForm.numero_documento_beneficio', 'Demasiados intentos. Espere un minuto e intente de nuevo.');

            return;
        }

        $documento = preg_replace('/\D+/', '', (string) $this->pagoForm['numero_documento']) ?? '';

        if ($this->dniDeOtraPersonaRegistrada($documento)) {
            $this->addError('pagoForm.numero_documento', self::MENSAJE_DNI_REGISTRADO);

            return;
        }

        $this->pagoForm['numero_documento'] = $documento;
        $this->confirmarPagoAsistente();
        $this->documentoPagado = $this->pagoValidado ? $documento : '';

        if ($this->pagoValidado) {
            $this->personaForm['numero_documento'] = $documento;
        }
    }

    public function updatedPagoFormSinPago(mixed $valor): void
    {
        $this->cambiarTipoPagoAsistente($valor);
        $this->documentoPagado = '';
    }

    protected function permitirIntentoCodigo(): bool
    {
        return $this->permitirIntento('codigo');
    }

    /**
     * Sin un pago que respalde el DNI no se muestran datos registrados ni de RENIEC.
     */
    public function puedeBuscarDatosPersona(): bool
    {
        return ! $this->esPagoSinCosto();
    }

    public function updatedPersonaFormNumeroDocumento(string $valor): void
    {
        $this->personaForm['numero_documento'] = $this->documentoPagado;
    }

    public function buscarDatosPersona(): void
    {
        if (! $this->pagoValidado || ! $this->permitirIntento('datos')) {
            return;
        }

        if (! $this->puedeBuscarDatosPersona()) {
            $this->reniecTipoMensaje = 'warning';
            $this->reniecMensaje = 'En la inscripción sin costo escriba sus datos: la búsqueda no está disponible.';

            return;
        }

        $this->personaForm['numero_documento'] = $this->documentoPagado;
        $this->buscarDatosPersonaAsistente();
    }

    public function guardarPasoPersonal(): void
    {
        if (! $this->pagoValidado) {
            return;
        }

        if ($this->esPagoSinCosto() && $this->dniDeOtraPersonaRegistrada($this->documentoPagado)) {
            $this->addError('personaForm.numero_documento', self::MENSAJE_DNI_REGISTRADO);

            return;
        }

        $this->personaForm['numero_documento'] = $this->documentoPagado;
        $this->pagoForm['numero_documento'] = $this->documentoPagado;
        $this->guardarPersonalAsistente();
    }

    public function guardarPasoGeneral(): void
    {
        if (! $this->pagoValidado || $this->personaId === null) {
            return;
        }

        $this->guardarGeneralAsistente();
    }

    public function guardarPasoPostulacion(): void
    {
        if (! $this->pagoValidado || $this->personaId === null) {
            return;
        }

        $proceso = $this->procesoPostulacionActivo();
        $existente = $proceso === null ? null : Inscripcion::query()
            ->where('id_persona', $this->personaId)
            ->where('id_proceso', $proceso->id_pro)
            ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value)
            ->first();

        if ($existente !== null) {
            $this->addError('confirmacionDatos', "Ya tiene una inscripción en este proceso (código {$existente->codigo_ins}). Consulte su inscripción o acérquese al CEPRE-UNU.");

            return;
        }

        $this->guardarPostulacionAsistente();
    }

    public function cancelarYReiniciarWizard(): void
    {
        $this->documentoPagado = '';
        $this->inscripcionRegistradaId = null;
        $this->reiniciarAsistente();
    }

    /**
     * Las fotos las sube solo el personal.
     */
    public function puedeCambiarFoto(): bool
    {
        return false;
    }

    public function fuenteFotoPostulante(FotoPostulante $foto): string
    {
        return (string) $foto->comoDataUri();
    }

    /**
     * Datos del portal: la inscripción registrada y los enlaces firmados a sus documentos.
     *
     * @return array<string, mixed>
     */
    public function vista(): array
    {
        $inscripcion = $this->inscripcionRegistradaId === null
            ? null
            : Inscripcion::query()->with(['proceso', 'sede', 'carrera', 'turno', 'procesoAula.aula'])->find($this->inscripcionRegistradaId);

        $documento = $inscripcion?->obligacionesPago()->with('reglaPago')->get()
            ->first(fn ($obligacion): bool => $obligacion->reglaPago?->documento_requerido_rpa !== null)
            ?->reglaPago?->nombreDocumento();

        return [
            ...parent::vista(),
            'registrada' => $inscripcion === null ? null : [
                'codigo' => $inscripcion->codigo_ins,
                'estado' => $inscripcion->enRevision() ? 'EN REVISIÓN' : $inscripcion->estado_ins->getNombre(),
                'proceso' => $inscripcion->proceso?->nombre_pro,
                'sede' => $inscripcion->sede?->nombre_sed,
                'carrera' => $inscripcion->carrera?->nombre_car,
                'turno' => $inscripcion->turno?->nombre_tur,
                'aula' => $inscripcion->procesoAula?->aula?->nombre_aul,
                'documentos' => DocumentoInscripcionController::enlacesPublicos($inscripcion),
                'documento' => $documento,
            ],
        ];
    }

    protected function autorizarSubidaFoto(): void
    {
        abort(403);
    }

    /**
     * El postulante sube su constancia o resolución escaneada, con un límite de intentos.
     */
    protected function autorizarSubidaDocumento(): void
    {
        if (! $this->permitirIntento('documento')) {
            throw ValidationException::withMessages(['documentoBeneficio' => 'Demasiados intentos. Espere un minuto e intente de nuevo.']);
        }
    }

    /**
     * @return array{origen_ins: string, requiere_revision_ins: bool}
     */
    protected function atributosInscripcionNueva(): array
    {
        return ['origen_ins' => 'PORTAL', 'requiere_revision_ins' => true];
    }

    protected function despuesDeRegistrar(?Inscripcion $inscripcion): void
    {
        $this->inscripcionRegistradaId = $inscripcion?->id_ins;
    }

    /**
     * Persona ya registrada con ese DNI que no es la que este asistente creó.
     */
    private function dniDeOtraPersonaRegistrada(string $documento): bool
    {
        return $documento !== '' && Persona::query()
            ->where('numero_documento_per', $documento)
            ->when($this->personaId !== null, fn ($query) => $query->whereKeyNot($this->personaId))
            ->exists();
    }

    private function permitirIntento(string $accion): bool
    {
        $clave = "portal-{$accion}:".request()->ip();

        if (RateLimiter::tooManyAttempts($clave, self::INTENTOS_POR_MINUTO)) {
            return false;
        }

        RateLimiter::hit($clave, 60);

        return true;
    }
}
