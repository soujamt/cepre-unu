<?php

use App\Enums\EstadoImportacionBancoDetalle;
use App\Models\Accion;
use App\Models\ImportacionBanco;
use App\Models\ImportacionBancoDetalle;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Rol;
use App\Models\Usuario;
use App\Support\ImportacionBancoTxt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

function otorgarPermisosPago(Usuario $usuario, array $claves): void
{
    $rol = Rol::query()->create([
        'nombre_rol' => 'ROL '.Str::upper(Str::random(10)),
        'descripcion_rol' => 'Rol de pruebas',
        'estado_rol' => 'HABILITADO',
    ]);

    $usuario->roles()->attach($rol->id_rol);

    foreach ($claves as $clave) {
        $permisoClave = Str::beforeLast($clave, '_');
        $accionClave = Str::afterLast($clave, '_');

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

function crearTxtBancoValido(): string
{
    return collect([
        '0120154598244000PEN20260319001104410100008635',
        '02                              00047467212                                     0000000000450000000000000450000000000000000007799041670202603190204WNET ',
        '02                              00007450332LUCY BETTY FALCON ROJAS              00000000000300000000000000300000000000000000008170416762026031901068Y%G ',
        '03000000002000000000048000000000000048000000000000000000',
    ])
        ->map(fn (string $line): string => str_pad($line, 152, ' '))
        ->implode(PHP_EOL);
}

function crearTxtBancoConDetalleExistente(): string
{
    return collect([
        '0120154598244000PEN20260319001104410100008635',
        '02                              00047467212                                     0000000000450000000000000450000000000000000007799041670202603190204WNET ',
        '03000000001000000000045000000000000045000000000000000000',
    ])
        ->map(fn (string $line): string => str_pad($line, 152, ' '))
        ->implode(PHP_EOL);
}

function crearTxtBancoConDetalleDuplicadoInterno(): string
{
    return collect([
        '0120154598244000PEN20260319001104410100008635',
        '02                              00047467212                                     0000000000450000000000000450000000000000000007799041670202603190204WNET ',
        '02                              00047467212                                     0000000000450000000000000450000000000000000007799041670202603190204WNET ',
        '03000000002000000000090000000000000090000000000000000000',
    ])
        ->map(fn (string $line): string => str_pad($line, 152, ' '))
        ->implode(PHP_EOL);
}

test('authorized users can access pagos page', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice']);

    $this->actingAs($usuario)
        ->get(route('pagos.importaciones'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('pagos/importaciones')->has('importaciones.data')->where('previsualizacion', null));
});

test('authenticated users without permiso cannot access pagos page', function () {
    $usuario = Usuario::factory()->create();

    $this->actingAs($usuario)
        ->get(route('pagos.importaciones'))
        ->assertForbidden();
});

test('authorized users can import a valid bank txt file', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);

    $archivo = UploadedFile::fake()->createWithContent('REC10768.TXT', crearTxtBancoValido());

    $this->actingAs($usuario)
        ->post(route('pagos.importaciones.previsualizar'), ['archivo' => $archivo])
        ->assertSessionHasNoErrors();

    $this->actingAs($usuario)
        ->get(route('pagos.importaciones'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('previsualizacion.valido', true)
            ->where('previsualizacion.nombre_archivo', 'REC10768.TXT')
            ->has('previsualizacion.muestra', 2)
            ->missing('previsualizacion.detalles'));

    $this->actingAs($usuario)
        ->post(route('pagos.importaciones.confirmar'))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Archivo TXT importado correctamente.'])
        ->assertSessionMissing('importacion_banco.previsualizacion');

    $importacion = ImportacionBanco::query()->first();

    expect($importacion)->not->toBeNull();
    expect($importacion?->nombre_archivo_iba)->toBe('REC10768.TXT');
    expect($importacion?->moneda_iba)->toBe('PEN');
    expect($importacion?->fecha_lote_iba?->toDateString())->toBe('2026-03-19');
    expect($importacion?->total_registros_iba)->toBe(2);
    expect((float) $importacion?->total_monto_iba)->toBe(480.0);
    expect($importacion?->estado_iba->value)->toBe('PROCESADO');
    expect($importacion?->detalles()->count())->toBe(2);

    $this->assertDatabaseHas('tbl_importacion_banco_detalle', [
        'id_importacion_banco' => $importacion?->id_iba,
        'numero_documento_ibd' => '47467212',
        'numero_operacion_raw_ibd' => '7799041670',
        'numero_operacion_visible_ibd' => '41670',
        'numero_operacion_ibd' => '7799041670',
        'codigo_oficina_ibd' => '0204',
        'codigo_canal_ibd' => 'WNET',
        'monto_ibd' => 450.00,
        'estado_ibd' => 'PENDIENTE',
    ]);

    $this->assertDatabaseHas('tbl_importacion_banco_detalle', [
        'id_importacion_banco' => $importacion?->id_iba,
        'numero_documento_ibd' => '7450332',
        'nombre_depositante_ibd' => 'LUCY BETTY FALCON ROJAS',
        'numero_operacion_raw_ibd' => '817041676',
        'numero_operacion_visible_ibd' => '41676',
        'numero_operacion_ibd' => '817041676',
        'codigo_oficina_ibd' => '01068',
        'codigo_canal_ibd' => 'Y%G',
        'monto_ibd' => 30.00,
        'estado_ibd' => 'PENDIENTE',
    ]);

    $this->actingAs($usuario)
        ->get(route('pagos.importaciones', ['importacion' => $importacion?->id_iba]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('detalle.pagos', fn ($pagos): bool => collect($pagos)->contains('documento', '07450332')));
});

test('the same txt file cannot be imported twice', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);

    $this->actingAs($usuario);

    $this->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC10768.TXT', crearTxtBancoValido())]);
    $this->post(route('pagos.importaciones.confirmar'));

    $this->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC10768-COPIA.TXT', crearTxtBancoValido())])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'warning', 'message' => 'Este archivo TXT ya fue importado anteriormente.'])
        ->assertSessionMissing('importacion_banco.previsualizacion');

    expect(ImportacionBanco::query()->count())->toBe(1);
    expect(ImportacionBanco::query()->first()?->detalles()->count())->toBe(2);
});

