<?php

use App\Exports\InscripcionesFormatoCepreExport;
use App\Models\Accion;
use App\Models\Aula;
use App\Models\Carrera;
use App\Models\EstadoCivil;
use App\Models\FotoPostulante;
use App\Models\Inscripcion;
use App\Models\ModalidadAdmision;
use App\Models\Nacionalidad;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\Rol;
use App\Models\Sede;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Ubigeo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

function otorgarPermisosInscripcion(Usuario $usuario, array $claves): void
{
    $rol = Rol::query()->create([
        'nombre_rol' => 'ROL '.Str::upper(Str::random(10)),
        'descripcion_rol' => 'Rol de pruebas',
        'estado_rol' => 'HABILITADO',
    ]);

    $usuario->roles()->attach($rol->id_rol);

    foreach ($claves as $clave) {
        $accionClave = Accion::query()
            ->pluck('clave_accion')
            ->sortByDesc(fn (string $accion): int => mb_strlen($accion, 'UTF-8'))
            ->first(fn (string $accion): bool => str_ends_with($clave, "_{$accion}"));

        if (! is_string($accionClave)) {
            throw new RuntimeException("No se pudo resolver la accion para la clave {$clave}.");
        }

        $permisoClave = Str::beforeLast($clave, "_{$accionClave}");

        $permiso = Permiso::query()->firstOrCreate(
            ['clave_permiso' => $permisoClave],
            [
                'nombre_permiso' => Str::upper(str_replace('_', ' ', $permisoClave)),
                'estado_permiso' => 'HABILITADO',
            ],
        );

        $accion = Accion::query()->where('clave_accion', $accionClave)->firstOrFail();

        $permisoAccion = PermisoAccion::query()->updateOrCreate(
            [
                'id_permiso' => $permiso->id_permiso,
                'id_accion' => $accion->id_acc,
            ],
            [
                'clave_peracc' => "{$permiso->clave_permiso}_{$accion->clave_accion}",
                'estado_peracc' => 'HABILITADO',
                'eliminado_en' => null,
            ],
        );

        $rol->permisoAcciones()->syncWithoutDetaching([$permisoAccion->id_peracc]);
    }
}

/**
 * @return array{inscripcion: Inscripcion, proceso: Proceso, persona: Persona, aula: Aula, procesoAula: ProcesoAula}
 */
