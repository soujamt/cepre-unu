<?php

use App\Enums\EstadoImportacionBancoDetalle;
use App\Models\Accion;
use App\Models\Aula;
use App\Models\Carrera;
use App\Models\ConceptoPago;
use App\Models\EstadoCivil;
use App\Models\FotoPostulante;
use App\Models\ImportacionBancoDetalle;
use App\Models\Inscripcion;
use App\Models\InscripcionObligacionPago;
use App\Models\InscripcionPago;
use App\Models\ModalidadAdmision;
use App\Models\Nacionalidad;
use App\Models\Pais;
use App\Models\Parametro;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\ReglaPago;
use App\Models\Rol;
use App\Models\Sede;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Ubigeo;
use App\Models\Usuario;
use App\Support\Drive\SincronizadorDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

const URL_DRIVE = 'https://script.google.com/macros/s/prueba/exec';

beforeEach(function () {
    config(['services.drive.url' => URL_DRIVE, 'services.drive.token' => 'clave-secreta']);
});

function otorgarPermisosDrive(Usuario $usuario, array $claves): void
{
    $rol = Rol::query()->create(['nombre_rol' => 'ROL '.Str::upper(Str::random(10)), 'descripcion_rol' => 'Rol de pruebas', 'estado_rol' => 'HABILITADO']);
    $usuario->roles()->attach($rol->id_rol);

    foreach ($claves as $clave) {
        $accionClave = Accion::query()->pluck('clave_accion')
            ->sortByDesc(fn (string $accion): int => mb_strlen($accion, 'UTF-8'))
            ->first(fn (string $accion): bool => str_ends_with($clave, "_{$accion}"));
        $permisoClave = Str::beforeLast($clave, "_{$accionClave}");
        $permiso = Permiso::query()->firstOrCreate(['clave_permiso' => $permisoClave], ['nombre_permiso' => Str::upper($permisoClave), 'estado_permiso' => 'HABILITADO']);
        $accion = Accion::query()->where('clave_accion', $accionClave)->firstOrFail();
        $permisoAccion = PermisoAccion::query()->updateOrCreate(
            ['id_permiso' => $permiso->id_permiso, 'id_accion' => $accion->id_acc],
            ['clave_peracc' => "{$permisoClave}_{$accionClave}", 'estado_peracc' => 'HABILITADO', 'eliminado_en' => null],
        );
        $rol->permisoAcciones()->syncWithoutDetaching([$permisoAccion->id_peracc]);
    }
}

function pagoDrive(string $operacion, string $fecha, string $estado = 'PENDIENTE'): ImportacionBancoDetalle
{
    return ImportacionBancoDetalle::query()->create([
        'origen_ibd' => 'MANUAL', 'numero_documento_ibd' => '04500001', 'referencia_ibd' => 'RIOS VELA ANA',
        'numero_operacion_raw_ibd' => $operacion, 'numero_operacion_visible_ibd' => $operacion, 'numero_operacion_ibd' => $operacion,
        'fecha_pago_ibd' => $fecha, 'monto_ibd' => 275, 'ubicacion_ibd' => 'RECAUDACIÓN BBVA', 'estado_ibd' => $estado,
    ]);
}

/**
 * Proceso 2027-II (el anterior terminó el 31/08/2026) con una inscripción activa en el
 * aula A-101 del turno MAÑANA, otra anulada y cuatro pagos: el de la inscripción (anterior
 * al proceso), uno libre del periodo, uno libre antiguo y uno asociado a otro proceso.
 *
 * @return array{proceso: Proceso, inscripcion: Inscripcion}
 */
