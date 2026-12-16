<?php

use App\Models\Accion;
use App\Models\Carrera;
use App\Models\EstadoCivil;
use App\Models\FotoPostulante;
use App\Models\Inscripcion;
use App\Models\InscripcionCambio;
use App\Models\ModalidadAdmision;
use App\Models\Nacionalidad;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\Proceso;
use App\Models\Rol;
use App\Models\Sede;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Ubigeo;
use App\Models\Usuario;
use App\Support\Inscripcion\DatosPersona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

function otorgarPermisosCorreccion(Usuario $usuario, array $claves): void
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
 * Persona de prueba con todos los datos que pide el formulario.
 */
function personaCorreccion(string $documento, string $paterno, string $nombres): Persona
{
    $ubigeo = Ubigeo::query()->firstOrCreate(['id_ubi' => '250101'], [
        'codigo_departamento_ubi' => '25', 'codigo_provincia_ubi' => '01', 'codigo_distrito_ubi' => '01',
        'nombre_departamento_ubi' => 'UCAYALI', 'nombre_provincia_ubi' => 'CORONEL PORTILLO', 'nombre_distrito_ubi' => 'CALLERIA', 'estado_ubi' => 'HABILITADO',
    ]);

    return Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->firstOrCreate(['codigo_tdo' => 'DNI'], ['nombre_tdo' => 'DNI', 'longitud_minima_tdo' => 8, 'longitud_maxima_tdo' => 8, 'estado_tdo' => 'HABILITADO'])->id_tdo,
        'numero_documento_per' => $documento, 'solo_un_apellido_per' => false, 'apellido_paterno_per' => $paterno, 'apellido_materno_per' => 'VELA', 'nombres_per' => $nombres,
        'fecha_nacimiento_per' => '2006-05-14', 'sexo_per' => 'FEMENINO',
        'id_estado_civil' => EstadoCivil::query()->firstOrCreate(['codigo_eci' => 'SOL'], ['nombre_eci' => 'SOLTERO(A)', 'estado_eci' => 'HABILITADO'])->id_eci,
        'id_pais_nacimiento' => Pais::query()->firstOrCreate(['codigo_pai' => 'PE'], ['nombre_pai' => 'PERU', 'estado_pai' => 'HABILITADO'])->id_pai,
        'id_nacionalidad' => Nacionalidad::query()->firstOrCreate(['codigo_nac' => 'PER'], ['nombre_nac' => 'PERUANA', 'estado_nac' => 'HABILITADO'])->id_nac,
        'id_ubigeo_nacimiento' => $ubigeo->id_ubi, 'id_ubigeo_domicilio' => $ubigeo->id_ubi, 'direccion_per' => 'JR PRUEBA 123',
        'celular_per' => '987654321', 'correo_electronico_per' => 'ana@mail.com', 'nombre_apoderado_per' => 'RIOS PEREZ JUAN', 'celular_apoderado_per' => '912345678',
        'discapacidad_per' => false, 'tipo_lengua_materna_per' => 'CASTELLANO', 'estado_per' => 'HABILITADO',
    ]);
}

/**
 * Inscripción de prueba de la persona en el proceso (por defecto, el 2027-I).
 */
