<?php

use App\Models\Carrera;
use App\Models\FotoPostulante;
use App\Models\ImportacionBanco;
use App\Models\ImportacionBancoDetalle;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\Proceso;
use App\Models\Sede;
use App\Models\Usuario;
use Database\Seeders\DevelopmentDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    Artisan::call('db:seed', ['--class' => DevelopmentDataSeeder::class, '--no-interaction' => true]);
    Artisan::call('cepre:datos-prueba');
});

/**
 * @return array<string, int>
 */
function configuracionDelProceso(): array
{
    return collect(['tbl_proceso', 'tbl_proceso_carrera', 'tbl_proceso_modalidad', 'tbl_proceso_aula', 'tbl_proceso_convenio', 'tbl_regla_pago', 'tbl_proceso_codigo_admision'])
        ->mapWithKeys(fn (string $tabla): array => [$tabla => DB::table($tabla)->count()])
        ->all();
}

it('removes the movements and keeps the processes, catalogs and users', function (): void {
    $usuarios = Usuario::query()->count();
    $configuracion = configuracionDelProceso();

    $this->artisan('cepre:limpiar-datos --sin-respaldo')
        ->expectsQuestion('Escriba BORRAR para continuar', 'BORRAR')
        ->expectsOutputToContain('Listo: se borraron')
        ->assertSuccessful();

    $disco = Storage::disk('local');

    expect(Inscripcion::withTrashed()->count())->toBe(0)
        ->and(DB::table('tbl_inscripcion_obligacion_pago')->count())->toBe(0)
        ->and(DB::table('tbl_inscripcion_pago')->count())->toBe(0)
        ->and(ImportacionBancoDetalle::withTrashed()->count())->toBe(0)
        ->and(ImportacionBanco::withTrashed()->count())->toBe(0)
        ->and(FotoPostulante::withTrashed()->count())->toBe(0)
        ->and(Persona::withTrashed()->count())->toBe(0)
        ->and(configuracionDelProceso())->toBe($configuracion)
        ->and(Usuario::query()->count())->toBe($usuarios)
        ->and($disco->allFiles('fotos'))->toBe([])
        ->and($disco->allFiles('beneficios'))->toBe([])
        ->and(collect($disco->allFiles('respaldos'))->filter(fn (string $ruta): bool => str_contains($ruta, '/fotos/')))->not->toBeEmpty();

    $respaldo = $disco->get(collect($disco->allFiles('respaldos'))->first(fn (string $ruta): bool => str_ends_with($ruta, 'datos-borrados.sql')));

    expect($respaldo)->toContain('INSERT INTO `tbl_persona`')
        ->and($respaldo)->toContain('INSERT INTO `tbl_inscripcion`')
        ->and(strpos($respaldo, 'INSERT INTO `tbl_persona`'))->toBeLessThan(strpos($respaldo, 'INSERT INTO `tbl_inscripcion`'));
});

it('also removes the processes and their configuration with --procesos', function (): void {
    $this->artisan('cepre:limpiar-datos --procesos --sin-respaldo')
        ->expectsQuestion('Escriba BORRAR para continuar', 'BORRAR')
        ->expectsOutputToContain('Siguiente paso: cree el proceso real')
        ->expectsOutputToContain('El carnet tiene el director ficticio de los datos de prueba')
        ->assertSuccessful();

    expect(array_sum(configuracionDelProceso()))->toBe(0)
        ->and(Proceso::withTrashed()->count())->toBe(0)
        ->and(Inscripcion::withTrashed()->count())->toBe(0)
        ->and(Sede::query()->count())->toBeGreaterThan(0)
        ->and(Carrera::query()->count())->toBeGreaterThan(0);
});

it('deletes nothing unless BORRAR is typed', function (): void {
    $inscripciones = Inscripcion::withTrashed()->count();

    $this->artisan('cepre:limpiar-datos --procesos --sin-respaldo')
        ->expectsQuestion('Escriba BORRAR para continuar', 'borrar')
        ->expectsOutput('No se borró nada.')
        ->assertSuccessful();

    expect(Inscripcion::withTrashed()->count())->toBe($inscripciones)
        ->and(Proceso::query()->count())->toBe(1);
});

it('asks before deleting when the database cannot be backed up', function (): void {
    $inscripciones = Inscripcion::withTrashed()->count();

    $this->artisan('cepre:limpiar-datos')
        ->expectsQuestion('Escriba BORRAR para continuar', 'BORRAR')
        ->expectsConfirmation('¿Continuar sin el respaldo completo de la base?', 'no')
        ->expectsOutput('No se borró nada.')
        ->assertFailed();

    expect(Inscripcion::withTrashed()->count())->toBe($inscripciones);
});