test('invalid txt files are rejected without creating imports', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);

    $this->actingAs($usuario);

    $this->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC-INVALIDO.TXT', 'contenido invalido')])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast.type', 'error');

    expect(ImportacionBanco::query()->count())->toBe(0);
});

test('txt imports with inconsistent totals are rejected before creating imports', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);

    $contenidoObservado = collect([
        '0120154598244000PEN20260319001104410100008635',
        '02                              00047467212                                     0000000000450000000000000450000000000000000007799041670202603190204WNET ',
        '03000000001000000000040000000000000040000000000000000000',
    ])
        ->map(fn (string $line): string => str_pad($line, 152, ' '))
        ->implode(PHP_EOL);

    $this->actingAs($usuario);

    $this->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC-OBSERVADO.TXT', $contenidoObservado)])
        ->assertSessionHas('importacion_banco.previsualizacion.valido', false);

    $this->get(route('pagos.importaciones'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('previsualizacion', function ($previsualizacion): bool {
            $json = json_encode($previsualizacion, JSON_UNESCAPED_UNICODE);

            return str_contains($json, 'El monto total no cuadra');
        }));

    $this->post(route('pagos.importaciones.confirmar'))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'warning', 'message' => 'No se puede importar un TXT con observaciones.']);

    expect(ImportacionBanco::query()->count())->toBe(0);
});

test('txt imports with details already imported are rejected before creating duplicate payments', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);

    $this->actingAs($usuario);

    $this->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC10768.TXT', crearTxtBancoValido())]);
    $this->post(route('pagos.importaciones.confirmar'))->assertSessionHasNoErrors();

    $this->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC10769.TXT', crearTxtBancoConDetalleExistente())])
        ->assertSessionHas('importacion_banco.previsualizacion.valido', false);

    $this->get(route('pagos.importaciones'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('previsualizacion', function ($previsualizacion): bool {
            $json = json_encode($previsualizacion, JSON_UNESCAPED_UNICODE);

            return str_contains($json, 'Ya importado') && str_contains($json, '41670');
        }));

    $this->post(route('pagos.importaciones.confirmar'))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'warning', 'message' => 'No se puede importar un TXT con observaciones.']);

    expect(ImportacionBanco::query()->count())->toBe(1);
});