function crearContextoListadoInscripcion(int $indice, string $estado = 'PENDIENTE'): array
{
    $ubigeo = Ubigeo::query()->create([
        'id_ubi' => sprintf('2501%02d', $indice),
        'codigo_departamento_ubi' => '25',
        'codigo_provincia_ubi' => '01',
        'codigo_distrito_ubi' => sprintf('%02d', $indice),
        'nombre_departamento_ubi' => 'UCAYALI',
        'nombre_provincia_ubi' => 'CORONEL PORTILLO',
        'nombre_distrito_ubi' => "DISTRITO {$indice}",
        'estado_ubi' => 'HABILITADO',
    ]);

    $tipoDocumento = TipoDocumento::query()->firstOrCreate(
        ['codigo_tdo' => 'DNI'],
        [
            'nombre_tdo' => 'DNI',
            'longitud_minima_tdo' => 8,
            'longitud_maxima_tdo' => 8,
            'estado_tdo' => 'HABILITADO',
        ],
    );

    $estadoCivil = EstadoCivil::query()->firstOrCreate(
        ['codigo_eci' => 'SOL'],
        [
            'nombre_eci' => 'SOLTERO(A)',
            'estado_eci' => 'HABILITADO',
        ],
    );

    $pais = Pais::query()->firstOrCreate(
        ['codigo_pai' => 'PE'],
        [
            'nombre_pai' => 'PERU',
            'estado_pai' => 'HABILITADO',
        ],
    );

    $nacionalidad = Nacionalidad::query()->firstOrCreate(
        ['codigo_nac' => 'PER'],
        [
            'nombre_nac' => 'PERUANA',
            'estado_nac' => 'HABILITADO',
        ],
    );

    $proceso = Proceso::query()->create([
        'codigo_pro' => "proceso_{$indice}",
        'nombre_pro' => "PROCESO {$indice}",
        'fecha_inicio_pro' => '2026-03-01',
        'fecha_fin_pro' => '2026-06-30',
        'estado_pro' => 'HABILITADO',
    ]);

    $modalidad = ModalidadAdmision::query()->create([
        'codigo_mad' => "MAD{$indice}",
        'nombre_mad' => "MODALIDAD {$indice}",
        'estado_mad' => 'HABILITADO',
    ]);

    $sede = Sede::query()->create([
        'codigo_sed' => "SEDE{$indice}",
        'nombre_sed' => "SEDE {$indice}",
        'id_ubigeo' => $ubigeo->id_ubi,
        'estado_sed' => 'HABILITADO',
    ]);

    $carrera = Carrera::query()->create([
        'codigo_car' => "CAR{$indice}",
        'nombre_car' => "CARRERA {$indice}",
        'estado_car' => 'HABILITADO',
    ]);

    $turno = Turno::query()->create([
        'codigo_tur' => "TUR{$indice}",
        'nombre_tur' => "TURNO {$indice}",
        'estado_tur' => 'HABILITADO',
    ]);

    $aula = Aula::query()->create([
        'id_sede' => $sede->id_sed,
        'nombre_aul' => "AULA {$indice}",
        'piso_aul' => 'PISO 1',
        'lugar_aul' => 'UNU',
        'orden_aul' => $indice,
        'estado_aul' => 'HABILITADO',
    ]);

    $procesoAula = ProcesoAula::query()->create([
        'id_proceso' => $proceso->id_pro,
        'id_turno' => $turno->id_tur,
        'id_aula' => $aula->id_aul,
        'capacidad_pau' => 40,
        'estado_pau' => 'HABILITADO',
    ]);

    $persona = Persona::query()->create([
        'id_tipo_documento' => $tipoDocumento->id_tdo,
        'numero_documento_per' => (string) (7450000 + $indice),
        'solo_un_apellido_per' => false,
        'apellido_paterno_per' => "APELLIDO{$indice}",
        'apellido_materno_per' => "MATERNO{$indice}",
        'nombres_per' => "NOMBRES {$indice}",
        'id_estado_civil' => $estadoCivil->id_eci,
        'id_pais_nacimiento' => $pais->id_pai,
        'id_nacionalidad' => $nacionalidad->id_nac,
        'id_ubigeo_nacimiento' => $ubigeo->id_ubi,
        'id_ubigeo_domicilio' => $ubigeo->id_ubi,
        'correo_electronico_per' => "persona{$indice}@mail.com",
        'estado_per' => 'HABILITADO',
    ]);

    $inscripcion = Inscripcion::query()->create([
        'codigo_ins' => "INS-{$indice}",
        'id_persona' => $persona->id_per,
        'id_proceso' => $proceso->id_pro,
        'id_sede' => $sede->id_sed,
        'id_modalidad_admision' => $modalidad->id_mad,
        'id_carrera' => $carrera->id_car,
        'id_turno' => $turno->id_tur,
        'id_proceso_aula' => $procesoAula->id_pau,
        'fecha_inscripcion_ins' => '2026-03-20 08:00:00',
        'estado_ins' => $estado,
    ]);

    return compact('inscripcion', 'proceso', 'persona', 'aula', 'procesoAula', 'modalidad', 'sede');
}

