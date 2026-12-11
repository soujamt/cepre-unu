<?php

use App\Enums\EstadoImportacionBancoDetalle;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoObligacionPago;
use App\Models\Accion;
use App\Models\Aula;
use App\Models\Colegio;
use App\Models\EstadoCivil;
use App\Models\FotoPostulante;
use App\Models\IdentidadEtnica;
use App\Models\ImportacionBancoDetalle;
use App\Models\Inscripcion;
use App\Models\InscripcionObligacionPago;
use App\Models\LenguaNativa;
use App\Models\ModalidadAdmision;
use App\Models\Nacionalidad;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\ProcesoCarrera;
use App\Models\ReglaPago;
use App\Models\Rol;
use App\Models\TipoColegio;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Ubigeo;
use App\Models\Usuario;
use Carbon\Carbon;
use Database\Seeders\CarreraSeeder;
use Database\Seeders\ColegioSeeder;
use Database\Seeders\ConceptoPagoSeeder;
use Database\Seeders\ConfiguracionAcademicaInicialSeeder;
use Database\Seeders\EstadoCivilSeeder;
use Database\Seeders\IdentidadEtnicaSeeder;
use Database\Seeders\LenguaExtranjeraSeeder;
use Database\Seeders\LenguaNativaSeeder;
use Database\Seeders\ModalidadAdmisionSeeder;
use Database\Seeders\NacionalidadSeeder;
use Database\Seeders\PaisSeeder;
use Database\Seeders\SedeSeeder;
use Database\Seeders\TipoColegioSeeder;
use Database\Seeders\TipoDiscapacidadSeeder;
use Database\Seeders\TipoDocumentoSeeder;
use Database\Seeders\TurnoSeeder;
use Database\Seeders\UbigeoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;
use Tests\Support\AsistentePrueba;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach ([
        TurnoSeeder::class, ConceptoPagoSeeder::class, TipoDocumentoSeeder::class, TipoDiscapacidadSeeder::class,
        TipoColegioSeeder::class, EstadoCivilSeeder::class, PaisSeeder::class, NacionalidadSeeder::class,
        UbigeoSeeder::class, IdentidadEtnicaSeeder::class, LenguaNativaSeeder::class, LenguaExtranjeraSeeder::class,
        ColegioSeeder::class, SedeSeeder::class, CarreraSeeder::class, ModalidadAdmisionSeeder::class,
        ConfiguracionAcademicaInicialSeeder::class,
    ] as $seeder) {
        Artisan::call('db:seed', ['--class' => $seeder, '--no-interaction' => true]);
    }

    Carbon::setTestNow('2026-04-15 10:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function personaDelPortal(string $documento): Persona
{
    $ubigeo = Ubigeo::query()->firstOrFail();

    return Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->where('longitud_minima_tdo', 8)->where('longitud_maxima_tdo', 8)->value('id_tdo'),
        'numero_documento_per' => $documento,
        'solo_un_apellido_per' => false,
        'apellido_paterno_per' => 'DELGADO',
        'apellido_materno_per' => 'HUAMANI',
        'nombres_per' => 'ROXANA',
        'fecha_nacimiento_per' => '2007-02-03',
        'sexo_per' => 'FEMENINO',
        'id_estado_civil' => EstadoCivil::query()->value('id_eci'),
        'id_pais_nacimiento' => Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'),
        'id_nacionalidad' => Nacionalidad::query()->value('id_nac'),
        'id_ubigeo_nacimiento' => $ubigeo->id_ubi,
        'id_ubigeo_domicilio' => $ubigeo->id_ubi,
        'direccion_per' => 'JR LOCAL 123',
        'celular_per' => '999111222',
        'correo_electronico_per' => "{$documento}@test.com",
        'nombre_apoderado_per' => 'MARIA HUAMANI',
        'celular_apoderado_per' => '988777666',
        'discapacidad_per' => false,
        'tipo_lengua_materna_per' => 'NATIVA',
        'id_identidad_etnica' => IdentidadEtnica::query()->value('id_iet'),
        'id_lengua_nativa' => LenguaNativa::query()->value('id_lna'),
        'estado_per' => 'HABILITADO',
    ]);
}

