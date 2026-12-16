<?php

namespace App\Traits\InscripcionCrear;

use App\Enums\TipoLenguaMaternaPersona;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\Ubigeo;
use App\Services\ReniecService;
use App\Support\Inscripcion\DatosPersona;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Paso 1 del asistente de inscripción: datos personales del postulante y consulta a RENIEC.
 *
 * Lo usa el componente pages::inscripciones.inscripcion-crear, que declara
 * el estado (formularios y propiedades) sobre el que trabajan estos métodos.
 */
trait GestionaPasoPersonal
{
    public function updatedPersonaFormIdTipoDocumento(): void
    {
        if ($this->origenDatosPersona !== null) {
            $this->reiniciarFormularioPorCambioIdentidad(
                (string) $this->personaForm['id_tipo_documento'],
                (string) $this->personaForm['numero_documento'],
            );
        }

        $this->limpiarEstadoReniec();
    }

    public function updatedPersonaFormNumeroDocumento(string $valor): void
    {
        if ($this->esTipoDocumentoDniSeleccionado()) {
            $this->personaForm['numero_documento'] = preg_replace('/\D+/', '', $valor) ?? '';
        }

        if ($this->origenDatosPersona !== null) {
            $this->reiniciarFormularioPorCambioIdentidad(
                (string) $this->personaForm['id_tipo_documento'],
                (string) $this->personaForm['numero_documento'],
            );
        }

        $this->limpiarEstadoReniec();
    }

    public function updatedPersonaFormSoloUnApellido(bool $valor): void
    {
        if ($valor) {
            $this->personaForm['apellido_materno'] = '';
        }
    }

    public function updatedPersonaFormTieneApellidoCasada(bool $valor): void
    {
        if (! $valor) {
            $this->personaForm['apellido_casada'] = '';
        }
    }

    public function updatedPersonaFormDiscapacidad(bool $valor): void
    {
        if (! $valor) {
            $this->personaForm['id_tipo_discapacidad'] = '';
        }
    }

    public function updatedPersonaFormTipoLenguaMaterna(string $valor): void
    {
        if ($valor === TipoLenguaMaternaPersona::Nativa->value) {
            $this->personaForm['id_lengua_extranjera'] = '';
        }

        if ($valor === TipoLenguaMaternaPersona::Extranjera->value) {
            $this->personaForm['id_lengua_nativa'] = '';
        }

        if ($valor === TipoLenguaMaternaPersona::Castellano->value) {
            $this->personaForm['id_lengua_nativa'] = '';
            $this->personaForm['id_lengua_extranjera'] = '';
        }
    }

    public function esTipoDocumentoDni(): bool
    {
        return $this->esTipoDocumentoDniSeleccionado();
    }

    /**
     * Si se pueden traer los datos ya registrados del DNI (o de RENIEC) al formulario.
     */
    public function puedeBuscarDatosPersona(): bool
    {
        return true;
    }

    public function puedeConsultarReniec(): bool
    {
        return $this->esTipoDocumentoDniSeleccionado() && strlen($this->personaForm['numero_documento']) === 8;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return app(DatosPersona::class)->reglas($this->personaForm, $this->tipoDocumentoSeleccionado(), 'personaForm.');
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return app(DatosPersona::class)->mensajes('personaForm.');
    }

    public function guardarPasoPersonal(): void
    {
        if (! $this->validarInicioInscripcionDisponible()) {
            return;
        }

        if ($this->cambiaDocumentoDeInscripcion($this->personaForm)) {
            $this->addError('personaForm.numero_documento', 'La inscripción ya está registrada: para corregir el documento use «Corregir datos» en su detalle.');

            return;
        }

        $this->normalizarEstadoPersonaForm();
        $data = $this->validate();

        if ($this->pagoValidado && $this->inscripcionId === null
            && trim($data['personaForm']['numero_documento']) !== trim($this->pagoForm['numero_documento'])) {
            $this->addError('personaForm.numero_documento', 'El documento debe ser el mismo del pago validado ('.$this->pagoForm['numero_documento'].').');

            return;
        }

        try {
            DB::transaction(function () use ($data): void {
                $payload = app(DatosPersona::class)->atributos($data['personaForm']);

                $persona = Persona::query()->updateOrCreate(
                    [
                        'id_tipo_documento' => (int) $data['personaForm']['id_tipo_documento'],
                        'numero_documento_per' => trim($data['personaForm']['numero_documento']),
                    ],
                    $payload,
                );

                $this->personaId = $persona->id_per;
            });
        } catch (Throwable $throwable) {
            report($throwable);
            $this->dispatch('toast', message: 'No se pudo guardar la informacion personal.', type: 'error');

            return;
        }

        $this->pasoActual = 3;
        $this->dispatch('toast', message: 'Informacion personal guardada correctamente.', type: 'success');
    }