test('authorized users can access inscripciones page', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    $this->actingAs($usuario)
        ->get(route('inscripciones.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('inscripciones/inscripciones')->has('inscripciones.data')->has('opciones.estados', 3));
});

test('authenticated users without permiso cannot access inscripciones page', function () {
    $usuario = Usuario::factory()->create();

    $this->actingAs($usuario)
        ->get(route('inscripciones.index'))
        ->assertForbidden();
});

test('users can filter inscripciones by search process and state', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    $contextoPendiente = crearContextoListadoInscripcion(1, 'PENDIENTE');
    $contextoActivo = crearContextoListadoInscripcion(2, 'ACTIVO');

    $codigos = fn (array $consulta): array => collect($this->actingAs($usuario)->get(route('inscripciones.index', $consulta))->inertiaProps('inscripciones.data'))
        ->pluck('codigo')
        ->sort()
        ->values()
        ->all();

    $this->actingAs($usuario)
        ->get(route('inscripciones.index', ['proceso' => 'todos']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('inscripciones.data', fn ($filas): bool => collect($filas)->pluck('aula')->contains($contextoPendiente['aula']->nombre_aul)
                && collect($filas)->pluck('aula')->contains($contextoActivo['aula']->nombre_aul)));

    expect($codigos(['proceso' => 'todos']))->toBe(['INS-1', 'INS-2'])
        ->and($codigos(['proceso' => 'todos', 'buscar' => $contextoPendiente['persona']->numero_documento_per]))->toBe(['INS-1'])
        ->and($codigos(['proceso' => $contextoActivo['proceso']->id_pro]))->toBe(['INS-2'])
        ->and($codigos(['proceso' => 'todos', 'estado' => ['ACTIVO']]))->toBe(['INS-2']);
});

test('list defaults to the current proceso and can filter by proceso modalidad and sede', function () {
    Carbon::setTestNow('2026-04-17 09:30:00');

    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    $contextoProcesoActual = crearContextoListadoInscripcion(9, 'ACTIVO');
    $contextoOtroProceso = crearContextoListadoInscripcion(10, 'ACTIVO');

    $contextoProcesoActual['proceso']->update([
        'fecha_inicio_pro' => '2026-04-01',
        'fecha_fin_pro' => '2026-04-30',
    ]);

    $contextoOtroProceso['proceso']->update([
        'fecha_inicio_pro' => '2026-01-01',
        'fecha_fin_pro' => '2026-02-28',
    ]);

    $codigos = fn (array $consulta): array => collect($this->actingAs($usuario)->get(route('inscripciones.index', $consulta))->inertiaProps('inscripciones.data'))->pluck('codigo')->all();

    $this->actingAs($usuario)
        ->get(route('inscripciones.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('filtros.proceso', (string) $contextoProcesoActual['proceso']->id_pro));

    expect($codigos([]))->toBe(['INS-9'])
        ->and($codigos(['proceso' => $contextoOtroProceso['proceso']->id_pro]))->toBe(['INS-10'])
        ->and($codigos(['proceso' => $contextoProcesoActual['proceso']->id_pro, 'modalidad' => $contextoProcesoActual['modalidad']->id_mad]))->toBe(['INS-9'])
        ->and($codigos(['proceso' => $contextoProcesoActual['proceso']->id_pro, 'sede' => $contextoProcesoActual['sede']->id_sed]))->toBe(['INS-9']);

    Carbon::setTestNow();
});

test('the list shows the applicant photo or the initials when there is none', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    $conFoto = crearContextoListadoInscripcion(1, 'ACTIVO');
    crearContextoListadoInscripcion(2, 'ACTIVO');
    $documento = $conFoto['persona']->numero_documento_per;
    FotoPostulante::query()->create(['numero_documento_fot' => $documento, 'archivo_fot' => "fotos/{$documento}.jpg"]);

    $filas = collect($this->actingAs($usuario)->get(route('inscripciones.index', ['proceso' => 'todos']))->inertiaProps('inscripciones.data'))->keyBy('codigo');

    expect($filas['INS-1']['foto'])->toStartWith(route('fotos.ver', $documento))
        ->and($filas['INS-2']['foto'])->toBeNull()
        ->and($filas['INS-2']['iniciales'])->not->toBe('');
});

test('the list and the detail say which inscripciones have a carnet', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    $apto = crearContextoListadoInscripcion(1, 'ACTIVO');
    crearContextoListadoInscripcion(2, 'PENDIENTE');

    $filas = collect($this->actingAs($usuario)->get(route('inscripciones.index', ['proceso' => 'todos']))->inertiaProps('inscripciones.data'))->keyBy('codigo');

    expect($filas['INS-1']['conCarnet'])->toBeTrue()
        ->and($filas['INS-2']['conCarnet'])->toBeFalse();

    $this->get(route('inscripciones.detalle', encode($apto['inscripcion']->id_ins)))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('inscripcion.conCarnet', true));
});

test('inscripciones summary shows counts by state', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    crearContextoListadoInscripcion(1, 'PENDIENTE');
    crearContextoListadoInscripcion(2, 'ACTIVO');
    crearContextoListadoInscripcion(3, 'ANULADO');

    $this->actingAs($usuario)
        ->get(route('inscripciones.index', ['proceso' => 'todos']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('resumen.total', 3)
            ->where('resumen.activas', 1)
            ->where('resumen.pendientes', 1)
            ->where('resumen.anuladas', 1));
});

test('authorized users can access inscripcion detail page', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    $contextoActivo = crearContextoListadoInscripcion(4, 'ACTIVO');

    $this->actingAs($usuario)
        ->get(route('inscripciones.detalle', encode($contextoActivo['inscripcion']->id_ins)))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('inscripciones/detalle')
            ->where('inscripcion.codigo', $contextoActivo['inscripcion']->codigo_ins)
            ->where('persona.documento', $contextoActivo['persona']->numero_documento_per)
            ->where('inscripcion.proceso', $contextoActivo['proceso']->nombre_pro)
            ->where('postulacion.aula', fn (string $aula): bool => str_contains($aula, $contextoActivo['aula']->nombre_aul)));
});

