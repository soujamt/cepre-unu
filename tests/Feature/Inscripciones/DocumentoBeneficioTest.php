<?php

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoObligacionPago;
use App\Models\Accion;
use App\Models\Inscripcion;
use App\Models\InscripcionObligacionPago;
use App\Models\ModalidadAdmision;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\ProcesoCarrera;
use App\Models\ReglaPago;
use App\Models\Rol;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Usuario;
use App\Support\Inscripcion\DocumentoBeneficio;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach ([
        TurnoSeeder::class, TipoDocumentoSeeder::class, ConceptoPagoSeeder::class, PaisSeeder::class, UbigeoSeeder::class, SedeSeeder::class,
        CarreraSeeder::class, ModalidadAdmisionSeeder::class, ConfiguracionAcademicaInicialSeeder::class,
    ] as $seeder) {
        Artisan::call('db:seed', ['--class' => $seeder, '--no-interaction' => true]);
    }
});

function usuarioConPermisosBeneficio(array $claves): Usuario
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

/**
 * Inscripción activa con la modalidad de pago del concepto indicado (BECA_ACA pide resolución,
 * PAR_UNU pide constancia), sin documento escaneado.
 */
function inscripcionConBeneficio(string $concepto, string $dni, string $numeroDocumento): InscripcionObligacionPago
{
    $procesoCarrera = ProcesoCarrera::query()->orderBy('id_pca')->firstOrFail();
    $persona = Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->where('longitud_minima_tdo', 8)->value('id_tdo'),
        'numero_documento_per' => $dni,
        'solo_un_apellido_per' => false,
        'apellido_paterno_per' => 'CHANG',
        'apellido_materno_per' => 'MERA',
        'nombres_per' => 'JACKIE',
        'id_pais_nacimiento' => Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'),
        'estado_per' => 'HABILITADO',
    ]);
    $inscripcion = Inscripcion::query()->create([
        'codigo_ins' => 'BEN-'.$dni,
        'id_persona' => $persona->id_per,
        'id_proceso' => $procesoCarrera->id_proceso,
        'id_sede' => $procesoCarrera->id_sede,
        'id_modalidad_admision' => ModalidadAdmision::query()->where('codigo_mad', 'ORD')->value('id_mad'),
        'id_carrera' => $procesoCarrera->id_carrera,
        'id_turno' => Turno::query()->where('codigo_tur', 'MAN')->value('id_tur'),
        'fecha_inscripcion_ins' => now(),
        'estado_ins' => EstadoInscripcion::Activo->value,
    ]);
    $regla = ReglaPago::query()->whereHas('conceptoPago', fn ($query) => $query->where('codigo_cpg', $concepto))->firstOrFail();

    $obligacion = new InscripcionObligacionPago([
        'id_inscripcion' => $inscripcion->id_ins,
        'id_regla_pago' => $regla->id_rpa,
        'monto_total_iop' => $regla->monto_total_rpa,
        'numero_cuotas_iop' => 1,
        'numero_documento_beneficio_iop' => $numeroDocumento,
        'estado_iop' => $regla->esSinCosto() ? EstadoObligacionPago::Exonerado->value : EstadoObligacionPago::Pagado->value,
    ]);
    $obligacion->monto_pagado_iop = $regla->monto_total_rpa;
    $obligacion->saldo_iop = 0;
    $obligacion->save();

    return $obligacion;
}

test('the detail shows the benefit document and warns when the scan is missing', function () {
    $obligacion = inscripcionConBeneficio('BECA_ACA', '46027810', 'RES-0457-2026');
    $inscripcion = encode($obligacion->id_inscripcion);

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_indice']))
        ->get(route('inscripciones.detalle', $inscripcion))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('inscripcion.faltaDocumento', true)
            ->where('obligaciones.0.documento', ['tipo' => 'N° DE RESOLUCIÓN', 'nombre' => 'resolución', 'numero' => 'RES-0457-2026', 'url' => null]));
});

