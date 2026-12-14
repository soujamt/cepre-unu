<?php

use App\Enums\EstadoImportacionBancoDetalle;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoObligacionPago;
use App\Enums\UsoConceptoPago;
use App\Models\Accion;
use App\Models\Aula;
use App\Models\Carrera;
use App\Models\ConceptoPago;
use App\Models\EstadoCivil;
use App\Models\ImportacionBancoDetalle;
use App\Models\Inscripcion;
use App\Models\ModalidadAdmision;
use App\Models\Nacionalidad;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\ProcesoCarrera;
use App\Models\ProcesoModalidad;
use App\Models\ReglaPago;
use App\Models\Rol;
use App\Models\Sede;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Ubigeo;
use App\Models\Usuario;
use App\Support\Inscripcion\CambioPostulacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

function otorgarPermisosEdicion(Usuario $usuario, array $claves): void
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

/**
 * Proceso con dos sedes y dos turnos. En la modalidad de egresados la sede CENTRAL ofrece
 * ENFERMERÍA y SISTEMAS y la sede NORTE solo SISTEMAS; DERECHO está deshabilitada en CENTRAL.
 * En la modalidad de quienes están en el colegio, CENTRAL ofrece ENFERMERÍA y NORTE, MEDICINA.
 * El turno TARDE tiene un aula con un solo cupo. El postulante egresó en 2024 y el proceso
 * toma como egresados hasta 2025.
 *
 * @return array{inscripcion: Inscripcion, usuario: Usuario, modalidad: ModalidadAdmision, otraModalidad: ModalidadAdmision, central: Sede, norte: Sede, enfermeria: Carrera, sistemas: Carrera, derecho: Carrera, manana: Turno, tarde: Turno, aulaManana: ProcesoAula, aulaTarde: ProcesoAula, aulaNorte: ProcesoAula, proceso: Proceso, persona: Persona}
 */