test('authorized users can access inscripcion detail page even when the inscripcion is pending or annulled', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    $contextoPendiente = crearContextoListadoInscripcion(41, 'PENDIENTE');
    $contextoAnulado = crearContextoListadoInscripcion(42, 'ANULADO');

    $this->actingAs($usuario)
        ->get(route('inscripciones.detalle', encode($contextoPendiente['inscripcion']->id_ins)))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('inscripcion.codigo', $contextoPendiente['inscripcion']->codigo_ins)->where('persona.documento', $contextoPendiente['persona']->numero_documento_per));

    $this->actingAs($usuario)
        ->get(route('inscripciones.detalle', encode($contextoAnulado['inscripcion']->id_ins)))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('inscripcion.estado', 'ANULADO')->where('persona.documento', $contextoAnulado['persona']->numero_documento_per));
});

test('list shows detail action for active and pending inscripciones and continue action for pending ones', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice', 'inscripcion_crear']);

    crearContextoListadoInscripcion(5, 'ACTIVO');
    crearContextoListadoInscripcion(6, 'PENDIENTE');

    $this->actingAs($usuario)
        ->get(route('inscripciones.index', ['proceso' => 'todos']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('inscripciones.data', fn ($filas): bool => collect($filas)->pluck('estado')->sort()->values()->all() === ['ACTIVO', 'PENDIENTE'])
            ->where('auth.permisos.claves', fn ($claves): bool => collect($claves)->contains('inscripcion_crear')));
});

test('report list does not show continue action when user lacks inscripcion crear permiso', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    crearContextoListadoInscripcion(61, 'PENDIENTE');

    $this->actingAs($usuario)
        ->get(route('inscripciones.index', ['proceso' => 'todos']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('auth.permisos.claves', fn ($claves): bool => ! collect($claves)->contains('inscripcion_crear')));
});

test('users can export inscripciones to excel preserving current filters', function () {
    Carbon::setTestNow('2026-04-17 09:30:00');
    Excel::fake();

    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice', 'inscripcion_exportar_excel']);

    $contextoPendiente = crearContextoListadoInscripcion(7, 'PENDIENTE');
    $contextoActivo = crearContextoListadoInscripcion(8, 'ACTIVO');

    $contextoPendiente['persona']->update([
        'solo_un_apellido_per' => true,
        'apellido_materno_per' => null,
        'fecha_nacimiento_per' => '2001-02-03',
        'sexo_per' => 'FEMENINO',
        'discapacidad_per' => false,
        'tipo_lengua_materna_per' => 'NATIVA',
        'direccion_per' => 'JR. LOS LAURELES 123',
        'celular_per' => '987654321',
    ]);

    $contextoPendiente['inscripcion']->update([
        'anio_graduacion_ins' => 2024,
        'veces_postula_unu_ins' => 1,
        'veces_postula_otras_ins' => 2,
        'observacion_ins' => 'Registro exportable',
    ]);

    $this->actingAs($usuario)->get(route('inscripciones.exportar', ['proceso' => 'todos', 'estado' => ['PENDIENTE']]));

    Excel::assertDownloaded('inscripciones-cepre-20260417-093000.xlsx', function (InscripcionesFormatoCepreExport $export): bool {
        $rows = $export->collection();

        expect($rows)->toHaveCount(1)
            ->and(array_slice($export->headings(), 0, 3))->toBe(['NRO_REG', 'FECHA_Y_HORA', 'CODIGO_TIPO_DOCUMENTO'])
            ->and($rows->first()[0])->toBe('INS-7')
            ->and($rows->first()[1])->toBe('20/03/2026 08:00:00')
            ->and($rows->first()[3])->toBe('7450007')
            ->and($rows->first()[4])->toBe(1)
            ->and($rows->first()[10])->toBe('F')
            ->and($rows->first()[22])->toBe(2024)
            ->and($rows->first()[27])->toBe(1)
            ->and($rows->first()[28])->toBe(2)
            ->and($rows->first()[35])->toBe('Registro exportable');

        return true;
    });

    Carbon::setTestNow();
});