test('staff uploads the scanned document from the detail and can open it', function () {
    Storage::fake('local');
    $obligacion = inscripcionConBeneficio('BECA_ACA', '46027811', 'RES-0457-2026');
    $inscripcion = encode($obligacion->id_inscripcion);

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_indice', 'inscripcion_editar']))
        ->post(route('inscripciones.beneficio.guardar', [$inscripcion, $obligacion->id_iop]), [
            'numero' => 'res-0458-2026',
            'documento' => UploadedFile::fake()->create('resolucion.pdf', 400, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Resolución escaneada guardada.']);

    $obligacion->refresh();
    $ruta = "beneficios/2026-I/BEN-46027811-{$obligacion->id_iop}.pdf";

    expect($obligacion->numero_documento_beneficio_iop)->toBe('RES-0458-2026')
        ->and($obligacion->archivo_documento_beneficio_iop)->toBe($ruta);
    Storage::disk('local')->assertExists($ruta);

    $this->get(route('inscripciones.beneficio', [$inscripcion, $obligacion->id_iop]))
        ->assertOk()
        ->assertHeader('content-disposition', 'inline; filename=resolucion-BEN-46027811.pdf');
});

test('replacing the scanned document removes the previous file', function () {
    Storage::fake('local');
    $obligacion = inscripcionConBeneficio('BECA_ACA', '46027812', 'RES-0457-2026');
    Storage::disk('local')->put('beneficios/2026-I/anterior.jpg', 'imagen');
    $obligacion->update(['archivo_documento_beneficio_iop' => 'beneficios/2026-I/anterior.jpg']);

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_editar']))
        ->post(route('inscripciones.beneficio.guardar', [encode($obligacion->id_inscripcion), $obligacion->id_iop]), [
            'numero' => 'RES-0457-2026',
            'documento' => UploadedFile::fake()->create('resolucion.pdf', 400, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing('beneficios/2026-I/anterior.jpg');
    Storage::disk('local')->assertExists($obligacion->refresh()->archivo_documento_beneficio_iop);
});

test('the scanned document must be a pdf or an image of up to 5 mb', function (UploadedFile $archivo, string $mensaje) {
    Storage::fake('local');
    $obligacion = inscripcionConBeneficio('BECA_ACA', '46027813', 'RES-0457-2026');

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_editar']))
        ->post(route('inscripciones.beneficio.guardar', [encode($obligacion->id_inscripcion), $obligacion->id_iop]), ['numero' => 'RES-0457-2026', 'documento' => $archivo])
        ->assertSessionHasErrors(['documento' => $mensaje]);

    expect($obligacion->refresh()->archivo_documento_beneficio_iop)->toBeNull();
})->with([
    'otro tipo' => [fn () => UploadedFile::fake()->create('constancia.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'), 'El documento debe ser PDF, JPG o PNG.'],
    'muy pesado' => [fn () => UploadedFile::fake()->create('constancia.pdf', 6000, 'application/pdf'), 'El documento no debe pesar más de 5 MB.'],
]);

test('a constancia of another postulante cannot be uploaded', function () {
    Storage::fake('local');
    inscripcionConBeneficio('PAR_UNU', '46027814', '020-2026');
    $obligacion = inscripcionConBeneficio('PAR_UNU', '46027815', '021-2026');

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_editar']))
        ->post(route('inscripciones.beneficio.guardar', [encode($obligacion->id_inscripcion), $obligacion->id_iop]), [
            'numero' => '020-2026',
            'documento' => UploadedFile::fake()->create('constancia.pdf', 400, 'application/pdf'),
        ])
        ->assertSessionHasErrors(['numero' => 'La constancia 020-2026 ya se usó en la inscripción BEN-46027814 de otro postulante.']);
});

test('only users who edit inscripciones upload benefit documents', function () {
    Storage::fake('local');
    $obligacion = inscripcionConBeneficio('BECA_ACA', '46027816', 'RES-0457-2026');

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_indice']))
        ->post(route('inscripciones.beneficio.guardar', [encode($obligacion->id_inscripcion), $obligacion->id_iop]), [
            'numero' => 'RES-0457-2026',
            'documento' => UploadedFile::fake()->create('resolucion.pdf', 400, 'application/pdf'),
        ])
        ->assertForbidden();

    expect($obligacion->refresh()->archivo_documento_beneficio_iop)->toBeNull();
});

test('a benefit document is only served through its own inscripcion', function () {
    Storage::fake('local');
    $obligacion = inscripcionConBeneficio('BECA_ACA', '46027817', 'RES-0457-2026');
    $otra = inscripcionConBeneficio('BECA_ACA', '46027818', 'RES-0459-2026');
    Storage::disk('local')->put('beneficios/2026-I/otra.pdf', '%PDF-1.4');
    $otra->update(['archivo_documento_beneficio_iop' => 'beneficios/2026-I/otra.pdf']);

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_indice']))
        ->get(route('inscripciones.beneficio', [encode($obligacion->id_inscripcion), $otra->id_iop]))
        ->assertNotFound();
});

test('an inscripcion in review is not approved until its scanned document is uploaded', function () {
    Storage::fake('local');
    $obligacion = inscripcionConBeneficio('PAR_UNU', '46027819', '020-2026');
    $obligacion->inscripcion->update(['estado_ins' => EstadoInscripcion::Pendiente->value, 'requiere_revision_ins' => true, 'origen_ins' => 'PORTAL']);
    $inscripcion = encode($obligacion->id_inscripcion);

    $this->actingAs(usuarioConPermisosBeneficio(['inscripcion_estado', 'inscripcion_editar']))
        ->post(route('inscripciones.aprobar', $inscripcion))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'warning', 'message' => 'Antes de aprobar, suba la constancia escaneada en el detalle de la inscripción.']);

    expect($obligacion->inscripcion->refresh()->enRevision())->toBeTrue();

    $this->post(route('inscripciones.beneficio.guardar', [$inscripcion, $obligacion->id_iop]), [
        'numero' => '020-2026',
        'documento' => UploadedFile::fake()->create('constancia.pdf', 400, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $this->post(route('inscripciones.aprobar', $inscripcion))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Inscripción BEN-46027819 aprobada.']);

    expect($obligacion->inscripcion->refresh()->estado_ins)->toBe(EstadoInscripcion::Activo);
});

test('temporary documents of unfinished wizards are deleted after a day', function () {
    Storage::fake('local');
    $disco = Storage::disk('local');
    $disco->put(DocumentoBeneficio::TEMPORALES.'/viejo.pdf', 'pdf');
    $disco->put(DocumentoBeneficio::TEMPORALES.'/reciente.pdf', 'pdf');
    touch($disco->path(DocumentoBeneficio::TEMPORALES.'/viejo.pdf'), now()->subHours(25)->getTimestamp());

    expect(app(DocumentoBeneficio::class)->limpiarTemporales())->toBe(1);

    $disco->assertMissing(DocumentoBeneficio::TEMPORALES.'/viejo.pdf');
    $disco->assertExists(DocumentoBeneficio::TEMPORALES.'/reciente.pdf');
});