function contextoDrive(): array
{
    Proceso::query()->create(['codigo_pro' => 'p_2027_1', 'nombre_pro' => '2027-I', 'fecha_inicio_pro' => '2026-05-01', 'fecha_fin_pro' => '2026-08-31 23:59:00', 'estado_pro' => 'HABILITADO']);
    $proceso = Proceso::query()->create(['codigo_pro' => 'p_2027_2', 'nombre_pro' => '2027-II', 'fecha_inicio_pro' => '2026-10-01', 'fecha_fin_pro' => '2027-03-31', 'estado_pro' => 'HABILITADO']);

    $ubigeo = Ubigeo::query()->firstOrCreate(['id_ubi' => '250101'], [
        'codigo_departamento_ubi' => '25', 'codigo_provincia_ubi' => '01', 'codigo_distrito_ubi' => '01',
        'nombre_departamento_ubi' => 'UCAYALI', 'nombre_provincia_ubi' => 'CORONEL PORTILLO', 'nombre_distrito_ubi' => 'CALLERIA', 'estado_ubi' => 'HABILITADO',
    ]);
    $sede = Sede::query()->create(['codigo_sed' => 'CENTRAL', 'nombre_sed' => 'CENTRAL', 'id_ubigeo' => $ubigeo->id_ubi, 'estado_sed' => 'HABILITADO']);
    $carrera = Carrera::query()->create(['codigo_car' => 'SIS', 'nombre_car' => 'SISTEMAS', 'estado_car' => 'HABILITADO']);
    $modalidad = ModalidadAdmision::query()->create(['codigo_mad' => 'PRUEBA', 'nombre_mad' => 'MODALIDAD DE PRUEBA', 'estado_mad' => 'HABILITADO']);
    $turno = Turno::query()->create(['codigo_tur' => 'MAN', 'nombre_tur' => 'MAÑANA PRUEBA', 'estado_tur' => 'HABILITADO']);
    $aula = Aula::query()->create(['id_sede' => $sede->id_sed, 'nombre_aul' => 'A-101', 'piso_aul' => 'PISO 1', 'lugar_aul' => 'UNU', 'orden_aul' => 1, 'estado_aul' => 'HABILITADO']);
    $procesoAula = ProcesoAula::query()->create(['id_proceso' => $proceso->id_pro, 'id_turno' => $turno->id_tur, 'id_aula' => $aula->id_aul, 'capacidad_pau' => 40, 'estado_pau' => 'HABILITADO']);

    $persona = Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->firstOrCreate(['codigo_tdo' => 'DNI'], ['nombre_tdo' => 'DNI', 'longitud_minima_tdo' => 8, 'longitud_maxima_tdo' => 8, 'estado_tdo' => 'HABILITADO'])->id_tdo,
        'numero_documento_per' => '04500001', 'solo_un_apellido_per' => false, 'apellido_paterno_per' => 'RIOS', 'apellido_materno_per' => 'VELA', 'nombres_per' => 'ANA',
        'id_estado_civil' => EstadoCivil::query()->firstOrCreate(['codigo_eci' => 'SOL'], ['nombre_eci' => 'SOLTERO(A)', 'estado_eci' => 'HABILITADO'])->id_eci,
        'id_pais_nacimiento' => Pais::query()->firstOrCreate(['codigo_pai' => 'PE'], ['nombre_pai' => 'PERU', 'estado_pai' => 'HABILITADO'])->id_pai,
        'id_nacionalidad' => Nacionalidad::query()->firstOrCreate(['codigo_nac' => 'PER'], ['nombre_nac' => 'PERUANA', 'estado_nac' => 'HABILITADO'])->id_nac,
        'id_ubigeo_nacimiento' => $ubigeo->id_ubi, 'id_ubigeo_domicilio' => $ubigeo->id_ubi, 'correo_electronico_per' => 'ana@mail.com',
        'nombre_apoderado_per' => 'RIOS PEREZ JUAN', 'celular_apoderado_per' => '987654321', 'estado_per' => 'HABILITADO',
    ]);

    $base = ['id_persona' => $persona->id_per, 'id_proceso' => $proceso->id_pro, 'id_sede' => $sede->id_sed, 'id_modalidad_admision' => $modalidad->id_mad, 'id_carrera' => $carrera->id_car, 'id_turno' => $turno->id_tur];
    $inscripcion = Inscripcion::query()->create([...$base, 'codigo_ins' => '2720001', 'numero_registro_drive_ins' => 1, 'id_proceso_aula' => $procesoAula->id_pau, 'fecha_inscripcion_ins' => '2026-10-05 09:15:30', 'estado_ins' => 'ACTIVO']);
    Inscripcion::query()->create([...$base, 'codigo_ins' => '2720002', 'numero_registro_drive_ins' => 2, 'fecha_inscripcion_ins' => '2026-10-06 10:00:00', 'estado_ins' => 'ANULADO']);

    $concepto = ConceptoPago::query()->create(['codigo_cpg' => 'PRUEBA', 'nombre_cpg' => 'CONCEPTO DE PRUEBA', 'permite_cuotas_cpg' => true, 'estado_cpg' => 'HABILITADO']);
    $regla = ReglaPago::query()->create([
        'id_concepto_pago' => $concepto->id_cpg, 'id_proceso' => $proceso->id_pro, 'monto_total_rpa' => 550, 'permite_cuotas_rpa' => true,
        'monto_minimo_primera_cuota_rpa' => 275, 'numero_maximo_cuotas_rpa' => 2, 'requiere_pago_completo_rpa' => false,
        'vigente_desde_rpa' => '2026-01-01', 'vigente_hasta_rpa' => '2027-12-31', 'estado_rpa' => 'HABILITADO',
    ]);
    $obligacion = (new InscripcionObligacionPago)->forceFill(['id_inscripcion' => $inscripcion->id_ins, 'id_regla_pago' => $regla->id_rpa, 'monto_total_iop' => 550, 'monto_pagado_iop' => 275, 'saldo_iop' => 275, 'numero_cuotas_iop' => 2, 'estado_iop' => 'PARCIAL']);
    $obligacion->save();
    $usado = pagoDrive('40001', '2026-08-15', EstadoImportacionBancoDetalle::Asociado->value);
    InscripcionPago::query()->create(['id_inscripcion_obligacion_pago' => $obligacion->id_iop, 'id_importacion_banco_detalle' => $usado->id_ibd, 'numero_cuota_ipa' => 1, 'monto_ipa' => 275, 'fecha_pago_ipa' => '2026-08-15', 'numero_operacion_ipa' => '40001']);

    pagoDrive('40002', '2026-10-02');
    pagoDrive('40003', '2026-07-01');
    pagoDrive('40004', '2026-10-03', EstadoImportacionBancoDetalle::Asociado->value);

    return compact('proceso', 'inscripcion');
}