function pagoLibreDelPortal(string $documento, float $monto, string $operacion): ImportacionBancoDetalle
{
    return ImportacionBancoDetalle::query()->create([
        'origen_ibd' => 'MANUAL',
        'numero_documento_ibd' => $documento,
        'numero_operacion_raw_ibd' => $operacion,
        'numero_operacion_visible_ibd' => $operacion,
        'numero_operacion_ibd' => $operacion,
        'fecha_pago_ibd' => '2026-04-14',
        'monto_ibd' => $monto,
        'ubicacion_ibd' => 'RECAUDACIÓN BBVA N° 13248',
        'estado_ibd' => EstadoImportacionBancoDetalle::Pendiente,
    ]);
}

function reglaCuotasDelPortal(): ReglaPago
{
    return ReglaPago::query()->whereHas('conceptoPago', fn ($query) => $query->where('codigo_cpg', 'INS_CUO'))->firstOrFail();
}

function validarPagoEnPortal(string $documento, string $operacion): AsistentePrueba
{
    return AsistentePrueba::portal(test())
        ->set('pagoForm.numero_documento', $documento)
        ->set('pagoForm.numero_operacion', $operacion)
        ->call('buscarPagosPasoPago')
        ->set('pagoForm.id_regla_pago', (string) reglaCuotasDelPortal()->id_rpa)
        ->call('confirmarPasoPago');
}

function completarPortalHastaRegistrar(AsistentePrueba $componente, Persona $persona): AsistentePrueba
{
    return completarPortalDesdeGeneral($componente
        ->set('personaForm.id_tipo_documento', (string) $persona->id_tipo_documento)
        ->call('buscarDatosPersona')
        ->call('irPaso', 3));
}

/**
 * Pasos 3 y 4 del portal: colegio y postulación, hasta registrar la inscripción.
 */
