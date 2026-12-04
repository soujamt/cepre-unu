<?php

use App\Models\Accion;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['novedades.versiones' => [
        [
            'version' => '2.0',
            'fecha' => '2026-12-02',
            'titulo' => 'Versión de prueba',
            'resumen' => 'Cambios de prueba.',
            'cambios' => [
                ['titulo' => 'Turnos con aulas', 'modulo' => 'Mantenedores', 'descripcion' => 'Detalle.', 'pasos' => ['Abra Turnos.'], 'ruta' => 'turnos.index', 'permiso' => 'turno_indice'],
                ['titulo' => 'Para todos', 'descripcion' => 'Lo ven todos.'],
                ['titulo' => 'Aulas virtuales', 'descripcion' => 'Solo con permiso de aulas.', 'ruta' => 'mantenedor-aulas.index', 'permiso' => 'aula_indice'],
            ],
        ],
        [
            'version' => '1.0',
            'fecha' => '2026-11-18',
            'titulo' => 'Versión anterior',
            'resumen' => '',
            'cambios' => [
                ['titulo' => 'Solo aulas', 'descripcion' => 'Solo con permiso de aulas.', 'permiso' => 'aula_indice'],
            ],
        ],
    ]]);
});

/**
 * @param  list<string>  $claves
 */
function usuarioDeNovedades(array $claves = [], string $nombreRol = ''): Usuario
{
    $usuario = Usuario::factory()->create();
    $rol = Rol::query()->create([
        'nombre_rol' => $nombreRol !== '' ? $nombreRol : 'ROL '.Str::upper(Str::random(8)),
        'descripcion_rol' => 'Rol de pruebas',
        'estado_rol' => 'HABILITADO',
    ]);
    $usuario->roles()->attach($rol->id_rol);

    foreach ($claves as $clave) {
        $permiso = Permiso::query()->firstOrCreate(
            ['clave_permiso' => Str::beforeLast($clave, '_')],
            ['nombre_permiso' => Str::upper($clave), 'estado_permiso' => 'HABILITADO'],
        );
        $accion = Accion::query()->where('clave_accion', Str::afterLast($clave, '_'))->firstOrFail();
        $permisoAccion = PermisoAccion::query()->updateOrCreate(
            ['id_permiso' => $permiso->id_permiso, 'id_accion' => $accion->id_acc],
            ['clave_peracc' => $clave, 'estado_peracc' => 'HABILITADO', 'eliminado_en' => null],
        );
        $rol->permisoAcciones()->syncWithoutDetaching([$permisoAccion->id_peracc]);
    }

    return $usuario;
}