/**
 * @return array<string, mixed>
 */
function enviadoAlDrive(): array
{
    $enviados = Http::recorded();
    expect($enviados)->toHaveCount(1);

    return $enviados[0][0]->data();
}

function respuestaDriveCorrecta(): void
{
    Http::fake([URL_DRIVE => Http::response(['ok' => true, 'hojas' => []])]);
}

test('the sync sends the DATA and PAGOS sheets of the proceso with the drive structure', function () {
    $contexto = contextoDrive();
    respuestaDriveCorrecta();

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro])
        ->expectsOutput('DATA CEPRE-UNU 2027-II: 1 filas.')
        ->expectsOutput('PAGOS 2027-II: 2 filas.')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->url() === URL_DRIVE && $request['token'] === 'clave-secreta' && $request['proceso'] === '2027-II');

    $enviado = enviadoAlDrive();
    [$data, $pagos] = $enviado['hojas'];
    $encabezados = $data['encabezados'];
    $fila = array_combine($encabezados, $data['filas'][0]);
    $filaPago = fn (int $indice): array => array_combine($pagos['encabezados'], $pagos['filas'][$indice]);

    expect($enviado['accion'])->toBe('hojas')
        ->and($data['archivo'])->toBe('DATA CEPRE-UNU 2027-II')
        ->and($data['ruta'])->toBe(['2027-II', 'MATRÍCULA', 'DATA_2027-II'])
        ->and($data['pestana'])->toBe('DATA')
        ->and($data['clave'])->toBe('NUMERO_DOCUMENTO')
        ->and($data['conservar'])->toBe(['FOTO', 'EST_ASIST', 'URL_ASIST', 'URL_QR'])
        ->and($data['foto'])->toBe(['columna' => 'FOTO', 'ruta' => ['2027-II', 'MATRÍCULA', 'FOTOS_2027-II']])
        ->and($data['enlaces'])->toBe(['asistencia' => 'URL_ASIST', 'qr' => 'URL_QR'])
        ->and(array_slice($encabezados, 0, 3))->toBe(['NRO_REG', 'FECHA_Y_HORA', 'CODIGO_TIPO_DOCUMENTO'])
        ->and(array_slice($encabezados, 21, 4))->toBe(['DIRECCION', 'CONTACTO_EMERGENCIA', 'CELULAR_EMERGENCIA', 'GRADUACION'])
        ->and(array_slice($encabezados, 34))->toBe(['LENGUA_EXTRANJERA', 'MODALIDAD', 'SEDE', 'PROCESO', 'CARRERA PROFESIONAL', 'TURNO', 'UBICACIÓN', 'AULA', 'MODALIDAD_DE_PAGO', 'PARENTESCO_UNU_O_N°_RESOLUCIÓN', 'IMPORTE TOTAL', 'ESTADO', 'OBSERVACIÓN'])
        ->and($data['formatos'][array_search('IMPORTE TOTAL', $encabezados, true)])->toBe('')
        ->and($data['formatos'][array_search('NUMERO_DOCUMENTO', $encabezados, true)])->toBe('@')
        ->and($data['filas'])->toHaveCount(1)
        ->and($fila['NRO_REG'])->toBe(1)
        ->and($data['formatos'][0])->toBe('0')
        ->and($fila['FECHA_Y_HORA'])->toBe('05/10/2026 09:15:30')
        ->and($fila['NUMERO_DOCUMENTO'])->toBe('04500001')
        ->and($fila['APELLIDO_CASADA'])->toBe('')
        ->and($fila['CONTACTO_EMERGENCIA'])->toBe('RIOS PEREZ JUAN')
        ->and($fila['CELULAR_EMERGENCIA'])->toBe('987654321')
        ->and($fila['MODALIDAD'])->toBe('MODALIDAD DE PRUEBA')
        ->and($fila['SEDE'])->toBe('CENTRAL')
        ->and($fila['PROCESO'])->toBe('2027-II')
        ->and($fila['CARRERA PROFESIONAL'])->toBe('SISTEMAS')
        ->and($fila['TURNO'])->toBe('MAÑANA PRUEBA')
        ->and($fila['UBICACIÓN'])->toBe('PISO 1 · UNU')
        ->and($fila['AULA'])->toBe('A-101')
        ->and($fila['MODALIDAD_DE_PAGO'])->toBe('CONCEPTO DE PRUEBA')
        ->and($fila['IMPORTE TOTAL'])->toEqual(550)
        ->and($fila['ESTADO'])->toBe('APTO')
        ->and($pagos['archivo'])->toBe('PAGOS 2027-II')
        ->and($pagos['ruta'])->toBe(['2027-II', 'MATRÍCULA', 'PAGOS_2027-II'])
        ->and($pagos['pestana'])->toBe('PAGOS')
        ->and($pagos['clave'])->toBeNull()
        ->and($pagos['encabezados'])->toBe(['NRO.', 'FECHA', 'DNI', 'REFERENCIA', 'IMPORTE', 'N° OPERACIÓN', 'UBICACIÓN', 'ESTADO', 'N° REG.', 'SEDE', 'OBSERVACIÓN'])
        ->and($pagos['formatos'][0])->toBe('0')
        ->and($pagos['formatos'][4])->toBe('')
        ->and($pagos['formatos'][8])->toBe('0')
        ->and(array_column($pagos['filas'], 5))->toBe(['40001', '40002'])
        ->and($filaPago(0))->toMatchArray(['ESTADO' => 1, 'N° REG.' => 1, 'SEDE' => 'CENTRAL'])
        ->and($filaPago(1))->toMatchArray(['ESTADO' => 0, 'N° REG.' => '-', 'SEDE' => '-'])
        ->and(Parametro::valor(SincronizadorDrive::PARAMETRO_ULTIMA))->not->toBeNull();
});