function contextoEdicion(string $estado = 'ACTIVO'): array
{
    $ubigeo = Ubigeo::query()->firstOrCreate(['id_ubi' => '250101'], ['codigo_departamento_ubi' => '25', 'codigo_provincia_ubi' => '01', 'codigo_distrito_ubi' => '01',
        'nombre_departamento_ubi' => 'UCAYALI', 'nombre_provincia_ubi' => 'CORONEL PORTILLO', 'nombre_distrito_ubi' => 'CALLERIA', 'estado_ubi' => 'HABILITADO',
    ]);
    $proceso = Proceso::query()->create(['codigo_pro' => 'p_2027_1', 'nombre_pro' => '2027-I', 'fecha_inicio_pro' => '2026-10-01', 'fecha_fin_pro' => '2027-03-31', 'estado_pro' => 'HABILITADO']);
    $modalidad = ModalidadAdmision::query()->create(['codigo_mad' => 'PRUEBA', 'nombre_mad' => 'MODALIDAD DE PRUEBA', 'condicion_egreso_mad' => 'EGRESADO', 'estado_mad' => 'HABILITADO']);

    $sede = fn (string $nombre): Sede => Sede::query()->create(['codigo_sed' => $nombre, 'nombre_sed' => $nombre, 'id_ubigeo' => $ubigeo->id_ubi, 'estado_sed' => 'HABILITADO']);
    $carrera = fn (string $nombre): Carrera => Carrera::query()->create(['codigo_car' => Str::upper(Str::random(6)), 'nombre_car' => $nombre, 'estado_car' => 'HABILITADO']);
    $turno = fn (string $nombre): Turno => Turno::query()->create(['codigo_tur' => $nombre, 'nombre_tur' => $nombre, 'estado_tur' => 'HABILITADO']);
    $otraModalidad = ModalidadAdmision::query()->create(['codigo_mad' => 'OTRA', 'nombre_mad' => 'OTRA MODALIDAD DE PRUEBA', 'condicion_egreso_mad' => 'EN_COLEGIO', 'estado_mad' => 'HABILITADO']);

    foreach ([$modalidad, $otraModalidad] as $habilitada) {
        ProcesoModalidad::query()->create(['id_proceso' => $proceso->id_pro, 'id_modalidad_admision' => $habilitada->id_mad, 'estado_pmo' => 'HABILITADO']);
    }

    $oferta = fn (Sede $sede, Carrera $carrera, string $estado = 'HABILITADO', ?ModalidadAdmision $enModalidad = null) => ProcesoCarrera::query()->create([
        'id_proceso' => $proceso->id_pro, 'id_sede' => $sede->id_sed, 'id_modalidad_admision' => ($enModalidad ?? $modalidad)->id_mad, 'id_carrera' => $carrera->id_car, 'estado_pca' => $estado,
    ]);
    $aula = function (Sede $sede, Turno $turno, string $nombre, int $capacidad) use ($proceso): ProcesoAula {
        $aula = Aula::query()->create(['id_sede' => $sede->id_sed, 'nombre_aul' => $nombre, 'piso_aul' => 'PISO 1', 'lugar_aul' => 'UNU', 'orden_aul' => 1, 'estado_aul' => 'HABILITADO']);

        return ProcesoAula::query()->create(['id_proceso' => $proceso->id_pro, 'id_turno' => $turno->id_tur, 'id_aula' => $aula->id_aul, 'capacidad_pau' => $capacidad, 'estado_pau' => 'HABILITADO']);
    };

    [$central, $norte] = [$sede('CENTRAL'), $sede('NORTE')];
    [$enfermeria, $sistemas, $derecho] = [$carrera('ENFERMERÍA'), $carrera('SISTEMAS'), $carrera('DERECHO')];
    [$manana, $tarde] = [$turno('MAÑANA'), $turno('TARDE')];
    $oferta($central, $enfermeria);
    $oferta($central, $sistemas);
    $oferta($norte, $sistemas);
    $oferta($norte, $carrera('MEDICINA'), 'HABILITADO', $otraModalidad);
    $oferta($central, $enfermeria, 'HABILITADO', $otraModalidad);
    $oferta($central, $derecho, 'DESHABILITADO');
    [$aulaManana, $aulaTarde, $aulaNorte] = [$aula($central, $manana, 'A-101', 40), $aula($central, $tarde, 'B-201', 1), $aula($norte, $manana, 'N-101', 40)];

    $persona = Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->firstOrCreate(['codigo_tdo' => 'DNI'], ['nombre_tdo' => 'DNI', 'longitud_minima_tdo' => 8, 'longitud_maxima_tdo' => 8, 'estado_tdo' => 'HABILITADO'])->id_tdo,
        'numero_documento_per' => '74500001', 'solo_un_apellido_per' => false, 'apellido_paterno_per' => 'RIOS', 'apellido_materno_per' => 'VELA', 'nombres_per' => 'ANA',
        'id_estado_civil' => EstadoCivil::query()->firstOrCreate(['codigo_eci' => 'SOL'], ['nombre_eci' => 'SOLTERO(A)', 'estado_eci' => 'HABILITADO'])->id_eci,
        'id_pais_nacimiento' => Pais::query()->firstOrCreate(['codigo_pai' => 'PE'], ['nombre_pai' => 'PERU', 'estado_pai' => 'HABILITADO'])->id_pai,
        'id_nacionalidad' => Nacionalidad::query()->firstOrCreate(['codigo_nac' => 'PER'], ['nombre_nac' => 'PERUANA', 'estado_nac' => 'HABILITADO'])->id_nac,
        'id_ubigeo_nacimiento' => $ubigeo->id_ubi, 'id_ubigeo_domicilio' => $ubigeo->id_ubi, 'correo_electronico_per' => 'ana@mail.com', 'estado_per' => 'HABILITADO',
    ]);

    $inscripcion = Inscripcion::query()->create([
        'codigo_ins' => '2710001', 'id_persona' => $persona->id_per, 'id_proceso' => $proceso->id_pro, 'id_sede' => $central->id_sed,
        'id_modalidad_admision' => $modalidad->id_mad, 'id_carrera' => $enfermeria->id_car, 'id_turno' => $manana->id_tur,
        'id_proceso_aula' => $aulaManana->id_pau, 'fecha_inscripcion_ins' => '2026-11-10 08:00:00', 'estado_ins' => $estado, 'anio_graduacion_ins' => 2024,
    ]);

    $usuario = Usuario::factory()->create(['nombres_usu' => 'GESTOR CEPRE']);
    otorgarPermisosEdicion($usuario, ['inscripcion_indice', 'inscripcion_editar']);

    return compact('inscripcion', 'usuario', 'modalidad', 'otraModalidad', 'central', 'norte', 'enfermeria', 'sistemas', 'derecho', 'manana', 'tarde', 'aulaManana', 'aulaTarde', 'aulaNorte', 'proceso', 'persona');
}

