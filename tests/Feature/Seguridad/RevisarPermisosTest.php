<?php

use App\Models\Accion;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoModuloSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermisoModuloSeeder::class);
});

function permisoDelSistema(string $clave): Permiso
{
    return Permiso::query()->withTrashed()->where('clave_permiso', $clave)->firstOrFail();
}

function accionDe(Permiso $permiso, string $claveAccion): PermisoAccion
{
    return $permiso->permisoAcciones()->withTrashed()
        ->where('id_accion', Accion::query()->where('clave_accion', $claveAccion)->value('id_acc'))
        ->firstOrFail();
}

test('the permisos review passes when every system permiso is complete', function () {
    $this->artisan('cepre:revisar-permisos')
        ->expectsOutputToContain('Los 21 permisos del sistema están bien.')
        ->assertSuccessful();
});

test('the permisos review finds broken system permisos and repairs them without changing what each role has', function () {
    $cajero = Usuario::factory()->create();
    $rol = Rol::query()->create(['nombre_rol' => 'CAJERO', 'descripcion_rol' => 'Caja', 'estado_rol' => 'HABILITADO']);
    $cajero->roles()->attach($rol->id_rol);
    $pagos = permisoDelSistema('pago');
    $rol->permisoAcciones()->attach(accionDe($pagos, 'indice')->id_peracc);

    $pagos->update(['clave_permiso' => 'pagos']);
    $pagos->permisoAcciones()->with('accion')->get()
        ->each(fn (PermisoAccion $permisoAccion) => $permisoAccion->update(['clave_peracc' => "pagos_{$permisoAccion->accion->clave_accion}"]));
    permisoDelSistema('usuario')->update(['estado_permiso' => 'DESHABILITADO']);
    permisoDelSistema('sede')->delete();
    accionDe(permisoDelSistema('turno'), 'eliminar')->update(['estado_peracc' => 'DESHABILITADO']);
    accionDe(permisoDelSistema('carrera'), 'crear')->forceDelete();

    $this->actingAs($cajero)->get(route('pagos.index'))->assertForbidden();

    $this->artisan('cepre:revisar-permisos')
        ->expectsOutputToContain('Su clave cambió a «pagos».')
        ->expectsOutputToContain('Está deshabilitado.')
        ->expectsOutputToContain('Está eliminado.')
        ->expectsOutputToContain('La acción Eliminar está desmarcada.')
        ->expectsOutputToContain('Le falta la acción Crear.')
        ->expectsOutputToContain('5 permiso(s) del sistema con problemas.')
        ->assertFailed();

    $this->artisan('cepre:revisar-permisos', ['--reparar' => true])
        ->expectsOutputToContain('PAGOS recuperó su clave «pago» (tenía «pagos»)')
        ->expectsOutputToContain('Los 21 permisos del sistema están bien.')
        ->assertSuccessful();

    expect($pagos->refresh()->clave_permiso)->toBe('pago')
        ->and($pagos->permisoAcciones()->pluck('clave_peracc')->sort()->values()->all())
        ->toBe(['pago_crear', 'pago_editar', 'pago_eliminar', 'pago_estado', 'pago_exportar_excel', 'pago_indice'])
        ->and(permisoDelSistema('usuario')->estado_permiso->value)->toBe('HABILITADO')
        ->and(permisoDelSistema('sede')->trashed())->toBeFalse()
        ->and(accionDe(permisoDelSistema('turno'), 'eliminar')->estado_peracc->value)->toBe('HABILITADO')
        ->and(accionDe(permisoDelSistema('carrera'), 'crear')->clave_peracc)->toBe('carrera_crear')
        ->and($rol->permisoAcciones()->pluck('clave_peracc')->all())->toBe(['pago_indice']);

    $this->actingAs($cajero)->get(route('pagos.index'))->assertOk();
});

test('the permisos review lists the permisos the system does not use with the roles that have them', function () {
    $rol = Rol::query()->create(['nombre_rol' => 'CAJERO', 'descripcion_rol' => 'Caja', 'estado_rol' => 'HABILITADO']);
    $duplicado = Permiso::query()->create(['clave_permiso' => 'caja', 'nombre_permiso' => 'CAJA', 'estado_permiso' => 'HABILITADO']);
    $indice = $duplicado->permisoAcciones()->create([
        'id_accion' => Accion::query()->where('clave_accion', 'indice')->value('id_acc'),
        'clave_peracc' => 'caja_indice',
        'estado_peracc' => 'HABILITADO',
    ]);
    $rol->permisoAcciones()->attach($indice->id_peracc);

    $this->artisan('cepre:revisar-permisos')
        ->expectsOutputToContain('Otros permisos: el sistema no los usa')
        ->expectsOutputToContain('CAJERO')
        ->assertSuccessful();
});