test('NRO_REG is the drive number of each student, which keeps its place when another is anulled', function () {
    $contexto = contextoDrive();
    $persona = $contexto['inscripcion']->persona->replicate()->fill(['numero_documento_per' => '04500003']);
    $persona->save();
    $contexto['inscripcion']->replicate(['token_verificacion_ins'])->fill(['id_persona' => $persona->id_per, 'codigo_ins' => '2720003', 'numero_registro_drive_ins' => 3, 'fecha_inscripcion_ins' => '2026-10-07 08:00:00'])->save();
    respuestaDriveCorrecta();

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro])->assertSuccessful();

    $data = enviadoAlDrive()['hojas'][0];

    expect(array_column($data['filas'], 0))->toBe([1, 3])
        ->and(array_column($data['filas'], 3))->toBe(['04500001', '04500003']);
});

test('the migration numbers the inscriptions of each proceso in order, without the anulled ones', function () {
    $contexto = contextoDrive();
    $otra = $contexto['inscripcion']->replicate(['token_verificacion_ins'])->fill(['codigo_ins' => '2720003', 'numero_registro_drive_ins' => null, 'fecha_inscripcion_ins' => '2026-10-07 08:00:00']);
    $otra->save();
    $migracion = require database_path('migrations/2026_12_14_134953_agregar_numero_de_registro_drive_a_inscripciones.php');
    $migracion->down();
    $migracion->up();

    expect(Inscripcion::query()->orderBy('id_ins')->pluck('numero_registro_drive_ins', 'codigo_ins')->all())
        ->toBe(['2720001' => 1, '2720002' => null, '2720003' => 2]);
});