/**
 * Regla de pago de un cambio (carrera o turno) en el proceso del contexto; por defecto
 * vigente desde ayer hasta dentro de diez días.
 *
 * @param  array<string, mixed>  $contexto
 */
function reglaDeCambioPrueba(array $contexto, UsoConceptoPago $uso, float $monto = 30, ?string $desde = null, ?string $hasta = null): ReglaPago
{
    $concepto = ConceptoPago::query()->firstOrCreate(
        ['codigo_cpg' => $uso->value],
        ['nombre_cpg' => mb_strtoupper($uso->getNombre(), 'UTF-8'), 'uso_cpg' => $uso->value, 'permite_cuotas_cpg' => false, 'estado_cpg' => 'HABILITADO'],
    );

    return ReglaPago::query()->create([
        'id_concepto_pago' => $concepto->id_cpg,
        'id_proceso' => $contexto['proceso']->id_pro,
        'monto_total_rpa' => $monto,
        'permite_cuotas_rpa' => false,
        'requiere_pago_completo_rpa' => true,
        'vigente_desde_rpa' => $desde ?? now()->subDay()->toDateString(),
        'vigente_hasta_rpa' => $hasta ?? now()->addDays(10)->toDateString(),
        'estado_rpa' => 'HABILITADO',
    ]);
}

function pagoLibreEdicion(float $monto, string $operacion, string $dni = '74500001', EstadoImportacionBancoDetalle $estado = EstadoImportacionBancoDetalle::Pendiente): ImportacionBancoDetalle
{
    return ImportacionBancoDetalle::query()->create([
        'origen_ibd' => 'MANUAL', 'numero_documento_ibd' => $dni, 'numero_operacion_raw_ibd' => $operacion, 'numero_operacion_visible_ibd' => $operacion,
        'numero_operacion_ibd' => $operacion, 'fecha_pago_ibd' => now()->toDateString(), 'monto_ibd' => $monto, 'ubicacion_ibd' => 'RECAUDACIÓN BBVA', 'estado_ibd' => $estado,
    ]);
}

/**
 * @param  array<string, mixed>  $contexto
 * @return array{anio_egreso: int, modalidad: int, sede: int, carrera: int, turno: int, motivo: string}
 */
function cambioPostulacion(array $contexto, array $datos = []): array
{
    return [
        'anio_egreso' => 2024,
        'modalidad' => $contexto['modalidad']->id_mad,
        'sede' => $contexto['central']->id_sed,
        'carrera' => $contexto['enfermeria']->id_car,
        'turno' => $contexto['manana']->id_tur,
        'motivo' => 'Solicitud del postulante con documento presentado.',
        ...$datos,
    ];
}

test('users without inscripcion editar permiso cannot edit a postulacion', function () {
    $contexto = contextoEdicion();
    $lector = Usuario::factory()->create();
    otorgarPermisosEdicion($lector, ['inscripcion_indice']);
    $id = encode($contexto['inscripcion']->id_ins);

    $this->actingAs($lector)->get(route('inscripciones.editar', $id))->assertForbidden();
    $this->actingAs($lector)->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur]))->assertForbidden();

    expect($contexto['inscripcion']->fresh()->id_turno)->toBe($contexto['manana']->id_tur);
});