test('txt imports with duplicate details in the same file are rejected before creating payments', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);

    $this->actingAs($usuario);

    $this->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC-DUPLICADO.TXT', crearTxtBancoConDetalleDuplicadoInterno())])
        ->assertSessionHas('importacion_banco.previsualizacion.valido', false);

    $this->get(route('pagos.importaciones'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('previsualizacion', function ($previsualizacion): bool {
            $json = json_encode($previsualizacion, JSON_UNESCAPED_UNICODE);

            return str_contains($json, 'Duplicado en el TXT') && str_contains($json, '41670');
        }));

    $this->post(route('pagos.importaciones.confirmar'))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'warning', 'message' => 'No se puede importar un TXT con observaciones.']);

    expect(ImportacionBanco::query()->count())->toBe(0);
});

/**
 * Importa el TXT de prueba con un usuario que puede importar y eliminar pagos.
 */
function importarLoteDePrueba(Usuario $usuario): ImportacionBanco
{
    test()->actingAs($usuario)
        ->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC10768.TXT', crearTxtBancoValido())]);
    test()->actingAs($usuario)->post(route('pagos.importaciones.confirmar'));

    return ImportacionBanco::query()->firstOrFail();
}

test('a txt lote whose payments are all free can be deleted and imported again', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear', 'pago_eliminar']);
    $importacion = importarLoteDePrueba($usuario);
    $pagos = $importacion->detalles()->pluck('id_ibd');

    $this->actingAs($usuario)
        ->delete(route('pagos.importaciones.destroy', $importacion))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Lote REC10768.TXT eliminado con sus 2 pago(s).']);

    $this->assertSoftDeleted('tbl_importacion_banco', ['id_iba' => $importacion->id_iba], deletedAtColumn: 'eliminado_en');
    $pagos->each(fn (int $id) => $this->assertSoftDeleted('tbl_importacion_banco_detalle', ['id_ibd' => $id, 'id_usuario_eliminador' => $usuario->id_usu], deletedAtColumn: 'eliminado_en'));

    $this->actingAs($usuario)
        ->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC10768.TXT', crearTxtBancoValido())])
        ->assertSessionHas('importacion_banco.previsualizacion.valido', true);
    $this->actingAs($usuario)
        ->post(route('pagos.importaciones.confirmar'))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Archivo TXT importado correctamente.']);

    expect(ImportacionBanco::query()->count())->toBe(1)
        ->and(ImportacionBancoDetalle::query()->count())->toBe(2);
});

test('a txt lote with a payment already used in an inscription cannot be deleted', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear', 'pago_eliminar']);
    $importacion = importarLoteDePrueba($usuario);
    $importacion->detalles()->firstOrFail()->update(['estado_ibd' => EstadoImportacionBancoDetalle::Asociado->value]);

    $this->actingAs($usuario)
        ->delete(route('pagos.importaciones.destroy', $importacion))
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', [
            'type' => 'error',
            'message' => 'No se puede eliminar el lote REC10768.TXT: 1 de sus pagos ya se usaron en inscripciones. Sus pagos libres se pueden eliminar uno por uno en Pagos.',
        ]);

    expect($importacion->fresh()?->trashed())->toBeFalse()
        ->and($importacion->detalles()->count())->toBe(2);
});

test('a payment whose dni was corrected is still recognized when another txt brings it again', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear', 'pago_editar']);
    importarLoteDePrueba($usuario);
    $pago = ImportacionBancoDetalle::query()->where('numero_documento_ibd', '47467212')->firstOrFail();

    $this->actingAs($usuario)
        ->put(route('pagos.dni', $pago), ['dni' => '71234567', 'observacion' => 'pagó con el dni de su madre'])
        ->assertSessionHasNoErrors();

    $this->actingAs($usuario)
        ->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC10769.TXT', crearTxtBancoConDetalleExistente())])
        ->assertSessionHas('importacion_banco.previsualizacion.valido', false);

    expect(ImportacionBancoDetalle::query()->count())->toBe(2);
});

test('deleting a txt lote requires the permission to delete payments', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);
    $importacion = importarLoteDePrueba($usuario);

    $this->actingAs($usuario)
        ->delete(route('pagos.importaciones.destroy', $importacion))
        ->assertForbidden();

    expect($importacion->detalles()->count())->toBe(2);
});