test('the sync is not attempted when the drive is not configured', function () {
    config(['services.drive.url' => null]);
    Http::fake();

    $this->artisan('cepre:sincronizar-drive')
        ->expectsOutput('La sincronización con el Drive no está configurada. Complete DRIVE_SYNC_URL y DRIVE_SYNC_TOKEN en el archivo .env.')
        ->assertFailed();

    Http::assertNothingSent();
});

test('the sync reports why the drive did not accept the data', function (Closure $respuesta, string $mensaje) {
    $contexto = contextoDrive();
    Http::fake([URL_DRIVE => $respuesta]);

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro])
        ->expectsOutput($mensaje)
        ->assertFailed();

    expect(Parametro::valor(SincronizadorDrive::PARAMETRO_ULTIMA))->toBeNull();
})->with([
    'clave incorrecta' => [fn () => Http::response(['ok' => false, 'error' => 'clave incorrecta (revise DRIVE_SYNC_TOKEN)']), 'El Drive rechazó la sincronización: clave incorrecta (revise DRIVE_SYNC_TOKEN).'],
    'script sin acceso público' => [fn () => Http::response('<html>Iniciar sesión</html>', 200), 'El Drive no respondió como se esperaba. Revise que el script esté publicado como aplicación web con acceso para "Cualquier usuario".'],
    'sin internet' => [fn () => throw new ConnectionException('sin red'), 'No se pudo conectar con el Drive. Revise la conexión a internet de esta PC.'],
]);

test('users without the export permiso cannot sync the drive', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDrive($usuario, ['inscripcion_indice']);
    Http::fake();

    $this->actingAs($usuario)->post(route('inscripciones.drive'))->assertForbidden();

    Http::assertNothingSent();
});

test('the drive button syncs the filtered proceso and reports the result', function () {
    $contexto = contextoDrive();
    $usuario = Usuario::factory()->create();
    otorgarPermisosDrive($usuario, ['inscripcion_indice', 'inscripcion_exportar_excel']);
    respuestaDriveCorrecta();

    $this->actingAs($usuario)
        ->get(route('inscripciones.index', ['proceso' => $contexto['proceso']->id_pro]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('drive', ['configurado' => true, 'ultima' => null]));

    $this->actingAs($usuario)
        ->from(route('inscripciones.index'))
        ->post(route('inscripciones.drive'), ['proceso' => (string) $contexto['proceso']->id_pro])
        ->assertRedirect(route('inscripciones.index'))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Drive actualizado: DATA CEPRE-UNU 2027-II (1 filas) y PAGOS 2027-II (2 filas).']);

    expect(enviadoAlDrive()['proceso'])->toBe('2027-II');
});

test('the sync uploads the photos the drive lacks before sending the sheets', function () {
    $contexto = contextoDrive();
    Storage::fake(FotoPostulante::DISCO);
    Storage::disk(FotoPostulante::DISCO)->put('fotos/04500001.jpg', 'contenido-de-la-foto');
    FotoPostulante::query()->create(['numero_documento_fot' => '04500001', 'archivo_fot' => 'fotos/04500001.jpg']);
    Http::fake([URL_DRIVE => fn (Request $request) => Http::response(match ($request['accion']) {
        'fotos-faltantes' => ['ok' => true, 'faltan' => ['04500001.jpg', 'AJENA.jpg']],
        'fotos' => ['ok' => true, 'subidas' => 1],
        default => ['ok' => true, 'hojas' => []],
    })]);

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro])
        ->expectsOutput('Fotos: 1 subidas.')
        ->assertSuccessful();

    $pedidos = collect(Http::recorded())->map(fn (array $par): array => $par[0]->data());

    expect($pedidos->pluck('accion')->all())->toBe(['fotos-faltantes', 'fotos', 'hojas'])
        ->and($pedidos[0]['ruta'])->toBe(['2027-II', 'MATRÍCULA', 'FOTOS_2027-II'])
        ->and($pedidos[0]['fotos'])->toBe([['nombre' => '04500001.jpg', 'huella' => md5('contenido-de-la-foto')]])
        ->and($pedidos[1]['fotos'])->toBe([[
            'nombre' => '04500001.jpg',
            'huella' => md5('contenido-de-la-foto'),
            'tipo' => 'image/jpeg',
            'contenido' => base64_encode('contenido-de-la-foto'),
        ]]);
});