test('the edit page offers the modalidades of the proceso with their careers per sede and the turnos with their free seats', function () {
    $contexto = contextoEdicion();
    $regla = reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioTurno, 30);
    $pago = pagoLibreEdicion(30, '123456');
    pagoLibreEdicion(30, '654321', '70000009');

    $this->actingAs($contexto['usuario'])
        ->get(route('inscripciones.editar', encode($contexto['inscripcion']->id_ins)))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('inscripciones/editar')
            ->where('inscripcion.codigo', '2710001')
            ->where('inscripcion.turno', (string) $contexto['manana']->id_tur)
            ->where('inscripcion.anioEgreso', '2024')
            ->where('inscripcion.idModalidad', (string) $contexto['modalidad']->id_mad)
            ->where('anioMaximoOrdinario', 2025)
            ->has('modalidades', 2)
            ->where('modalidades.0.valor', (string) $contexto['modalidad']->id_mad)
            ->where('modalidades.0.condicion', 'EGRESADO')
            ->where('modalidades.0.sugerida', true)
            ->where('modalidades.0.sedes', [
                ['valor' => (string) $contexto['central']->id_sed, 'nombre' => 'CENTRAL', 'carreras' => [
                    ['valor' => (string) $contexto['enfermeria']->id_car, 'nombre' => 'ENFERMERÍA'],
                    ['valor' => (string) $contexto['sistemas']->id_car, 'nombre' => 'SISTEMAS'],
                ]],
                ['valor' => (string) $contexto['norte']->id_sed, 'nombre' => 'NORTE', 'carreras' => [
                    ['valor' => (string) $contexto['sistemas']->id_car, 'nombre' => 'SISTEMAS'],
                ]],
            ])
            ->where('modalidades.1.condicion', 'EN_COLEGIO')
            ->where('modalidades.1.sedes', [
                ['valor' => (string) $contexto['central']->id_sed, 'nombre' => 'CENTRAL', 'carreras' => [
                    ['valor' => (string) $contexto['enfermeria']->id_car, 'nombre' => 'ENFERMERÍA'],
                ]],
                ['valor' => (string) $contexto['norte']->id_sed, 'nombre' => 'NORTE', 'carreras' => [
                    ['valor' => (string) Carrera::query()->where('nombre_car', 'MEDICINA')->value('id_car'), 'nombre' => 'MEDICINA'],
                ]],
            ])
            ->where('turnos', [
                ['valor' => (string) $contexto['manana']->id_tur, 'sede' => (string) $contexto['central']->id_sed, 'nombre' => 'MAÑANA', 'libres' => 40],
                ['valor' => (string) $contexto['manana']->id_tur, 'sede' => (string) $contexto['norte']->id_sed, 'nombre' => 'MAÑANA', 'libres' => 40],
                ['valor' => (string) $contexto['tarde']->id_tur, 'sede' => (string) $contexto['central']->id_sed, 'nombre' => 'TARDE', 'libres' => 1],
            ])
            ->where('requisitos.carrera', ['disponible' => false, 'concepto' => null, 'monto' => null, 'hasta' => null])
            ->where('requisitos.turno', ['disponible' => true, 'concepto' => 'CAMBIO DE TURNO', 'monto' => 30, 'hasta' => $regla->vigente_hasta_rpa->format('d/m/Y')])
            ->has('pagosLibres', 1)
            ->where('pagosLibres.0.id', $pago->id_ibd)
            ->where('pagosLibres.0.operacion', '123456'));
});

test('a regular inscripcion cannot move to a convenio and a convenio student only changes inside the municipality as an egresado', function () {
    $contexto = contextoEdicion();
    $contexto['norte']->update(['tipo_sed' => 'CONVENIO']);
    $sedes = fn (Inscripcion $inscripcion): array => array_column(app(CambioPostulacion::class)->sedes($inscripcion), 'valor');

    expect($sedes($contexto['inscripcion']))->toBe([(string) $contexto['central']->id_sed]);

    $contexto['inscripcion']->update(['id_sede' => $contexto['norte']->id_sed, 'id_carrera' => $contexto['sistemas']->id_car]);

    expect($sedes($contexto['inscripcion']->fresh()))->toBe([(string) $contexto['norte']->id_sed])
        ->and(array_column(app(CambioPostulacion::class)->modalidades($contexto['inscripcion']->fresh()), 'valor'))->toBe([(string) $contexto['modalidad']->id_mad]);
});

test('an annulled inscripcion cannot be edited', function () {
    $contexto = contextoEdicion('ANULADO');
    $id = encode($contexto['inscripcion']->id_ins);

    $this->actingAs($contexto['usuario'])
        ->get(route('inscripciones.editar', $id))
        ->assertRedirect(route('inscripciones.detalle', $id))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'warning', 'message' => 'Solo se pueden editar inscripciones que no estén anuladas.']);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur]))
        ->assertSessionHasErrors(['cambios' => 'Solo se pueden editar inscripciones que no estén anuladas.']);

    expect($contexto['inscripcion']->fresh()->id_turno)->toBe($contexto['manana']->id_tur);
});

test('the change requires a motivo of at least ten characters', function () {
    $contexto = contextoEdicion();
    $id = encode($contexto['inscripcion']->id_ins);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur, 'motivo' => '']))
        ->assertSessionHasErrors(['motivo' => 'El motivo del cambio es obligatorio.']);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur, 'motivo' => 'corto']))
        ->assertSessionHasErrors(['motivo' => 'El motivo debe tener al menos 10 caracteres.']);

    expect($contexto['inscripcion']->fresh()->id_turno)->toBe($contexto['manana']->id_tur)
        ->and($contexto['inscripcion']->cambios()->count())->toBe(0);
});