test('txt payments are registered with the configured ubicacion and keep it when it changes', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear', 'pago_editar']);

    $this->actingAs($usuario)
        ->get(route('pagos.importaciones'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('ubicacionTxt', ImportacionBancoTxt::UBICACION_POR_DEFECTO));

    importarLoteDePrueba($usuario);

    expect(ImportacionBancoDetalle::query()->pluck('ubicacion_ibd')->unique()->all())->toBe([ImportacionBancoTxt::UBICACION_POR_DEFECTO])
        ->and(ImportacionBancoDetalle::query()->pluck('origen_ibd')->unique()->all())->toBe(['TXT']);

    $this->actingAs($usuario)
        ->put(route('pagos.importaciones.ubicacion'), ['ubicacion' => '  Recaudación   BBVA N° 99999 '])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'success', 'message' => 'Los próximos TXT se registrarán con la ubicación RECAUDACIÓN BBVA N° 99999.']);

    expect(ImportacionBancoTxt::ubicacion())->toBe('RECAUDACIÓN BBVA N° 99999');

    $this->actingAs($usuario)
        ->post(route('pagos.importaciones.previsualizar'), ['archivo' => UploadedFile::fake()->createWithContent('REC20000.TXT', crearTxtBancoNuevo())]);
    $this->actingAs($usuario)
        ->post(route('pagos.importaciones.confirmar'))
        ->assertSessionHasNoErrors();

    $nuevo = ImportacionBanco::query()->where('nombre_archivo_iba', 'REC20000.TXT')->firstOrFail();

    expect($nuevo->detalles()->pluck('ubicacion_ibd')->all())->toBe(['RECAUDACIÓN BBVA N° 99999'])
        ->and(ImportacionBancoDetalle::query()->where('id_importacion_banco', '!=', $nuevo->id_iba)->pluck('ubicacion_ibd')->unique()->all())
        ->toBe([ImportacionBancoTxt::UBICACION_POR_DEFECTO]);
});

test('changing the txt ubicacion requires it and the permission to edit payments', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_editar']);

    $this->actingAs($usuario)
        ->put(route('pagos.importaciones.ubicacion'), ['ubicacion' => '   '])
        ->assertSessionHasErrors(['ubicacion' => 'Indique la ubicación de los pagos del TXT.']);

    $sinPermiso = Usuario::factory()->create();
    otorgarPermisosPago($sinPermiso, ['pago_indice', 'pago_crear']);

    $this->actingAs($sinPermiso)
        ->put(route('pagos.importaciones.ubicacion'), ['ubicacion' => 'OTRA CUENTA'])
        ->assertForbidden();

    expect(ImportacionBancoTxt::ubicacion())->toBe(ImportacionBancoTxt::UBICACION_POR_DEFECTO);
});

test('the migration completes the ubicacion of txt payments that were imported without it', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosPago($usuario, ['pago_indice', 'pago_crear']);
    importarLoteDePrueba($usuario);
    ImportacionBancoDetalle::query()->update(['ubicacion_ibd' => null]);
    $manual = ImportacionBancoDetalle::query()->firstOrFail()->replicate()->fill([
        'id_importacion_banco' => null,
        'origen_ibd' => 'MANUAL',
        'numero_operacion_ibd' => '55555',
        'ubicacion_ibd' => 'ADMISIÓN',
    ]);
    $manual->save();

    (require database_path('migrations/2026_12_14_130740_completar_ubicacion_de_pagos_del_txt.php'))->up();

    expect(ImportacionBancoDetalle::query()->where('origen_ibd', 'TXT')->pluck('ubicacion_ibd')->unique()->all())->toBe(['RECAUDACIÓN BBVA N° 13248'])
        ->and($manual->fresh()?->ubicacion_ibd)->toBe('ADMISIÓN');
});

/**
 * TXT con un solo pago que no está en el TXT de prueba principal.
 */
function crearTxtBancoNuevo(): string
{
    return collect([
        '0120154598244000PEN20260320001104410100008635',
        '02                              00071234567                                     0000000000500000000000000500000000000000000007799050001202603200204WNET ',
        '03000000001000000000050000000000000050000000000000000000',
    ])
        ->map(fn (string $line): string => str_pad($line, 152, ' '))
        ->implode(PHP_EOL);
}
