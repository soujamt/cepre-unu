<?php

use App\Enums\EstadoInscripcion;
use App\Models\Accion;
use App\Models\Inscripcion;
use App\Models\ModalidadAdmision;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\Proceso;
use App\Models\ProcesoCarrera;
use App\Models\ProcesoConvenio;
use App\Models\Rol;
use App\Models\Sede;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Usuario;
use Database\Seeders\CarreraSeeder;
use Database\Seeders\ConceptoPagoSeeder;
use Database\Seeders\ConfiguracionAcademicaInicialSeeder;
use Database\Seeders\ModalidadAdmisionSeeder;
use Database\Seeders\PaisSeeder;
use Database\Seeders\SedeSeeder;
use Database\Seeders\TipoDocumentoSeeder;
use Database\Seeders\TurnoSeeder;
use Database\Seeders\UbigeoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach ([
        TurnoSeeder::class, TipoDocumentoSeeder::class, ConceptoPagoSeeder::class, PaisSeeder::class, UbigeoSeeder::class, SedeSeeder::class,
        CarreraSeeder::class, ModalidadAdmisionSeeder::class, ConfiguracionAcademicaInicialSeeder::class,
    ] as $seeder) {
        Artisan::call('db:seed', ['--class' => $seeder, '--no-interaction' => true]);
    }
});

/**
 * @param  list<string>  $claves
 */
function usuarioConvenios(array $claves): Usuario
{
    $usuario = Usuario::factory()->create();
    $rol = Rol::query()->create(['nombre_rol' => 'ROL '.Str::upper(Str::random(8)), 'descripcion_rol' => 'Pruebas', 'estado_rol' => 'HABILITADO']);
    $usuario->roles()->attach($rol->id_rol);

    foreach ($claves as $clave) {
        $accion = Accion::query()->where('clave_accion', Str::afterLast($clave, '_'))->firstOrFail();
        $permiso = Permiso::query()->firstOrCreate(['clave_permiso' => Str::beforeLast($clave, '_')], ['nombre_permiso' => $clave, 'estado_permiso' => 'HABILITADO']);
        $permisoAccion = PermisoAccion::query()->updateOrCreate(
            ['id_permiso' => $permiso->id_permiso, 'id_accion' => $accion->id_acc],
            ['clave_peracc' => $clave, 'estado_peracc' => 'HABILITADO', 'eliminado_en' => null],
        );
        $rol->permisoAcciones()->syncWithoutDetaching([$permisoAccion->id_peracc]);
    }

    return $usuario;
}

function municipalidad(string $nombre = 'CONVENIO MUNICIPALIDAD DE CAMPO VERDE'): Sede
{
    return Sede::query()->create([
        'codigo_sed' => Str::upper(Str::random(6)),
        'nombre_sed' => $nombre,
        'tipo_sed' => 'CONVENIO',
        'id_ubigeo' => Sede::query()->value('id_ubigeo'),
        'estado_sed' => 'HABILITADO',
    ]);
}

function procesoDeConvenios(): Proceso
{
    return Proceso::query()->where('codigo_pro', '2026_1')->firstOrFail();
}

function alumnoDeConvenio(ProcesoConvenio $convenio, string $dni, EstadoInscripcion $estado = EstadoInscripcion::Activo): Inscripcion
{
    $oferta = ProcesoCarrera::query()->orderBy('id_pca')->firstOrFail();
    $persona = Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->where('longitud_minima_tdo', 8)->value('id_tdo'),
        'numero_documento_per' => $dni, 'solo_un_apellido_per' => false, 'apellido_paterno_per' => 'RIOS',
        'apellido_materno_per' => 'VELA', 'nombres_per' => 'ANA',
        'id_pais_nacimiento' => Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'), 'estado_per' => 'HABILITADO',
    ]);

    return Inscripcion::query()->create([
        'codigo_ins' => 'C-'.$dni, 'id_persona' => $persona->id_per, 'id_proceso' => $convenio->id_proceso, 'id_sede' => $convenio->id_sede,
        'id_modalidad_admision' => ModalidadAdmision::query()->where('codigo_mad', 'ORD')->value('id_mad'), 'id_carrera' => $oferta->id_carrera,
        'id_turno' => Turno::query()->where('codigo_tur', 'MAN')->value('id_tur'), 'fecha_inscripcion_ins' => now(), 'estado_ins' => $estado->value,
    ]);
}