test('the sync does not upload photos the drive already has', function () {
    $contexto = contextoDrive();
    Storage::fake(FotoPostulante::DISCO);
    Storage::disk(FotoPostulante::DISCO)->put('fotos/04500001.jpg', 'contenido-de-la-foto');
    FotoPostulante::query()->create(['numero_documento_fot' => '04500001', 'archivo_fot' => 'fotos/04500001.jpg']);
    Http::fake([URL_DRIVE => fn (Request $request) => Http::response(
        $request['accion'] === 'fotos-faltantes' ? ['ok' => true, 'faltan' => []] : ['ok' => true, 'hojas' => []],
    )]);

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro])->assertSuccessful();

    expect(collect(Http::recorded())->map(fn (array $par): string => $par[0]['accion'])->all())->toBe(['fotos-faltantes', 'hojas']);
});

test('photos over the limit are left for the next sync', function () {
    $contexto = contextoDrive();
    Storage::fake(FotoPostulante::DISCO);
    Storage::disk(FotoPostulante::DISCO)->put('fotos/04500001.jpg', 'contenido-de-la-foto');
    FotoPostulante::query()->create(['numero_documento_fot' => '04500001', 'archivo_fot' => 'fotos/04500001.jpg']);
    Http::fake([URL_DRIVE => fn (Request $request) => Http::response(
        $request['accion'] === 'fotos-faltantes' ? ['ok' => true, 'faltan' => ['04500001.jpg']] : ['ok' => true, 'hojas' => []],
    )]);

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro, '--fotos' => '0'])
        ->expectsOutput('Quedan 1 fotos por subir en la siguiente sincronización.')
        ->assertSuccessful();

    expect(collect(Http::recorded())->map(fn (array $par): string => $par[0]['accion'])->all())->toBe(['fotos-faltantes', 'hojas']);
});

test('the preview shows what the sync would change without writing on the drive', function () {
    $contexto = contextoDrive();
    Storage::fake(FotoPostulante::DISCO);
    Storage::disk(FotoPostulante::DISCO)->put('fotos/04500001.jpg', 'contenido-de-la-foto');
    FotoPostulante::query()->create(['numero_documento_fot' => '04500001', 'archivo_fot' => 'fotos/04500001.jpg']);
    Http::fake([URL_DRIVE => Http::response([
        'ok' => true,
        'proceso' => '2027-II',
        'fotos' => ['04500001.jpg'],
        'hojas' => [
            [
                'archivo' => 'DATA CEPRE-UNU 2027-II', 'existe' => true, 'filasAntes' => 2, 'filasDespues' => 1, 'comparaFilas' => true, 'ordenCambia' => false,
                'renombradas' => [['antes' => '04500009', 'despues' => '04500001', 'nombre' => 'RIOS VELA ANA']],
                'nuevas' => [], 'quitadas' => [['clave' => '09999999', 'nombre' => 'FILA DE PRUEBA']],
                'columnas' => [['columna' => 'NRO_REG', 'cambian' => 1, 'seVacian' => 0], ['columna' => 'CELULAR', 'cambian' => 1, 'seVacian' => 1]],
                'columnasNuevas' => ['FOTO'],
            ],
            ['archivo' => 'PAGOS 2027-II', 'existe' => false, 'filasAntes' => 0, 'filasDespues' => 2, 'comparaFilas' => false],
        ],
    ])]);

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro, '--vista-previa' => true])
        ->expectsOutput('Vista previa del proceso 2027-II: no se escribió nada en el Drive.')
        ->expectsOutput('  Filas: 2 ahora, 1 después.')
        ->expectsOutput('  Pasarían al documento corregido 1 filas (conservan su asistencia):')
        ->expectsOutput('    04500009 → 04500001  RIOS VELA ANA')
        ->expectsOutput('  Se quitarían 1 filas (DNI que no está en el sistema, anulado, repetido o vacío):')
        ->expectsOutput('    09999999  FILA DE PRUEBA')
        ->expectsOutput('  Columnas que se agregarían al final: FOTO.')
        ->expectsTable(['Columna', 'Cambian', 'Quedarían vacías'], [['NRO_REG', 1, 0], ['CELULAR', 1, '1']])
        ->expectsOutput('  No existe todavía: se crearía con 2 filas.')
        ->expectsOutput('Fotos por subir: 1 (cada sincronización sube hasta 60; con --fotos=N se suben más).')
        ->assertSuccessful();

    $pedido = enviadoAlDrive();

    expect($pedido['accion'])->toBe('vista-previa')
        ->and($pedido['fotos'])->toBe([
            'ruta' => ['2027-II', 'MATRÍCULA', 'FOTOS_2027-II'],
            'fotos' => [['nombre' => '04500001.jpg', 'huella' => md5('contenido-de-la-foto')]],
            'renombrar' => [],
        ])
        ->and(array_column($pedido['hojas'], 'archivo'))->toBe(['DATA CEPRE-UNU 2027-II', 'PAGOS 2027-II'])
        ->and($pedido['hojas'][0]['nombre'])->toBe(['PRIMER_APELLIDO', 'SEGUNDO_APELLIDO', 'NOMBRES'])
        ->and($pedido['hojas'][0]['filas'])->toHaveCount(1)
        ->and(Parametro::valor(SincronizadorDrive::PARAMETRO_ULTIMA))->toBeNull();
});