test('the excel export lists inscripciones in registration order like the drive sheet', function () {
    Carbon::setTestNow('2026-04-17 09:30:00');
    Excel::fake();

    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice', 'inscripcion_exportar_excel']);
    crearContextoListadoInscripcion(20);
    crearContextoListadoInscripcion(21);

    $this->actingAs($usuario)->get(route('inscripciones.exportar', ['proceso' => 'todos']));

    Excel::assertDownloaded('inscripciones-cepre-20260417-093000.xlsx', function (InscripcionesFormatoCepreExport $export): bool {
        expect($export->collection()->pluck(0)->all())->toBe(['INS-20', 'INS-21']);

        return true;
    });

    Carbon::setTestNow();
});

test('users without export permiso cannot export inscripciones to excel', function () {
    Excel::fake();

    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice']);

    crearContextoListadoInscripcion(11, 'ACTIVO');

    $this->actingAs($usuario)
        ->get(route('inscripciones.exportar', ['proceso' => 'todos']))
        ->assertForbidden();
});

test('anular inscripcion libera el aula asignada', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice', 'inscripcion_estado']);

    $contextoActivo = crearContextoListadoInscripcion(90, 'ACTIVO');

    $this->actingAs($usuario)
        ->post(route('inscripciones.anular', encode($contextoActivo['inscripcion']->id_ins)), ['motivo' => 'corto'])
        ->assertSessionHasErrors(['motivo' => 'El motivo debe tener al menos 10 caracteres.']);

    $this->actingAs($usuario)
        ->post(route('inscripciones.anular', encode($contextoActivo['inscripcion']->id_ins)), ['motivo' => 'Anulación por desistimiento del postulante.'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Inscripción anulada correctamente.']);

    expect($contextoActivo['inscripcion']->fresh()->estado_ins->value)->toBe('ANULADO')
        ->and($contextoActivo['inscripcion']->fresh()->id_proceso_aula)->toBeNull();
});

test('una inscripcion NO APTO tambien se anula, pero no una ya anulada', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice', 'inscripcion_estado']);

    $contexto = crearContextoListadoInscripcion(92, 'PENDIENTE');
    $anular = fn () => $this->actingAs($usuario)
        ->post(route('inscripciones.anular', encode($contexto['inscripcion']->id_ins)), ['motivo' => 'Se retira sin completar el pago de la segunda cuota.']);

    $anular()->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Inscripción anulada correctamente.']);

    expect($contexto['inscripcion']->fresh()->estado_ins->value)->toBe('ANULADO')
        ->and($contexto['inscripcion']->fresh()->id_proceso_aula)->toBeNull();

    $anular()->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'error', 'message' => 'La inscripción ya está anulada.']);
});

test('no se puede asignar aula a una inscripcion anulada', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice', 'inscripcion_editar']);

    $contextoAnulado = crearContextoListadoInscripcion(91, 'ANULADO');

    $this->actingAs($usuario)
        ->getJson(route('inscripciones.aulas', encode($contextoAnulado['inscripcion']->id_ins)))
        ->assertUnprocessable()
        ->assertJson(['message' => 'No se puede asignar aula a una inscripción anulada.']);

    $this->actingAs($usuario)
        ->put(route('inscripciones.aula', encode($contextoAnulado['inscripcion']->id_ins)), ['aula' => $contextoAnulado['procesoAula']->id_pau])
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'error', 'message' => 'No se puede asignar aula a una inscripción anulada.']);
});

test('an aula with free capacity of the same proceso and turno can be assigned', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosInscripcion($usuario, ['inscripcion_indice', 'inscripcion_editar']);
    $contexto = crearContextoListadoInscripcion(92, 'ACTIVO');

    $this->actingAs($usuario)
        ->getJson(route('inscripciones.aulas', encode($contexto['inscripcion']->id_ins)))
        ->assertOk()
        ->assertJsonPath('actual', $contexto['procesoAula']->id_pau)
        ->assertJsonPath('aulas.0.id', $contexto['procesoAula']->id_pau);

    $contexto['inscripcion']->update(['id_proceso_aula' => null]);

    $this->actingAs($usuario)
        ->put(route('inscripciones.aula', encode($contexto['inscripcion']->id_ins)), ['aula' => $contexto['procesoAula']->id_pau])
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Aula asignada correctamente.']);

    expect($contexto['inscripcion']->fresh()->id_proceso_aula)->toBe($contexto['procesoAula']->id_pau);
});