function completarPortalDesdeGeneral(AsistentePrueba $componente): AsistentePrueba
{
    $procesoCarrera = ProcesoCarrera::query()
        ->whereHas('proceso', fn ($query) => $query->where('codigo_pro', '2026_1'))
        ->orderBy('id_pca')
        ->firstOrFail();
    $turno = Turno::query()->where('codigo_tur', 'MAN')->firstOrFail();
    $aula = Aula::query()->create(['id_sede' => $procesoCarrera->id_sede, 'nombre_aul' => 'AULA 101', 'lugar_aul' => 'UAP', 'piso_aul' => 'PISO 1', 'orden_aul' => 1, 'estado_aul' => 'HABILITADO']);
    ProcesoAula::query()->create([
        'id_proceso' => $procesoCarrera->id_proceso,
        'id_turno' => $turno->id_tur,
        'id_aula' => $aula->id_aul,
        'capacidad_pau' => 40,
        'estado_pau' => 'HABILITADO',
    ]);

    return $componente
        ->set('generalForm.anio_graduacion', '2025')
        ->set('generalForm.id_pais_colegio', (string) Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'))
        ->set('generalForm.id_tipo_colegio', (string) TipoColegio::query()->value('id_tco'))
        ->set('generalForm.id_colegio', Colegio::query()->value('id_col'))
        ->call('guardarPasoGeneral')
        ->set('postulacionForm.id_sede', (string) $procesoCarrera->id_sede)
        ->set('postulacionForm.id_carrera', (string) $procesoCarrera->id_carrera)
        ->set('postulacionForm.id_turno', (string) $turno->id_tur)
        ->set('confirmacionDatos', true)
        ->call('guardarPasoPostulacion');
}

/**
 * Paso 2 escrito por el postulante, sin traer datos registrados.
 */
function llenarDatosPersonalesPortal(AsistentePrueba $componente): AsistentePrueba
{
    $ubigeo = Ubigeo::query()->firstOrFail();

    return $componente->set([
        'personaForm.apellido_paterno' => 'CHANG',
        'personaForm.apellido_materno' => 'MERA',
        'personaForm.nombres' => 'JACKIE FRANK',
        'personaForm.fecha_nacimiento' => '2008-05-10',
        'personaForm.sexo' => 'MASCULINO',
        'personaForm.id_estado_civil' => (string) EstadoCivil::query()->value('id_eci'),
        'personaForm.id_pais_nacimiento' => (string) Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'),
        'personaForm.id_nacionalidad' => (string) Nacionalidad::query()->value('id_nac'),
        'personaForm.id_ubigeo_nacimiento' => (string) $ubigeo->id_ubi,
        'personaForm.id_ubigeo_domicilio' => (string) $ubigeo->id_ubi,
        'personaForm.direccion' => 'JR LOCAL 456',
        'personaForm.celular' => '987654321',
        'personaForm.correo_electronico' => 'jackie@test.com',
        'personaForm.nombre_apoderado' => 'JACKIE CHANG',
        'personaForm.celular_apoderado' => '976543210',
        'personaForm.tipo_lengua_materna' => 'CASTELLANO',
        'personaForm.id_identidad_etnica' => (string) IdentidadEtnica::query()->value('id_iet'),
    ])->call('guardarPasoPersonal');
}

function reglaParentescoDelPortal(): ReglaPago
{
    return ReglaPago::query()->whereHas('conceptoPago', fn ($query) => $query->where('codigo_cpg', 'PAR_UNU'))->firstOrFail();
}

test('the portal pages are public', function () {
    $this->get(route('publico.portal'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('publico/portal'));
    $this->followingRedirects()->get(route('publico.inscripcion'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('publico/inscripcion')
        ->where('asistente.paso', 1)
        ->where('asistente.modoPublico', true));
    $this->get(route('publico.consulta'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('publico/consulta'));
});

test('a postulante enrolls online and the inscripcion waits for review', function () {
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 300, '41676');

    $componente = validarPagoEnPortal('46027897', '41676')
        ->assertHasNoErrors()
        ->assertSet('pasoActual', 2)
        ->assertSet('personaForm.numero_documento', '46027897')
        ->assertSet('personaId', $persona->id_per);

    $registrada = completarPortalHastaRegistrar($componente, $persona)
        ->assertHasNoErrors()
        ->vista()['registrada'];

    expect($registrada['estado'])->toBe('EN REVISIÓN')
        ->and($registrada['documentos']['ficha'])->not->toBeNull()
        ->and($registrada['documentos']['carnet'] ?? null)->toBeNull()
        ->and($registrada['aula'])->toBe('AULA 101');

    $inscripcion = Inscripcion::query()->sole();

    expect($inscripcion->estado_ins)->toBe(EstadoInscripcion::Pendiente)
        ->and($inscripcion->origen_ins)->toBe('PORTAL')
        ->and($inscripcion->enRevision())->toBeTrue()
        ->and($inscripcion->id_persona)->toBe($persona->id_per);
});

test('the portal does not let the postulante upload a photo', function () {
    personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 300, '41676');

    $componente = validarPagoEnPortal('46027897', '41676');

    expect($componente->vista()['foto']['puedeCambiar'])->toBeFalse();

    $componente->intentarCambiar('fotoPostulante', UploadedFile::fake()->image('foto.jpg'))->assertForbidden();

    expect(FotoPostulante::query()->count())->toBe(0);
});

test('the wizard state cannot be changed from the browser', function (string $propiedad, mixed $valor) {
    $componente = AsistentePrueba::portal(test());

    $componente->intentarCambiar($propiedad, $valor)->assertForbidden();

    $componente->assertSet('pasoActual', 1)->assertSet('pagoValidado', false)->assertSet('personaId', null);
})->with([
    'paso' => ['pasoActual', 4],
    'pago validado' => ['pagoValidado', true],
    'persona' => ['personaId', 1],
    'pagos encontrados' => ['resultadoPagoDetalleIds', [1]],
]);

test('a payment of another dni cannot be marked', function () {
    pagoLibreDelPortal('46027897', 10, '41676');
    $ajeno = pagoLibreDelPortal('70000001', 500, '50000');

    AsistentePrueba::portal(test())
        ->set('pagoForm.numero_documento', '46027897')
        ->set('pagoForm.numero_operacion', '41676')
        ->call('buscarPagosPasoPago')
        ->set('pagosSeleccionados', [$ajeno->id_ibd => true])
        ->set('pagoForm.id_regla_pago', (string) reglaCuotasDelPortal()->id_rpa)
        ->call('confirmarPasoPago')
        ->assertHasErrors('pagosSeleccionados')
        ->assertSet('pagoValidado', false);
});

test('after validating the payment the dni stays the one that paid', function () {
    personaDelPortal('70000001');
    pagoLibreDelPortal('46027897', 300, '41676');

    validarPagoEnPortal('46027897', '41676')
        ->set('personaForm.numero_documento', '70000001')
        ->assertSet('personaForm.numero_documento', '46027897')
        ->call('buscarDatosPersona')
        ->assertSet('personaId', null);
});

test('a postulante already enrolled in the process cannot enroll again online', function () {
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 300, '41676');
    completarPortalHastaRegistrar(validarPagoEnPortal('46027897', '41676'), $persona);
    pagoLibreDelPortal('46027897', 300, '41677');

    $segunda = validarPagoEnPortal('46027897', '41677')
        ->set('personaForm.id_tipo_documento', (string) $persona->id_tipo_documento)
        ->call('buscarDatosPersona')
        ->call('irPaso', 3)
        ->set('generalForm.anio_graduacion', '2025')
        ->set('generalForm.id_pais_colegio', (string) Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'))
        ->set('generalForm.id_tipo_colegio', (string) TipoColegio::query()->value('id_tco'))
        ->set('generalForm.id_colegio', Colegio::query()->value('id_col'))
        ->call('guardarPasoGeneral')
        ->set('confirmacionDatos', true)
        ->call('guardarPasoPostulacion')
        ->assertHasErrors('confirmacionDatos');

    $segunda->call('confirmarGuardadoDuplicado')->assertForbidden();

    expect(Inscripcion::query()->count())->toBe(1);
});

test('the online lookup shows the aula with dni and operation number', function () {
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 300, '41676');
    completarPortalHastaRegistrar(validarPagoEnPortal('46027897', '41676'), $persona);

    $this->postJson(route('publico.consulta.buscar'), ['documento' => '46027897', 'operacion' => '00041676'])
        ->assertOk()
        ->assertJsonPath('codigo', Inscripcion::query()->sole()->codigo_ins)
        ->assertJsonPath('estado', 'EN REVISIÓN')
        ->assertJsonPath('aula.nombre', 'AULA 101')
        ->assertJsonPath('enlaces.carnet', null)
        ->assertJsonPath('enlaces.ficha', fn (string $ficha): bool => str_contains($ficha, 'signature='));

    $this->postJson(route('publico.consulta.buscar'), ['documento' => '46027897', 'operacion' => '99999'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['operacion' => 'No encontramos una inscripción con ese documento y número de operación.']);
});

test('the online lookup tells the applicant when the payment exists but the inscription is missing', function () {
    pagoLibreDelPortal('46027897', 300, '41676');

    $this->postJson(route('publico.consulta.buscar'), ['documento' => '46027897', 'operacion' => '41676'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['pago_sin_inscripcion'])
        ->assertJsonMissingValidationErrors(['operacion']);
});

test('the online lookup validates the document and the operation number', function () {
    $this->postJson(route('publico.consulta.buscar'), ['documento' => '123', 'operacion' => 'ABC'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'documento' => 'El documento debe tener entre 8 y 12 dígitos.',
            'operacion' => 'El número de operación solo tiene dígitos.',
        ]);
});

test('the online lookup allows eight searches per minute from the same ip', function () {
    for ($intento = 0; $intento < 8; $intento++) {
        $this->postJson(route('publico.consulta.buscar'), ['documento' => '46027897', 'operacion' => '99999'])
            ->assertJsonValidationErrors(['operacion' => 'No encontramos una inscripción con ese documento y número de operación.']);
    }

    $this->postJson(route('publico.consulta.buscar'), ['documento' => '46027897', 'operacion' => '99999'])
        ->assertJsonValidationErrors(['operacion' => 'Demasiados intentos. Espere un minuto e intente de nuevo.']);
});

test('public documents only open with a valid signed link', function () {
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 300, '41676');
    completarPortalHastaRegistrar(validarPagoEnPortal('46027897', '41676'), $persona);
    $codigo = encode(Inscripcion::query()->sole()->id_ins);

    $this->get(URL::temporarySignedRoute('publico.ficha', now()->addMinutes(5), ['inscripcion' => $codigo]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->get(route('publico.ficha', $codigo))->assertForbidden();
    $this->get(route('publico.carnet', $codigo))->assertForbidden();
});

function personalQueRevisa(array $claves): Usuario
{
    $usuario = Usuario::factory()->create();
    $rol = Rol::query()->create(['nombre_rol' => 'ROL '.Str::upper(Str::random(8)), 'descripcion_rol' => 'Pruebas', 'estado_rol' => 'HABILITADO']);
    $usuario->roles()->attach($rol->id_rol);

    foreach ($claves as $clave) {
        $accion = Accion::query()->where('clave_accion', Str::afterLast($clave, '_'))->firstOrFail();
        $permiso = Permiso::query()->firstOrCreate(
            ['clave_permiso' => Str::beforeLast($clave, '_')],
            ['nombre_permiso' => $clave, 'estado_permiso' => 'HABILITADO'],
        );
        $permisoAccion = PermisoAccion::query()->updateOrCreate(
            ['id_permiso' => $permiso->id_permiso, 'id_accion' => $accion->id_acc],
            ['clave_peracc' => $clave, 'estado_peracc' => 'HABILITADO', 'eliminado_en' => null],
        );
        $rol->permisoAcciones()->syncWithoutDetaching([$permisoAccion->id_peracc]);
    }

    return $usuario;
}

test('staff approves an online inscripcion and it stays NO APTO while the payment does not cover the total', function () {
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 300, '41676');
    completarPortalHastaRegistrar(validarPagoEnPortal('46027897', '41676'), $persona);
    $inscripcion = Inscripcion::query()->sole();
    $usuario = personalQueRevisa(['inscripcion_indice', 'inscripcion_estado']);

    $this->actingAs($usuario);

    $this->get(route('inscripciones.index', ['proceso' => 'todos']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('totalEnRevision', 1));

    $this->post(route('inscripciones.aprobar', encode($inscripcion->id_ins)))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => "Inscripción {$inscripcion->codigo_ins} aprobada."]);

    $inscripcion->refresh();

    expect($inscripcion->estado_ins)->toBe(EstadoInscripcion::Pendiente)
        ->and($inscripcion->enRevision())->toBeFalse()
        ->and($inscripcion->id_usuario_revisor)->toBe($usuario->id_usu);
});

test('the portal home tells exonerated postulantes to go to the administrative staff', function () {
    $this->get(route('publico.portal'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('publico/portal')
            ->where('exoneraciones', [['concepto' => 'PARENTESCO UNU', 'documento' => 'constancia']]));
});

test('the portal home shows no exoneration when none is in force', function () {
    ReglaPago::query()->whereHas('conceptoPago', fn ($query) => $query->where('codigo_cpg', 'PAR_UNU'))->update(['estado_rpa' => 'DESHABILITADO']);

    $this->get(route('publico.portal'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('exoneraciones', []));
});

test('a modality without cost cannot be validated with a payment in the portal', function () {
    pagoLibreDelPortal('46027897', 0, '452');

    $portal = AsistentePrueba::portal(test());

    expect(collect($portal->vista()['pago']['reglas'])->pluck('valor'))->not->toContain((string) reglaParentescoDelPortal()->id_rpa);

    $portal->set('pagoForm.numero_documento', '46027897')
        ->set('pagoForm.numero_operacion', '452')
        ->call('buscarPagosPasoPago')
        ->set('pagoForm.id_regla_pago', (string) reglaParentescoDelPortal()->id_rpa)
        ->set('pagoForm.numero_documento_beneficio', '020-2026')
        ->call('confirmarPasoPago')
        ->assertHasErrors('pagoForm.id_regla_pago')
        ->assertSet('pagoValidado', false);
});

test('an exonerated postulante registers online with the scanned constancia and stays in review until staff verifies it', function () {
    Storage::fake('local');

    $componente = AsistentePrueba::portal(test())
        ->set('pagoForm.sin_pago', true)
        ->assertSet('pagoForm.id_regla_pago', (string) reglaParentescoDelPortal()->id_rpa)
        ->set('pagoForm.numero_documento', '46027890')
        ->set('pagoForm.numero_documento_beneficio', '020-2026')
        ->call('confirmarPasoPago')
        ->assertHasErrors('documentoBeneficio')
        ->assertSet('pasoActual', 1)
        ->set('documentoBeneficio', UploadedFile::fake()->create('constancia.pdf', 600, 'application/pdf'))
        ->assertHasNoErrors()
        ->call('confirmarPasoPago')
        ->assertHasNoErrors()
        ->assertSet('pasoActual', 2)
        ->assertSet('documentoPagado', '46027890')
        ->assertSet('personaForm.numero_documento', '46027890');

    expect($componente->vista()['puedeBuscarDatos'])->toBeFalse();

    llenarDatosPersonalesPortal($componente)->assertHasNoErrors()->assertSet('pasoActual', 3);
    completarPortalDesdeGeneral($componente);

    $inscripcion = Inscripcion::query()->sole();
    $obligacion = $inscripcion->obligacionesPago()->sole();

    expect($inscripcion->enRevision())->toBeTrue()
        ->and($inscripcion->estado_ins)->toBe(EstadoInscripcion::Pendiente)
        ->and($obligacion->estado_iop)->toBe(EstadoObligacionPago::Exonerado)
        ->and($obligacion->numero_documento_beneficio_iop)->toBe('020-2026')
        ->and($obligacion->archivo_documento_beneficio_iop)->toBe("beneficios/2026-I/{$inscripcion->codigo_ins}-{$obligacion->id_iop}.pdf")
        ->and($componente->vista()['registrada']['documento'])->toBe('constancia');

    Storage::disk('local')->assertExists($obligacion->archivo_documento_beneficio_iop);

    $this->actingAs(personalQueRevisa(['inscripcion_indice', 'inscripcion_estado']));

    $this->post(route('inscripciones.aprobar', encode($inscripcion->id_ins)))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => "Inscripción {$inscripcion->codigo_ins} aprobada."]);

    expect($inscripcion->refresh()->estado_ins)->toBe(EstadoInscripcion::Activo);
});

test('the portal does not look up personal data for exonerated postulantes', function () {
    Storage::fake('local');

    AsistentePrueba::portal(test())
        ->set('pagoForm.sin_pago', true)
        ->set('pagoForm.numero_documento', '46027892')
        ->set('pagoForm.numero_documento_beneficio', '022-2026')
        ->set('documentoBeneficio', UploadedFile::fake()->create('constancia.pdf', 600, 'application/pdf'))
        ->call('confirmarPasoPago')
        ->assertSet('pasoActual', 2)
        ->call('buscarDatosPersona')
        ->assertSet('reniecMensaje', 'En la inscripción sin costo escriba sus datos: la búsqueda no está disponible.')
        ->assertSet('personaForm.nombres', '');
});

test('an exonerated postulante whose dni is already registered is sent to the administrative staff', function () {
    personaDelPortal('46027897');

    AsistentePrueba::portal(test())
        ->set('pagoForm.sin_pago', true)
        ->set('pagoForm.numero_documento', '46027897')
        ->set('pagoForm.numero_documento_beneficio', '020-2026')
        ->call('confirmarPasoPago')
        ->assertSet('pagoValidado', false)
        ->assertSet('pasoActual', 1)
        ->assertDontSee('DELGADO')
        ->respuesta()
        ->assertSessionHasErrors(['pagoForm.numero_documento' => 'Su DNI ya está registrado en el CEPRE-UNU. Para inscribirse sin costo, acérquese al personal administrativo con su constancia original.']);
});

test('the portal does not reveal which inscripcion already used a constancia', function () {
    $hermano = personaDelPortal('46027898');
    $procesoCarrera = ProcesoCarrera::query()->orderBy('id_pca')->firstOrFail();
    $previa = Inscripcion::query()->create([
        'codigo_ins' => 'PREVIA-0002',
        'id_persona' => $hermano->id_per,
        'id_proceso' => $procesoCarrera->id_proceso,
        'id_sede' => $procesoCarrera->id_sede,
        'id_modalidad_admision' => ModalidadAdmision::query()->where('codigo_mad', 'ORD')->value('id_mad'),
        'id_carrera' => $procesoCarrera->id_carrera,
        'id_turno' => Turno::query()->where('codigo_tur', 'MAN')->value('id_tur'),
        'fecha_inscripcion_ins' => now(),
        'estado_ins' => EstadoInscripcion::Activo->value,
    ]);
    (new InscripcionObligacionPago([
        'id_inscripcion' => $previa->id_ins,
        'id_regla_pago' => reglaParentescoDelPortal()->id_rpa,
        'monto_total_iop' => 0,
        'numero_cuotas_iop' => 1,
        'numero_documento_beneficio_iop' => '020-2026',
        'estado_iop' => EstadoObligacionPago::Exonerado->value,
    ]))->forceFill(['monto_pagado_iop' => 0, 'saldo_iop' => 0])->save();

    AsistentePrueba::portal(test())
        ->set('pagoForm.sin_pago', true)
        ->set('pagoForm.numero_documento', '46027891')
        ->set('pagoForm.numero_documento_beneficio', '020-2026')
        ->call('confirmarPasoPago')
        ->assertSet('pagoValidado', false)
        ->respuesta()
        ->assertSessionHasErrors(['pagoForm.numero_documento_beneficio' => 'Esa constancia ya está registrada para otro postulante. Acérquese al personal administrativo del CEPRE-UNU.']);
});

test('an online scholarship without its resolution continues with the responsible code', function () {
    Proceso::query()->where('codigo_pro', '2026_1')->update(['codigo_autorizacion_pro' => Hash::make('BECA2026')]);
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 50, '5050');
    $beca = ReglaPago::query()->whereHas('conceptoPago', fn ($query) => $query->where('codigo_cpg', 'BECA_ACA'))->firstOrFail();

    $componente = AsistentePrueba::portal(test())
        ->set('pagoForm.numero_documento', '46027897')
        ->set('pagoForm.numero_operacion', '5050')
        ->call('buscarPagosPasoPago')
        ->set('pagoForm.id_regla_pago', (string) $beca->id_rpa)
        ->set('pagoForm.documento_en_tramite', true)
        ->set('pagoForm.codigo_autorizacion', 'BECA2026')
        ->call('confirmarPasoPago')
        ->assertHasNoErrors()
        ->assertSet('pasoActual', 2);

    completarPortalHastaRegistrar($componente, $persona);
    $obligacion = Inscripcion::query()->sole()->obligacionesPago()->sole();

    expect(Inscripcion::query()->sole()->enRevision())->toBeTrue()
        ->and($obligacion->numero_documento_beneficio_iop)->toBeNull()
        ->and($obligacion->archivo_documento_beneficio_iop)->toBeNull();
});

test('an online scholarship uploads its scanned resolution before continuing', function () {
    Storage::fake('local');
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 50, '5050');
    $beca = ReglaPago::query()->whereHas('conceptoPago', fn ($query) => $query->where('codigo_cpg', 'BECA_ACA'))->firstOrFail();

    $componente = AsistentePrueba::portal(test())
        ->set('pagoForm.numero_documento', '46027897')
        ->set('pagoForm.numero_operacion', '5050')
        ->call('buscarPagosPasoPago')
        ->set('pagoForm.id_regla_pago', (string) $beca->id_rpa)
        ->set('pagoForm.numero_documento_beneficio', 'RES-0457-2026')
        ->call('confirmarPasoPago')
        ->assertHasErrors('documentoBeneficio')
        ->set('documentoBeneficio', UploadedFile::fake()->create('resolucion.jpg', 800, 'image/jpeg'))
        ->call('confirmarPasoPago')
        ->assertHasNoErrors()
        ->assertSet('pasoActual', 2);

    completarPortalHastaRegistrar($componente, $persona);
    $inscripcion = Inscripcion::query()->sole();
    $obligacion = $inscripcion->obligacionesPago()->sole();

    expect($inscripcion->enRevision())->toBeTrue()
        ->and($obligacion->archivo_documento_beneficio_iop)->toBe("beneficios/2026-I/{$inscripcion->codigo_ins}-{$obligacion->id_iop}.jpg");

    Storage::disk('local')->assertExists($obligacion->archivo_documento_beneficio_iop);
});

test('users without estado permiso cannot approve online inscripciones', function () {
    $persona = personaDelPortal('46027897');
    pagoLibreDelPortal('46027897', 300, '41676');
    completarPortalHastaRegistrar(validarPagoEnPortal('46027897', '41676'), $persona);
    $inscripcion = Inscripcion::query()->sole();

    $this->actingAs(personalQueRevisa(['inscripcion_indice']));

    $this->post(route('inscripciones.aprobar', encode($inscripcion->id_ins)))->assertForbidden();

    expect($inscripcion->refresh()->enRevision())->toBeTrue();
});

test('the portal chooses DNI as the document type when the paid document has eight digits', function () {
    pagoLibreDelPortal('46027897', 300, '41676');

    $dni = TipoDocumento::query()->where('codigo_tdo', '1')->value('id_tdo');

    validarPagoEnPortal('46027897', '41676')
        ->assertSet('pasoActual', 2)
        ->assertSet('personaForm.numero_documento', '46027897')
        ->assertSet('personaForm.id_tipo_documento', (string) $dni);
});