test('the career must be enabled in the chosen sede and modalidad of the proceso', function (string $sede, string $carrera, string $modalidad) {
    $contexto = contextoEdicion();
    $datos = ['sede' => $contexto[$sede]->id_sed, 'carrera' => $contexto[$carrera]->id_car, 'modalidad' => $contexto[$modalidad]->id_mad];

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, $datos))
        ->assertSessionHasErrors(['carrera' => 'La carrera no está habilitada en esa sede y modalidad para el proceso.']);

    expect($contexto['inscripcion']->fresh()->id_carrera)->toBe($contexto['enfermeria']->id_car);
})->with([
    'carrera ofrecida solo en otra sede' => ['norte', 'enfermeria', 'modalidad'],
    'carrera deshabilitada en la sede' => ['central', 'derecho', 'modalidad'],
    'carrera que la otra modalidad no ofrece' => ['central', 'sistemas', 'otraModalidad'],
]);

test('correcting the año de egreso moves the inscripcion to the modalidad of that year without a payment', function () {
    $contexto = contextoEdicion();
    $id = encode($contexto['inscripcion']->id_ins);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['anio_egreso' => 2026, 'modalidad' => $contexto['otraModalidad']->id_mad]))
        ->assertRedirect(route('inscripciones.detalle', $id));

    $inscripcion = $contexto['inscripcion']->fresh();

    expect($inscripcion->anio_graduacion_ins)->toBe(2026)
        ->and($inscripcion->id_modalidad_admision)->toBe($contexto['otraModalidad']->id_mad)
        ->and($inscripcion->id_carrera)->toBe($contexto['enfermeria']->id_car)
        ->and($inscripcion->id_proceso_aula)->toBe($contexto['aulaManana']->id_pau)
        ->and($inscripcion->obligacionesPago()->count())->toBe(0)
        ->and($inscripcion->cambios()->sole()->cambios_ica)->toBe([
            ['campo' => 'Año de egreso', 'antes' => '2024', 'despues' => '2026'],
            ['campo' => 'Modalidad', 'antes' => 'MODALIDAD DE PRUEBA', 'despues' => 'OTRA MODALIDAD DE PRUEBA'],
        ]);
});

test('a career change forced by the new modalidad is not charged', function () {
    $contexto = contextoEdicion();
    $contexto['inscripcion']->update(['id_carrera' => $contexto['sistemas']->id_car]);
    $id = encode($contexto['inscripcion']->id_ins);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, [
            'anio_egreso' => 2026, 'modalidad' => $contexto['otraModalidad']->id_mad, 'carrera' => $contexto['enfermeria']->id_car,
        ]))
        ->assertRedirect(route('inscripciones.detalle', $id));

    $inscripcion = $contexto['inscripcion']->fresh();

    expect($inscripcion->id_carrera)->toBe($contexto['enfermeria']->id_car)
        ->and($inscripcion->id_modalidad_admision)->toBe($contexto['otraModalidad']->id_mad)
        ->and($inscripcion->obligacionesPago()->count())->toBe(0)
        ->and($inscripcion->cambios()->sole()->cambios_ica)->toContain(
            ['campo' => 'Carrera', 'antes' => 'SISTEMAS', 'despues' => 'ENFERMERÍA'],
            ['campo' => 'Pago del cambio de carrera', 'antes' => null, 'despues' => 'Sin costo: la nueva modalidad no ofrece la carrera anterior'],
        );
});

test('choosing another career that the new modalidad did not force is charged as usual', function () {
    $contexto = contextoEdicion();
    $medicina = Carrera::query()->where('nombre_car', 'MEDICINA')->value('id_car');

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, [
            'anio_egreso' => 2026, 'modalidad' => $contexto['otraModalidad']->id_mad, 'sede' => $contexto['norte']->id_sed, 'carrera' => $medicina,
        ]))
        ->assertSessionHasErrors(['cambios' => 'El cambio de carrera no está habilitado en estas fechas: no hay una regla de pago vigente para ese concepto.']);

    expect($contexto['inscripcion']->fresh()->id_modalidad_admision)->toBe($contexto['modalidad']->id_mad)
        ->and($contexto['inscripcion']->cambios()->count())->toBe(0);
});