    /**
     * Al continuar una inscripción registrada, el documento no cambia aquí: cambiarlo crearía
     * otra persona y dejaría la foto con el documento anterior. Se corrige con CorreccionDatosPersonales.
     *
     * @param  array<string, mixed>  $formulario
     */
    private function cambiaDocumentoDeInscripcion(array $formulario): bool
    {
        if ($this->esModoPublico() || $this->inscripcionId === null) {
            return false;
        }

        $persona = Inscripcion::query()->find($this->inscripcionId)?->persona;

        return $persona !== null
            && ((int) $persona->id_tipo_documento !== (int) $formulario['id_tipo_documento']
                || (string) $persona->numero_documento_per !== trim((string) $formulario['numero_documento']));
    }

    /**
     * Si el DNI ya está registrado, carga sus datos para revisarlos en el paso 2.
     */
    private function autocompletarPersonaRegistrada(): void
    {
        $numeroDocumento = trim((string) $this->personaForm['numero_documento']);

        if ($numeroDocumento === '') {
            return;
        }

        $personas = Persona::query()->where('numero_documento_per', $numeroDocumento)->limit(2)->get();

        if ($personas->count() !== 1) {
            return;
        }

        $this->cargarPersonaDesdeSistema($personas->first());
        $this->reniecTipoMensaje = 'success';
        $this->reniecMensaje = 'Se cargaron los datos registrados con este documento. Revíselos y actualícelos si hace falta.';
    }

    public function buscarDatosPersona(): void
    {
        $tipoDocumento = $this->tipoDocumentoSeleccionado();

        if ($tipoDocumento === null) {
            $this->reniecTipoMensaje = 'warning';
            $this->reniecMensaje = 'Seleccione el tipo de documento antes de buscar datos.';

            return;
        }

        $numeroDocumento = trim((string) $this->personaForm['numero_documento']);

        if ($this->esTipoDocumentoDniSeleccionado()) {
            $numeroDocumento = preg_replace('/\D+/', '', $numeroDocumento) ?? '';
            $this->personaForm['numero_documento'] = $numeroDocumento;
        }

        if ($numeroDocumento === '') {
            $this->reniecTipoMensaje = 'warning';
            $this->reniecMensaje = 'Ingrese el número de documento antes de buscar datos.';

            return;
        }

        $persona = Persona::query()
            ->where('id_tipo_documento', (int) $this->personaForm['id_tipo_documento'])
            ->where('numero_documento_per', $numeroDocumento)
            ->first();

        if ($persona !== null) {
            $this->cargarPersonaDesdeSistema($persona);
            $this->reniecTipoMensaje = 'success';
            $this->reniecMensaje = 'Se encontraron datos registrados en el sistema. Puede revisarlos y actualizarlos si lo necesita.';

            return;
        }

        if (! $this->esTipoDocumentoDniSeleccionado()) {
            $this->reniecTipoMensaje = 'warning';
            $this->reniecMensaje = 'No se encontraron datos registrados. Complete el formulario manualmente.';

            return;
        }

        if (strlen($numeroDocumento) !== 8) {
            $this->reniecTipoMensaje = 'warning';
            $this->reniecMensaje = 'Ingrese un DNI válido de 8 dígitos para consultar RENIEC.';

            return;
        }

        $resultado = app(ReniecService::class)->consultar($numeroDocumento);

        if (! ($resultado['success'] ?? false)) {
            $this->reniecTipoMensaje = ($resultado['disponible'] ?? true) === false ? 'warning' : 'error';
            $this->reniecMensaje = (string) ($resultado['message'] ?? 'No se pudo consultar RENIEC.');

            return;
        }

        $data = $resultado['data'] ?? [];

        $this->cargarPersonaDesdeReniec($data, $numeroDocumento);

        $this->reniecTipoMensaje = 'success';
        $this->reniecMensaje = 'Datos recuperados desde RENIEC. Puede ajustarlos manualmente si lo necesita.';
    }

    private function esTipoDocumentoDniSeleccionado(): bool
    {
        $tipoDocumento = $this->tipoDocumentoSeleccionado();

        return $tipoDocumento !== null && $this->tipoDocumentoEsDni($tipoDocumento);
    }