test('the convenios page lists the convenios of the chosen proceso with their enrolled students', function () {
    $proceso = procesoDeConvenios();
    $convenio = ProcesoConvenio::factory()->create(['id_proceso' => $proceso->id_pro, 'id_sede' => municipalidad()->id_sed, 'numero_convenio_pcv' => '012-2026-UNU', 'cupo_maximo_pcv' => 80]);
    alumnoDeConvenio($convenio, '70000001');
    alumnoDeConvenio($convenio, '70000002', EstadoInscripcion::Pendiente);
    alumnoDeConvenio($convenio, '70000003', EstadoInscripcion::Anulado);

    $this->actingAs(usuarioConvenios(['convenio_indice']))
        ->get(route('convenios.index', ['proceso' => $proceso->id_pro]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('configuracion-academica/convenios')
            ->where('proceso.nombre', '2026-I')
            ->has('convenios.data', 1)
            ->where('convenios.data.0.municipalidad', 'CONVENIO MUNICIPALIDAD DE CAMPO VERDE')
            ->where('convenios.data.0.numero', '012-2026-UNU')
            ->where('convenios.data.0.cupo', 80)
            ->where('convenios.data.0.inscritos', 2)
            ->where('municipalidades', [['valor' => (string) $convenio->id_sede, 'nombre' => 'CONVENIO MUNICIPALIDAD DE CAMPO VERDE']]));
});

test('users without the convenio permiso cannot open the page', function () {
    $this->actingAs(usuarioConvenios(['proceso_indice']))
        ->get(route('convenios.index'))
        ->assertForbidden();
});

test('authorized users register a convenio of a municipality for the proceso', function () {
    $proceso = procesoDeConvenios();
    $sede = municipalidad();

    $this->actingAs(usuarioConvenios(['convenio_indice', 'convenio_crear']))
        ->post(route('convenios.store'), ['id_proceso' => $proceso->id_pro, 'id_sede' => $sede->id_sed, 'numero_convenio' => ' 012-2026-unu ', 'cupo_maximo' => '100', 'fecha_inicio' => '', 'fecha_fin' => ''])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Convenio registrado correctamente.']);

    $this->assertDatabaseHas('tbl_proceso_convenio', [
        'id_proceso' => $proceso->id_pro, 'id_sede' => $sede->id_sed, 'numero_convenio_pcv' => '012-2026-UNU',
        'cupo_maximo_pcv' => 100, 'fecha_inicio_pcv' => null, 'estado_pcv' => 'HABILITADO',
    ]);
});

test('a convenio needs a municipality registered as convenio, once per proceso, and valid dates', function () {
    $proceso = procesoDeConvenios();
    $sede = municipalidad();
    ProcesoConvenio::factory()->create(['id_proceso' => $proceso->id_pro, 'id_sede' => $sede->id_sed]);
    $usuario = usuarioConvenios(['convenio_indice', 'convenio_crear']);

    $this->actingAs($usuario)
        ->post(route('convenios.store'), ['id_proceso' => $proceso->id_pro, 'id_sede' => $sede->id_sed, 'numero_convenio' => '013', 'cupo_maximo' => '0', 'fecha_inicio' => '2026-03-10', 'fecha_fin' => '2026-03-01'])
        ->assertSessionHasErrors([
            'id_sede' => 'La municipalidad ya tiene un convenio en este proceso.',
            'cupo_maximo' => 'El cupo debe ser de al menos 1 alumno.',
            'fecha_fin' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
        ]);

    $this->actingAs($usuario)
        ->post(route('convenios.store'), ['id_proceso' => $proceso->id_pro, 'id_sede' => Sede::query()->where('tipo_sed', 'SEDE')->value('id_sed'), 'numero_convenio' => '014', 'cupo_maximo' => '100'])
        ->assertSessionHasErrors(['id_sede' => 'Seleccione una municipalidad registrada como sede de tipo convenio.']);
});

test('an adenda raises the cupo, which cannot go below the enrolled students', function () {
    $convenio = ProcesoConvenio::factory()->conCupo(2)->create(['id_proceso' => procesoDeConvenios()->id_pro, 'id_sede' => municipalidad()->id_sed]);
    alumnoDeConvenio($convenio, '70000011');
    alumnoDeConvenio($convenio, '70000012');
    $usuario = usuarioConvenios(['convenio_indice', 'convenio_editar']);
    $datos = ['id_proceso' => $convenio->id_proceso, 'id_sede' => $convenio->id_sede, 'numero_convenio' => $convenio->numero_convenio_pcv];

    $this->actingAs($usuario)
        ->put(route('convenios.update', $convenio), [...$datos, 'cupo_maximo' => '1'])
        ->assertSessionHasErrors(['cupo_maximo' => 'El cupo no puede ser menor que los 2 alumnos ya inscritos.']);

    $this->actingAs($usuario)
        ->put(route('convenios.update', $convenio), [...$datos, 'cupo_maximo' => '120'])
        ->assertSessionHasNoErrors();

    expect($convenio->fresh()->cupo_maximo_pcv)->toBe(120);
});

test('a convenio with students cannot be deleted', function () {
    $convenio = ProcesoConvenio::factory()->create(['id_proceso' => procesoDeConvenios()->id_pro, 'id_sede' => municipalidad()->id_sed]);
    alumnoDeConvenio($convenio, '70000021');

    $this->actingAs(usuarioConvenios(['convenio_indice', 'convenio_eliminar']))
        ->delete(route('convenios.destroy', $convenio))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'error', 'message' => 'El convenio tiene alumnos inscritos y no puede eliminarse; puede deshabilitarlo.']);

    expect(ProcesoConvenio::query()->find($convenio->id_pcv))->not->toBeNull();
});

test('a convenio is not available when it is full, disabled or outside its dates', function () {
    $convenio = ProcesoConvenio::factory()->conCupo(1)->create(['id_proceso' => procesoDeConvenios()->id_pro, 'id_sede' => municipalidad()->id_sed]);

    expect($convenio->motivoNoDisponible())->toBeNull();

    alumnoDeConvenio($convenio, '70000031');
    expect($convenio->motivoNoDisponible())->toBe('El convenio llegó a su cupo de 1 alumnos. Para inscribir más se necesita una adenda que amplíe el cupo.');

    $convenio->update(['cupo_maximo_pcv' => 50, 'fecha_fin_pcv' => now()->subDay()->toDateString()]);
    expect($convenio->fresh()->motivoNoDisponible())->toStartWith('El convenio ya cerró sus inscripciones');

    $convenio->update(['fecha_fin_pcv' => null, 'estado_pcv' => 'DESHABILITADO']);
    expect($convenio->fresh()->motivoNoDisponible())->toBe('El convenio está deshabilitado.');
});