it('lists each version with only the changes the user can open', function (): void {
    $this->actingAs(usuarioDeNovedades(['turno_indice']))
        ->get(route('novedades.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('novedades')
            ->has('versiones', 1)
            ->where('versiones.0.version', '2.0')
            ->where('versiones.0.fecha', '02/12/2026')
            ->where('versiones.0.actual', true)
            ->has('versiones.0.cambios', 2)
            ->where('versiones.0.cambios.0', [
                'titulo' => 'Turnos con aulas',
                'modulo' => 'Mantenedores',
                'descripcion' => 'Detalle.',
                'pasos' => ['Abra Turnos.'],
                'enlace' => route('turnos.index'),
                'captura' => null,
            ])
            ->where('versiones.0.cambios.1.titulo', 'Para todos')
            ->where('versiones.0.cambios.1.enlace', null));
});

it('sends the screenshot of a change with its size and the marks of its steps', function (): void {
    config(['novedades.versiones.0.cambios' => [
        [
            'titulo' => 'Con captura',
            'descripcion' => 'Se ve en la imagen.',
            'pasos' => ['Paso uno.', 'Paso dos.'],
            'captura' => [
                'imagen' => 'media/logo_unu.png',
                'descripcion' => 'Logo de la universidad.',
                'marcas' => [['paso' => 2, 'x' => 40, 'y' => 12.5]],
            ],
        ],
        [
            'titulo' => 'Captura que no existe',
            'descripcion' => 'Sin imagen no se envía la captura.',
            'captura' => ['imagen' => 'novedades/no-existe.webp', 'descripcion' => 'Nada.'],
        ],
    ]]);

    $this->actingAs(usuarioDeNovedades())
        ->get(route('novedades.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('versiones.0.cambios.0.captura.url', fn (string $url): bool => str_starts_with($url, asset('assets/media/logo_unu.png').'?v='))
            ->where('versiones.0.cambios.0.captura.descripcion', 'Logo de la universidad.')
            ->where('versiones.0.cambios.0.captura.ancho', 495)
            ->where('versiones.0.cambios.0.captura.alto', 600)
            ->where('versiones.0.cambios.0.captura.marcas', [['paso' => 2, 'x' => 40, 'y' => 12.5]])
            ->where('versiones.0.cambios.1.captura', null));
});

it('shows every change and version to an administrator', function (): void {
    $this->actingAs(usuarioDeNovedades([], 'ADMINISTRADOR'))
        ->get(route('novedades.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('versiones', 2)
            ->has('versiones.0.cambios', 3)
            ->where('versiones.1.actual', false));
});

it('marks the current version as seen when the user opens the page', function (): void {
    $usuario = usuarioDeNovedades();

    $this->actingAs($usuario)->get(route('novedades.index'))->assertOk();

    expect($usuario->refresh()->version_novedades_vista_usu)->toBe('2.0');
});

it('shares the current version and its novedades until the user closes the notice', function (): void {
    $usuario = usuarioDeNovedades();
    $actualizadoEn = $usuario->actualizado_en;

    $this->actingAs($usuario)
        ->get(route('dev.componentes'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('app.version', '2.0')
            ->where('novedades.version', '2.0')
            ->where('novedades.cambios', fn ($cambios): bool => collect($cambios)->pluck('titulo')->all() === ['Para todos']));

    $this->travel(5)->minutes();

    $this->actingAs($usuario)
        ->from(route('dev.componentes'))
        ->post(route('novedades.vistas'))
        ->assertRedirect(route('dev.componentes'));

    $usuario->refresh();
    expect($usuario->version_novedades_vista_usu)->toBe('2.0')
        ->and($usuario->actualizado_en->equalTo($actualizadoEn))->toBeTrue()
        ->and($usuario->id_usuario_actualizador)->toBeNull();

    $this->actingAs($usuario)
        ->get(route('dev.componentes'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('novedades', null));
});

it('shows the notice again when a new version is published', function (): void {
    $usuario = usuarioDeNovedades();
    $usuario->forceFill(['version_novedades_vista_usu' => '1.0'])->save();

    $this->actingAs($usuario)
        ->get(route('dev.componentes'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('novedades.version', '2.0'));
});

it('does not show the notice when no change of the current version applies to the user', function (): void {
    config(['novedades.versiones.0.cambios' => [
        ['titulo' => 'Aulas virtuales', 'descripcion' => 'Solo con permiso de aulas.', 'permiso' => 'aula_indice'],
    ]]);

    $this->actingAs(usuarioDeNovedades(['turno_indice']))
        ->get(route('dev.componentes'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('novedades', null));
});

it('redirects guests to the login page', function (): void {
    $this->get(route('novedades.index'))->assertRedirect(route('login'));
    $this->post(route('novedades.vistas'))->assertRedirect(route('login'));
});

it('publishes novedades whose links point to existing screens', function (): void {
    config(['novedades' => require config_path('novedades.php')]);

    $this->actingAs(usuarioDeNovedades([], 'ADMINISTRADOR'))
        ->get(route('novedades.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('versiones.0.version', config('novedades.versiones.0.version'))
            ->where('versiones.0.actual', true)
            ->where('versiones', fn ($versiones): bool => collect($versiones)->every(fn (array $version): bool => count($version['cambios']) > 0)));
});

it('publishes screenshots that exist and marks that point to real steps', function (): void {
    $cambios = collect(require config_path('novedades.php'))
        ->pipe(fn ($novedades) => collect($novedades['versiones']))
        ->flatMap(fn (array $version): array => $version['cambios'])
        ->filter(fn (array $cambio): bool => isset($cambio['captura']));

    expect($cambios)->not->toBeEmpty();

    $cambios->each(function (array $cambio): void {
        $captura = $cambio['captura'];

        expect(public_path('assets/'.$captura['imagen']))->toBeFile()
            ->and($captura['descripcion'])->not->toBe('');

        foreach ($captura['marcas'] ?? [] as $marca) {
            expect($marca['paso'])->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(count($cambio['pasos'] ?? []))
                ->and($marca['x'])->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(100)
                ->and($marca['y'])->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(100);
        }
    });
});