test('the año de egreso and the modalidad must be valid for the proceso', function () {
    $contexto = contextoEdicion();
    $sinProceso = ModalidadAdmision::query()->create(['codigo_mad' => 'SINPRO', 'nombre_mad' => 'MODALIDAD FUERA DEL PROCESO', 'condicion_egreso_mad' => 'EN_COLEGIO', 'estado_mad' => 'HABILITADO']);
    $id = encode($contexto['inscripcion']->id_ins);
    $maximo = (int) now()->format('Y') + 2;

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['anio_egreso' => $maximo + 1]))
        ->assertSessionHasErrors(['anio_egreso' => "El año de egreso no puede ser mayor a {$maximo} (alumnos de 4.° de secundaria)."]);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['anio_egreso' => 2026, 'modalidad' => $sinProceso->id_mad]))
        ->assertSessionHasErrors(['modalidad' => 'La modalidad no está habilitada en el proceso de la inscripción.']);

    expect($contexto['inscripcion']->fresh()->anio_graduacion_ins)->toBe(2024)
        ->and($contexto['inscripcion']->cambios()->count())->toBe(0);
});

test('saving without changes is rejected', function () {
    $contexto = contextoEdicion();

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto))
        ->assertSessionHasErrors(['cambios' => 'No hay cambios: el año de egreso, la modalidad, la sede, la carrera y el turno son los mismos.']);

    expect($contexto['inscripcion']->cambios()->count())->toBe(0);
});

test('changing the turno with its payment moves the student to a classroom of the new turno and records the change', function () {
    $contexto = contextoEdicion();
    $id = encode($contexto['inscripcion']->id_ins);
    $regla = reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioTurno, 30);
    $pago = pagoLibreEdicion(30, '123456');

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur, 'pago_turno' => $pago->id_ibd]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('inscripciones.detalle', $id))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Postulación de la inscripción 2710001 actualizada. Vuelva a imprimir la ficha y el carnet.']);

    $inscripcion = $contexto['inscripcion']->fresh();
    $cambio = $inscripcion->cambios()->sole();

    expect($inscripcion->id_turno)->toBe($contexto['tarde']->id_tur)
        ->and($inscripcion->id_proceso_aula)->toBe($contexto['aulaTarde']->id_pau)
        ->and($cambio->motivo_ica)->toBe('Solicitud del postulante con documento presentado.')
        ->and($cambio->id_usuario_creador)->toBe($contexto['usuario']->id_usu)
        ->and($cambio->cambios_ica)->toBe([
            ['campo' => 'Turno', 'antes' => 'MAÑANA', 'despues' => 'TARDE'],
            ['campo' => 'Pago del cambio de turno', 'antes' => null, 'despues' => 'Op. 123456 · S/ 30.00'],
            ['campo' => 'Aula', 'antes' => 'A-101', 'despues' => 'B-201'],
        ]);

    $obligacion = $inscripcion->obligacionesPago()->sole();

    expect($obligacion->id_regla_pago)->toBe($regla->id_rpa)
        ->and($obligacion->estado_iop)->toBe(EstadoObligacionPago::Pagado)
        ->and($obligacion->pagos()->sole()->id_importacion_banco_detalle)->toBe($pago->id_ibd)
        ->and($pago->fresh()->estado_ibd)->toBe(EstadoImportacionBancoDetalle::Asociado)
        ->and($inscripcion->obligacionInscripcion())->toBeNull();

    $this->actingAs($contexto['usuario'])
        ->get(route('inscripciones.detalle', $id))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('postulacion.turno', 'TARDE')
            ->where('cambios.0.usuario', 'GESTOR CEPRE')
            ->where('cambios.0.motivo', 'Solicitud del postulante con documento presentado.')
            ->where('cambios.0.cambios.0', ['campo' => 'Turno', 'antes' => 'MAÑANA', 'despues' => 'TARDE']));
});

test('changing the sede and career moves the student to a classroom of the new sede in the same turno', function () {
    $contexto = contextoEdicion();
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioCarrera, 0);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, ['sede' => $contexto['norte']->id_sed, 'carrera' => $contexto['sistemas']->id_car]))
        ->assertSessionHasNoErrors();

    $inscripcion = $contexto['inscripcion']->fresh();

    expect($inscripcion->id_sede)->toBe($contexto['norte']->id_sed)
        ->and($inscripcion->id_carrera)->toBe($contexto['sistemas']->id_car)
        ->and($inscripcion->id_proceso_aula)->toBe($contexto['aulaNorte']->id_pau)
        ->and($inscripcion->cambios()->sole()->cambios_ica)->toBe([
            ['campo' => 'Sede', 'antes' => 'CENTRAL', 'despues' => 'NORTE'],
            ['campo' => 'Carrera', 'antes' => 'ENFERMERÍA', 'despues' => 'SISTEMAS'],
            ['campo' => 'Pago del cambio de carrera', 'antes' => null, 'despues' => 'Sin costo'],
            ['campo' => 'Aula', 'antes' => 'A-101', 'despues' => 'N-101'],
        ])
        ->and($inscripcion->obligacionesPago()->count())->toBe(0);
});