    /**
     * Elige DNI como tipo de documento cuando todavía no hay uno y el número tiene 8 dígitos
     * (el número viene del pago validado). Con otra longitud, el tipo lo elige el usuario.
     */
    private function preseleccionarTipoDocumento(): void
    {
        if ($this->personaForm['id_tipo_documento'] !== '' || preg_match('/^\d{8}$/', (string) $this->personaForm['numero_documento']) !== 1) {
            return;
        }

        $dni = $this->tiposDocumento()->first(fn (TipoDocumento $tipo): bool => $this->tipoDocumentoEsDni($tipo));

        if ($dni !== null) {
            $this->personaForm['id_tipo_documento'] = (string) $dni->id_tdo;
        }
    }

    private function tipoDocumentoEsDni(TipoDocumento $tipoDocumento): bool
    {
        return app(DatosPersona::class)->esDni($tipoDocumento);
    }

    private function tipoDocumentoSeleccionado(): ?TipoDocumento
    {
        if ($this->personaForm['id_tipo_documento'] === '') {
            return null;
        }

        return $this->tiposDocumento()
            ->firstWhere('id_tdo', (int) $this->personaForm['id_tipo_documento']);
    }

    private function limpiarEstadoReniec(): void
    {
        $this->reniecMensaje = null;
        $this->reniecTipoMensaje = 'info';
    }

    private function cargarPersonaDesdeSistema(Persona $persona): void
    {
        $persona->loadMissing(['ubigeoNacimiento', 'ubigeoDomicilio']);

        $this->origenDatosPersona = 'sistema';
        $this->personaId = $persona->id_per;
        $this->personaForm = app(DatosPersona::class)->desdePersona($persona);
        $this->sincronizarEtiquetasUbigeo(
            $persona->ubigeoNacimiento,
            $persona->ubigeoDomicilio,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cargarPersonaDesdeReniec(array $data, string $numeroDocumento): void
    {
        $this->reiniciarFormularioPorCambioIdentidad(
            (string) $this->personaForm['id_tipo_documento'],
            $numeroDocumento,
        );

        $this->origenDatosPersona = 'reniec';
        $this->personaId = null;
        $this->personaForm['numero_documento'] = (string) ($data['numero'] ?? $numeroDocumento);
        $this->personaForm['nombres'] = (string) ($data['nombres'] ?? $this->personaForm['nombres']);
        $this->personaForm['apellido_paterno'] = (string) ($data['apellido_paterno'] ?? $this->personaForm['apellido_paterno']);

        if (! $this->personaForm['solo_un_apellido']) {
            $this->personaForm['apellido_materno'] = (string) ($data['apellido_materno'] ?? $this->personaForm['apellido_materno']);
        }
    }

    private function reiniciarFormularioPorCambioIdentidad(string $idTipoDocumento, string $numeroDocumento): void
    {
        $this->personaId = null;
        $this->origenDatosPersona = null;
        $this->personaForm = array_merge($this->formularioPersonaBase(), [
            'id_tipo_documento' => $idTipoDocumento,
            'numero_documento' => $numeroDocumento,
        ]);

        $this->sincronizarEtiquetasUbigeo(null, null);
    }

    private function sincronizarEtiquetasUbigeo(?Ubigeo $ubigeoNacimiento, ?Ubigeo $ubigeoDomicilio): void
    {
        $this->ubigeoNacimientoLabel = $this->formatearEtiquetaUbigeo($ubigeoNacimiento);
        $this->ubigeoDomicilioLabel = $this->formatearEtiquetaUbigeo($ubigeoDomicilio);

        $this->dispatch(
            'ui-select-search-filled',
            name: 'personaForm.id_ubigeo_nacimiento',
            value: $this->personaForm['id_ubigeo_nacimiento'],
            label: $this->ubigeoNacimientoLabel,
        );

        $this->dispatch(
            'ui-select-search-filled',
            name: 'personaForm.id_ubigeo_domicilio',
            value: $this->personaForm['id_ubigeo_domicilio'],
            label: $this->ubigeoDomicilioLabel,
        );
    }

    private function formatearEtiquetaUbigeo(?Ubigeo $ubigeo): string
    {
        if ($ubigeo === null) {
            return '';
        }

        return "{$ubigeo->id_ubi} | {$ubigeo->nombre_departamento_ubi} / {$ubigeo->nombre_provincia_ubi} / {$ubigeo->nombre_distrito_ubi}";
    }

    /**
     * @return array<string, mixed>
     */
    private function formularioPersonaBase(): array
    {
        return app(DatosPersona::class)->vacio();
    }

    private function normalizarEstadoPersonaForm(): void
    {
        $this->personaForm = app(DatosPersona::class)->normalizar($this->personaForm);
    }
}
