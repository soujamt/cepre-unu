<?php

use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\Ubigeo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function actualizarUbigeosDelReniec(): void
{
    (require database_path('migrations/2026_12_11_081000_actualizar_ubigeos_del_reniec.php'))->up();
}

/**
 * @param  array{0:string,1:string,2:string,3:string}  $ubigeo  código, departamento, provincia y distrito
 */
function crearUbigeoDeLaListaAnterior(array $ubigeo): void
{
    [$codigo, $departamento, $provincia, $distrito] = $ubigeo;

    Ubigeo::query()->create([
        'id_ubi' => $codigo,
        'codigo_departamento_ubi' => substr($codigo, 0, 2),
        'codigo_provincia_ubi' => substr($codigo, 2, 2),
        'codigo_distrito_ubi' => substr($codigo, 4, 2),
        'nombre_departamento_ubi' => $departamento,
        'nombre_provincia_ubi' => $provincia,
        'nombre_distrito_ubi' => $distrito,
        'estado_ubi' => 'HABILITADO',
    ]);
}

function crearPersonaConUbigeos(string $nacimiento, string $domicilio): Persona
{
    $tipoDocumento = TipoDocumento::query()->create(['codigo_tdo' => 'DNI', 'nombre_tdo' => 'DNI', 'longitud_minima_tdo' => 8, 'longitud_maxima_tdo' => 8, 'estado_tdo' => 'HABILITADO']);

    return Persona::query()->create([
        'id_tipo_documento' => $tipoDocumento->id_tdo,
        'numero_documento_per' => '71234567',
        'apellido_paterno_per' => 'PRUEBA',
        'nombres_per' => 'POSTULANTE',
        'id_ubigeo_nacimiento' => $nacimiento,
        'id_ubigeo_domicilio' => $domicilio,
    ]);
}

test('the ubigeos update adds the current RENIEC districts and fixes the wrong ones', function () {
    crearUbigeoDeLaListaAnterior(['250207', 'UCAYALI', 'PADRE ABAD', 'BOQUERON']);
    crearUbigeoDeLaListaAnterior(['050708', 'AYACUCHO', 'VÍCTOR FAJARDO', 'HUAYA']);
    crearUbigeoDeLaListaAnterior(['150801', 'LORETO', 'CORONEL PORTILLO', 'MASISEA']);
    crearUbigeoDeLaListaAnterior(['090324', 'HUÁNUCO', 'DOS DE MAYO', 'APARICIO POMARES (CHUPAN)']);
    $persona = crearPersonaConUbigeos(nacimiento: '150801', domicilio: '250207');

    actualizarUbigeosDelReniec();

    expect(Ubigeo::query()->where('estado_ubi', 'HABILITADO')->count())->toBe(1893)
        ->and(Ubigeo::query()->find('250206')?->nombre_distrito_ubi)->toBe('BOQUERON')
        ->and(Ubigeo::query()->find('250207')?->nombre_distrito_ubi)->toBe('HUIPOCA')
        ->and(Ubigeo::query()->find('050708')?->nombre_distrito_ubi)->toBe('HUALLA')
        ->and($persona->refresh())
        ->id_ubigeo_domicilio->toBe('250206')
        ->id_ubigeo_nacimiento->toBe('150801')
        ->and(Ubigeo::query()->find('150801')?->estado_ubi->value)->toBe('DESHABILITADO')
        ->and(Ubigeo::query()->find('090324'))->toBeNull();
});

test('when the list is already current, whoever chose Huipoca keeps it', function () {
    crearUbigeoDeLaListaAnterior(['250207', 'UCAYALI', 'PADRE ABAD', 'HUIPOCA']);
    $persona = crearPersonaConUbigeos(nacimiento: '250207', domicilio: '250207');

    actualizarUbigeosDelReniec();

    expect($persona->refresh())
        ->id_ubigeo_nacimiento->toBe('250207')
        ->id_ubigeo_domicilio->toBe('250207');
});

test('on a new installation the ubigeos update leaves the list to the seeder', function () {
    actualizarUbigeosDelReniec();

    expect(DB::table('tbl_ubigeo')->count())->toBe(0);
});