test('the sync tells the drive which documents were corrected, so the row and photo keep their attendance', function () {
    $contexto = contextoDrive();
    $otra = Inscripcion::query()->create([...$contexto['inscripcion']->only(['id_proceso', 'id_sede', 'id_modalidad_admision', 'id_carrera', 'id_turno']),
        'id_persona' => Persona::query()->create([...$contexto['inscripcion']->persona->only(['id_tipo_documento', 'id_estado_civil', 'id_pais_nacimiento', 'id_nacionalidad', 'id_ubigeo_nacimiento', 'id_ubigeo_domicilio']),
            'numero_documento_per' => '04500002', 'solo_un_apellido_per' => true, 'apellido_paterno_per' => 'SOL', 'nombres_per' => 'LIA', 'estado_per' => 'HABILITADO'])->id_per,
        'codigo_ins' => '2720003', 'numero_registro_drive_ins' => 3, 'fecha_inscripcion_ins' => '2026-10-07 10:00:00', 'estado_ins' => 'ACTIVO',
    ]);
    $documento = fn (string $antes, string $despues): array => ['campo' => 'Número de documento', 'antes' => $antes, 'despues' => $despues];
    $contexto['inscripcion']->cambios()->create(['cambios_ica' => [$documento('04500007', '04500008'), ['campo' => 'Nombres', 'antes' => 'ANNA', 'despues' => 'ANA']], 'motivo_ica' => 'Error al registrar el DNI.']);
    $contexto['inscripcion']->cambios()->create(['cambios_ica' => [$documento('04500008', '04500001')], 'motivo_ica' => 'Otra vez mal registrado.']);
    $otra->cambios()->create(['cambios_ica' => [$documento('04500001', '04500002')], 'motivo_ica' => 'El DNI era de su hermana.']);
    Http::fake([URL_DRIVE => fn (Request $request) => Http::response(
        $request['accion'] === 'fotos-faltantes' ? ['ok' => true, 'faltan' => []] : ['ok' => true, 'hojas' => []],
    )]);

    $this->artisan('cepre:sincronizar-drive', ['--proceso' => $contexto['proceso']->id_pro])->assertSuccessful();

    $pedidos = collect(Http::recorded())->map(fn (array $par): array => $par[0]->data());
    $esperado = [['antes' => '04500007', 'despues' => '04500001'], ['antes' => '04500008', 'despues' => '04500001']];

    expect($pedidos->pluck('accion')->all())->toBe(['fotos-faltantes', 'hojas'])
        ->and($pedidos[0]['fotos'])->toBe([])
        ->and($pedidos[0]['renombrar'])->toBe($esperado)
        ->and($pedidos[1]['hojas'][0]['renombrar'])->toBe($esperado);
});