test('changing only the sede needs no payment rule', function () {
    $contexto = contextoEdicion();
    ProcesoCarrera::query()->create([
        'id_proceso' => $contexto['proceso']->id_pro, 'id_sede' => $contexto['norte']->id_sed, 'id_modalidad_admision' => $contexto['inscripcion']->id_modalidad_admision,
        'id_carrera' => $contexto['enfermeria']->id_car, 'estado_pca' => 'HABILITADO',
    ]);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, ['sede' => $contexto['norte']->id_sed]))
        ->assertSessionHasNoErrors();

    expect($contexto['inscripcion']->fresh()->id_sede)->toBe($contexto['norte']->id_sed)
        ->and($contexto['inscripcion']->cambios()->sole()->cambios_ica)->toBe([
            ['campo' => 'Sede', 'antes' => 'CENTRAL', 'despues' => 'NORTE'],
            ['campo' => 'Aula', 'antes' => 'A-101', 'despues' => 'N-101'],
        ]);
});

test('the turno must have classrooms of the chosen sede', function () {
    $contexto = contextoEdicion();
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioCarrera, 0);
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioTurno, 0);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, ['sede' => $contexto['norte']->id_sed, 'carrera' => $contexto['sistemas']->id_car, 'turno' => $contexto['tarde']->id_tur]))
        ->assertSessionHasErrors(['turno' => 'El turno no tiene aulas habilitadas de esa sede en el proceso.']);

    expect($contexto['inscripcion']->fresh()->id_sede)->toBe($contexto['central']->id_sed);
});

test('a career or turno change is rejected outside the dates of its payment rule', function (string $campo, UsoConceptoPago $uso, ?string $desde, ?string $hasta) {
    $contexto = contextoEdicion();

    if ($desde !== null) {
        reglaDeCambioPrueba($contexto, $uso, 30, $desde, $hasta);
    }

    // La regla del otro cambio sí está vigente: no habilita este.
    reglaDeCambioPrueba($contexto, $uso === UsoConceptoPago::CambioTurno ? UsoConceptoPago::CambioCarrera : UsoConceptoPago::CambioTurno);
    $pago = pagoLibreEdicion(30, '123456');
    $datos = $campo === 'turno'
        ? ['turno' => $contexto['tarde']->id_tur, 'pago_turno' => $pago->id_ibd]
        : ['carrera' => $contexto['sistemas']->id_car, 'pago_carrera' => $pago->id_ibd];

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, $datos))
        ->assertSessionHasErrors(['cambios' => "El cambio de {$campo} no está habilitado en estas fechas: no hay una regla de pago vigente para ese concepto."]);

    $inscripcion = $contexto['inscripcion']->fresh();

    expect($inscripcion->id_turno)->toBe($contexto['manana']->id_tur)
        ->and($inscripcion->id_carrera)->toBe($contexto['enfermeria']->id_car)
        ->and($inscripcion->cambios()->count())->toBe(0)
        ->and($pago->fresh()->estado_ibd)->toBe(EstadoImportacionBancoDetalle::Pendiente);
})->with([
    'turno sin regla' => ['turno', UsoConceptoPago::CambioTurno, null, null],
    'turno con la regla vencida' => ['turno', UsoConceptoPago::CambioTurno, '2026-10-01', '2026-10-31'],
    'carrera sin regla' => ['carrera', UsoConceptoPago::CambioCarrera, null, null],
    'carrera con la regla por empezar' => ['carrera', UsoConceptoPago::CambioCarrera, '2027-01-10', '2027-01-20'],
]);

