<?php

use App\Models\Inscripcion;
use App\Models\Sede;
use App\Support\GeneradorCodigoInscripcion;
use Database\Seeders\DevelopmentDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => DevelopmentDataSeeder::class, '--no-interaction' => true]);
});

/**
 * Le da a la inscripción el siguiente número de registro, como al registrarla.
 */
function numerarInscripcion(Inscripcion $inscripcion): string
{
    $codigo = app(GeneradorCodigoInscripcion::class)->generar($inscripcion);
    $inscripcion->update(['codigo_ins' => $codigo]);

    return $codigo;
}

test('the code combines the year and period of the proceso, the two digits of the sede and its correlative', function () {
    [$primera, $segunda, $tercera] = Inscripcion::query()->orderBy('id_ins')->take(3)->get();
    $sede = Sede::query()->where('numero_sed', 1)->firstOrFail();
    Inscripcion::query()->whereKey([$primera->id_ins, $segunda->id_ins, $tercera->id_ins])->update(['id_sede' => $sede->id_sed]);

    expect(numerarInscripcion($primera->fresh()))->toBe('261010001')
        ->and(numerarInscripcion($segunda->fresh()))->toBe('261010002')
        ->and(numerarInscripcion($tercera->fresh()))->toBe('261010003');
});

test('each sede has its own correlative', function () {
    [$enSede, $enFilial] = Inscripcion::query()->orderBy('id_ins')->take(2)->get();
    $filial = Sede::query()->where('numero_sed', 2)->firstOrFail();
    $enSede->update(['id_sede' => Sede::query()->where('numero_sed', 1)->value('id_sed')]);
    $enFilial->update(['id_sede' => $filial->id_sed]);

    expect(numerarInscripcion($enSede))->toBe('261010001')
        ->and(numerarInscripcion($enFilial))->toBe('261020001');
});

test('a correlative is never reused, even after a deletion or a change of sede', function () {
    [$primera, $segunda, $tercera] = Inscripcion::query()->orderBy('id_ins')->take(3)->get();
    $sede = Sede::query()->where('numero_sed', 1)->value('id_sed');
    Inscripcion::query()->whereKey([$primera->id_ins, $segunda->id_ins, $tercera->id_ins])->update(['id_sede' => $sede]);

    numerarInscripcion($primera->fresh());
    numerarInscripcion($segunda->fresh());
    $primera->fresh()->update(['id_sede' => Sede::query()->where('numero_sed', 2)->value('id_sed')]);
    $segunda->fresh()->delete();

    expect(numerarInscripcion($tercera->fresh()))->toBe('261010003');
});

test('the inscriptions registered before keep their number and do not affect the new ones', function () {
    [$antigua, $nueva] = Inscripcion::query()->orderBy('id_ins')->take(2)->get();
    $sede = Sede::query()->where('numero_sed', 1)->value('id_sed');
    $antigua->update(['codigo_ins' => '2610007', 'id_sede' => $sede]);
    $nueva->update(['id_sede' => $sede]);

    expect(numerarInscripcion($nueva->fresh()))->toBe('261010001')
        ->and($antigua->fresh()->codigo_ins)->toBe('2610007');
});