function inscripcionCorreccion(Persona $persona, string $codigo, ?Proceso $proceso = null, string $estado = 'ACTIVO'): Inscripcion
{
    $proceso ??= Proceso::query()->firstOrCreate(['codigo_pro' => 'p_2027_1'], ['nombre_pro' => '2027-I', 'fecha_inicio_pro' => '2026-10-01', 'fecha_fin_pro' => '2027-03-31', 'estado_pro' => 'HABILITADO']);
    $ubigeo = Ubigeo::query()->findOrFail('250101');

    return Inscripcion::query()->create([
        'codigo_ins' => $codigo, 'id_persona' => $persona->id_per, 'id_proceso' => $proceso->id_pro,
        'id_sede' => Sede::query()->firstOrCreate(['codigo_sed' => 'CENTRAL'], ['nombre_sed' => 'CENTRAL', 'id_ubigeo' => $ubigeo->id_ubi, 'estado_sed' => 'HABILITADO'])->id_sed,
        'id_modalidad_admision' => ModalidadAdmision::query()->firstOrCreate(['codigo_mad' => 'PRUEBA'], ['nombre_mad' => 'MODALIDAD DE PRUEBA', 'estado_mad' => 'HABILITADO'])->id_mad,
        'id_carrera' => Carrera::query()->firstOrCreate(['codigo_car' => 'SIS'], ['nombre_car' => 'SISTEMAS', 'estado_car' => 'HABILITADO'])->id_car,
        'id_turno' => Turno::query()->firstOrCreate(['codigo_tur' => 'MAN'], ['nombre_tur' => 'MAÑANA', 'estado_tur' => 'HABILITADO'])->id_tur,
        'fecha_inscripcion_ins' => '2026-11-10 08:00:00', 'estado_ins' => $estado,
    ]);
}

/**
 * Inscripción activa de RIOS VELA ANA (DNI 74500001) y un usuario que puede editarla.
 *
 * @return array{persona: Persona, inscripcion: Inscripcion, usuario: Usuario}
 */
function contextoCorreccion(string $estado = 'ACTIVO'): array
{
    $persona = personaCorreccion('74500001', 'RIOS', 'ANA');
    $inscripcion = inscripcionCorreccion($persona, '2710001', estado: $estado);
    $usuario = Usuario::factory()->create();
    otorgarPermisosCorreccion($usuario, ['inscripcion_indice', 'inscripcion_editar']);

    return compact('persona', 'inscripcion', 'usuario');
}