test('the change payment must be a free payment of the postulante that covers the rule', function (Closure $pago, string $error) {
    $contexto = contextoEdicion();
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioTurno, 30);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur, 'pago_turno' => $pago()?->id_ibd]))
        ->assertSessionHasErrors(['cambios' => $error]);

    expect($contexto['inscripcion']->fresh()->id_turno)->toBe($contexto['manana']->id_tur)
        ->and($contexto['inscripcion']->obligacionesPago()->count())->toBe(0);
})->with([
    'sin pago' => [fn () => null, 'Elija el pago del cambio de turno.'],
    'pago de otro DNI' => [fn () => pagoLibreEdicion(30, '111111', '70000009'), 'El pago del cambio de turno debe ser del DNI del postulante.'],
    'pago que no alcanza' => [fn () => pagoLibreEdicion(20, '222222'), 'El pago del cambio de turno es de S/ 20.00 y la regla pide S/ 30.00.'],
    'pago ya usado' => [fn () => pagoLibreEdicion(30, '333333', estado: EstadoImportacionBancoDetalle::Asociado), 'El pago elegido para el cambio de turno ya no está libre.'],
]);

test('changing career and turno needs one payment for each change', function () {
    $contexto = contextoEdicion();
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioCarrera, 50);
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioTurno, 30);
    $pagoCarrera = pagoLibreEdicion(50, '500001');
    $pagoTurno = pagoLibreEdicion(30, '300001');
    $id = encode($contexto['inscripcion']->id_ins);
    $datos = ['carrera' => $contexto['sistemas']->id_car, 'turno' => $contexto['tarde']->id_tur];

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, [...$datos, 'pago_carrera' => $pagoCarrera->id_ibd, 'pago_turno' => $pagoCarrera->id_ibd]))
        ->assertSessionHasErrors(['cambios' => 'Use un pago distinto para el cambio de carrera y para el de turno.']);

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', $id), cambioPostulacion($contexto, [...$datos, 'pago_carrera' => $pagoCarrera->id_ibd, 'pago_turno' => $pagoTurno->id_ibd]))
        ->assertSessionHasNoErrors();

    expect($contexto['inscripcion']->obligacionesPago()->with('reglaPago.conceptoPago')->get()->map(fn ($obligacion) => [$obligacion->reglaPago->conceptoPago->nombre_cpg, (float) $obligacion->monto_pagado_iop])->all())
        ->toBe([['CAMBIO DE CARRERA', 50.0], ['CAMBIO DE TURNO', 30.0]]);
});

test('the payment of a change does not activate a pending inscripcion', function () {
    $contexto = contextoEdicion('PENDIENTE');
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioTurno, 30);
    $pago = pagoLibreEdicion(30, '123456');

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur, 'pago_turno' => $pago->id_ibd]))
        ->assertSessionHasNoErrors();

    expect($contexto['inscripcion']->fresh()->estado_ins)->toBe(EstadoInscripcion::Pendiente);
});

test('a turno without free seats is rejected and nothing changes', function () {
    $contexto = contextoEdicion();
    Inscripcion::query()->create([
        'codigo_ins' => '2710002', 'id_persona' => $contexto['persona']->id_per, 'id_proceso' => $contexto['proceso']->id_pro, 'id_sede' => $contexto['central']->id_sed,
        'id_modalidad_admision' => $contexto['inscripcion']->id_modalidad_admision, 'id_carrera' => $contexto['sistemas']->id_car, 'id_turno' => $contexto['tarde']->id_tur,
        'id_proceso_aula' => $contexto['aulaTarde']->id_pau, 'fecha_inscripcion_ins' => '2026-11-11 08:00:00', 'estado_ins' => 'ACTIVO',
    ]);
    reglaDeCambioPrueba($contexto, UsoConceptoPago::CambioTurno, 30);
    $pago = pagoLibreEdicion(30, '123456');

    $this->actingAs($contexto['usuario'])
        ->put(route('inscripciones.postulacion', encode($contexto['inscripcion']->id_ins)), cambioPostulacion($contexto, ['turno' => $contexto['tarde']->id_tur, 'pago_turno' => $pago->id_ibd]))
        ->assertSessionHasErrors(['cambios' => 'El turno elegido no tiene aulas con cupo libre en la sede. Amplíe la capacidad o elija otro turno.']);

    $inscripcion = $contexto['inscripcion']->fresh();

    expect($inscripcion->id_turno)->toBe($contexto['manana']->id_tur)
        ->and($inscripcion->id_proceso_aula)->toBe($contexto['aulaManana']->id_pau)
        ->and($inscripcion->cambios()->count())->toBe(0)
        ->and($inscripcion->obligacionesPago()->count())->toBe(0)
        ->and($pago->fresh()->estado_ibd)->toBe(EstadoImportacionBancoDetalle::Pendiente);
});