/**
 * Formulario con los datos registrados de la persona, los cambios y el motivo.
 *
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function formularioCorreccion(Persona $persona, array $cambios, string $motivo = 'Error al registrar, verificado con el DNI del postulante.'): array
{
    return [...app(DatosPersona::class)->desdePersona($persona->fresh()), ...$cambios, 'motivo' => $motivo];
}

function corregirDatos(object $prueba, array $contexto, array $cambios, ?string $motivo = null): TestResponse
{
    $formulario = $motivo === null ? formularioCorreccion($contexto['persona'], $cambios) : formularioCorreccion($contexto['persona'], $cambios, $motivo);

    return $prueba->actingAs($contexto['usuario'])
        ->from(route('inscripciones.datos-personales', encode($contexto['inscripcion']->id_ins)))
        ->put(route('inscripciones.datos-personales.guardar', encode($contexto['inscripcion']->id_ins)), $formulario);
}

test('the page shows the registered data to correct, only to users who can edit inscriptions', function () {
    $contexto = contextoCorreccion();
    $url = route('inscripciones.datos-personales', encode($contexto['inscripcion']->id_ins));

    $this->actingAs($contexto['usuario'])
        ->get($url)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('inscripciones/datos-personales')
            ->where('inscripcion.codigo', '2710001')
            ->where('inscripcion.documento', '74500001')
            ->where('persona.numero_documento', '74500001')
            ->where('persona.apellido_paterno', 'RIOS')
            ->where('persona.nombres', 'ANA')
            ->where('etiquetas.ubigeoNacimiento', '250101 | UCAYALI / CORONEL PORTILLO / CALLERIA')
            ->has('catalogos.tiposDocumento', 1));

    $sinPermiso = Usuario::factory()->create();
    otorgarPermisosCorreccion($sinPermiso, ['inscripcion_indice']);

    $this->actingAs($sinPermiso)->get($url)->assertForbidden();
    $this->actingAs($sinPermiso)->put(route('inscripciones.datos-personales.guardar', encode($contexto['inscripcion']->id_ins)), [])->assertForbidden();
});

test('correcting the names updates the postulante and keeps the change and its reason in the history', function () {
    $contexto = contextoCorreccion();

    corregirDatos($this, $contexto, ['nombres' => 'ana  lucia ', 'celular' => '955444333'])
        ->assertRedirect(route('inscripciones.detalle', encode($contexto['inscripcion']->id_ins)))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Datos personales de la inscripción 2710001 corregidos. Vuelva a imprimir la ficha y el carnet.']);

    $persona = $contexto['persona']->fresh();
    $cambio = InscripcionCambio::query()->sole();

    expect($persona->nombres_per)->toBe('ANA LUCIA')
        ->and($persona->celular_per)->toBe('955444333')
        ->and($persona->numero_documento_per)->toBe('74500001')
        ->and($cambio->id_inscripcion)->toBe($contexto['inscripcion']->id_ins)
        ->and($cambio->motivo_ica)->toBe('Error al registrar, verificado con el DNI del postulante.')
        ->and($cambio->cambios_ica)->toBe([
            ['campo' => 'Nombres', 'antes' => 'ANA', 'despues' => 'ANA LUCIA'],
            ['campo' => 'Celular', 'antes' => '987654321', 'despues' => '955444333'],
        ]);
});

test('a correction needs a reason and at least one change', function () {
    $contexto = contextoCorreccion();

    corregirDatos($this, $contexto, ['nombres' => 'LUCIA'], 'corto')->assertSessionHasErrors('motivo');
    corregirDatos($this, $contexto, [])->assertSessionHasErrors(['cambios' => 'No hay cambios: los datos son los mismos que ya tiene registrados.']);
    corregirDatos($this, $contexto, ['celular' => '812345678', 'apellido_paterno' => ''])->assertSessionHasErrors(['celular', 'apellido_paterno']);

    expect(InscripcionCambio::query()->exists())->toBeFalse()
        ->and($contexto['persona']->fresh()->nombres_per)->toBe('ANA');
});

test('an anulled inscription cannot be corrected', function () {
    $contexto = contextoCorreccion('ANULADO');

    $this->actingAs($contexto['usuario'])
        ->get(route('inscripciones.datos-personales', encode($contexto['inscripcion']->id_ins)))
        ->assertRedirect(route('inscripciones.detalle', encode($contexto['inscripcion']->id_ins)));

    corregirDatos($this, $contexto, ['nombres' => 'LUCIA'])->assertSessionHasErrors(['cambios' => 'Solo se pueden corregir inscripciones que no estén anuladas.']);

    expect($contexto['persona']->fresh()->nombres_per)->toBe('ANA');
});

test('correcting the dni keeps the same postulante and moves the photo to the new document', function () {
    $contexto = contextoCorreccion();
    Storage::fake(FotoPostulante::DISCO);
    Storage::disk(FotoPostulante::DISCO)->put('fotos/74500001.jpg', 'foto');
    FotoPostulante::query()->create(['numero_documento_fot' => '74500001', 'archivo_fot' => 'fotos/74500001.jpg']);

    corregirDatos($this, $contexto, ['numero_documento' => '74.500.010'])->assertSessionHasNoErrors();

    $persona = $contexto['persona']->fresh();
    $foto = FotoPostulante::query()->sole();

    expect($persona->numero_documento_per)->toBe('74500010')
        ->and($contexto['inscripcion']->fresh()->id_persona)->toBe($persona->id_per)
        ->and($foto->numero_documento_fot)->toBe('74500010')
        ->and($foto->archivo_fot)->toBe('fotos/74500010.jpg')
        ->and(Storage::disk(FotoPostulante::DISCO)->get('fotos/74500010.jpg'))->toBe('foto')
        ->and(Storage::disk(FotoPostulante::DISCO)->exists('fotos/74500001.jpg'))->toBeFalse()
        ->and(InscripcionCambio::query()->sole()->cambios_ica)->toBe([
            ['campo' => 'Número de documento', 'antes' => '74500001', 'despues' => '74500010'],
            ['campo' => 'Foto', 'antes' => null, 'despues' => 'Pasa al documento nuevo'],
        ]);
});

test('correcting to a dni already registered moves the inscription to that postulante and removes the wrong one', function () {
    $contexto = contextoCorreccion();
    $correcta = personaCorreccion('74500020', 'RIOS', 'ANA');
    inscripcionCorreccion($correcta, '2610001', Proceso::query()->create(['codigo_pro' => 'p_2026_3', 'nombre_pro' => '2026-III', 'fecha_inicio_pro' => '2026-01-01', 'fecha_fin_pro' => '2026-06-30', 'estado_pro' => 'HABILITADO']));

    $this->actingAs($contexto['usuario'])
        ->getJson(route('inscripciones.datos-personales.documento', [encode($contexto['inscripcion']->id_ins), 'tipo' => $contexto['persona']->id_tipo_documento, 'numero' => '74500020']))
        ->assertOk()
        ->assertJson(['numero' => '74500020', 'registrado' => ['nombre' => 'RIOS VELA, ANA', 'inscripcion' => null], 'reniec' => null]);

    corregirDatos($this, $contexto, ['numero_documento' => '74500020', 'celular' => '955444333'])->assertSessionHasNoErrors();

    expect($contexto['inscripcion']->fresh()->id_persona)->toBe($correcta->id_per)
        ->and($correcta->fresh()->celular_per)->toBe('955444333')
        ->and(Persona::withTrashed()->where('numero_documento_per', '74500001')->exists())->toBeFalse()
        ->and(InscripcionCambio::query()->sole()->cambios_ica)->toContain(['campo' => 'Registro del postulante', 'antes' => null, 'despues' => 'Se usó el que ya existía con ese documento']);
});

test('the dni cannot be corrected to one that already has an inscription in the proceso', function () {
    $contexto = contextoCorreccion();
    $otra = personaCorreccion('74500020', 'SOL', 'LIA');
    inscripcionCorreccion($otra, '2710002');

    $this->actingAs($contexto['usuario'])
        ->getJson(route('inscripciones.datos-personales.documento', [encode($contexto['inscripcion']->id_ins), 'tipo' => $contexto['persona']->id_tipo_documento, 'numero' => '74500020']))
        ->assertJsonPath('registrado.inscripcion', '2710002');

    corregirDatos($this, $contexto, ['numero_documento' => '74500020'])
        ->assertSessionHasErrors(['cambios' => 'El documento 74500020 ya tiene la inscripción 2710002 en este proceso. Anule la que sobra antes de corregir el documento.']);

    expect($contexto['inscripcion']->fresh()->id_persona)->toBe($contexto['persona']->id_per)
        ->and($contexto['persona']->fresh()->numero_documento_per)->toBe('74500001');
});

test('when the wrong dni has other inscriptions, the corrected one gets its own postulante', function () {
    $contexto = contextoCorreccion();
    $otroProceso = Proceso::query()->create(['codigo_pro' => 'p_2026_3', 'nombre_pro' => '2026-III', 'fecha_inicio_pro' => '2026-01-01', 'fecha_fin_pro' => '2026-06-30', 'estado_pro' => 'HABILITADO']);
    $anterior = inscripcionCorreccion($contexto['persona'], '2610001', $otroProceso);

    corregirDatos($this, $contexto, ['numero_documento' => '74500030', 'nombres' => 'LUCIA'])->assertSessionHasNoErrors();

    $nueva = Persona::query()->where('numero_documento_per', '74500030')->sole();

    expect($contexto['inscripcion']->fresh()->id_persona)->toBe($nueva->id_per)
        ->and($nueva->nombres_per)->toBe('LUCIA')
        ->and($anterior->fresh()->id_persona)->toBe($contexto['persona']->id_per)
        ->and($contexto['persona']->fresh()->numero_documento_per)->toBe('74500001')
        ->and($contexto['persona']->fresh()->nombres_per)->toBe('ANA');
});
