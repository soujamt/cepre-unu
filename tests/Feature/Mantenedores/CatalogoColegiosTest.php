<?php

use App\Models\Colegio;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoColegio;
use App\Models\TipoDocumento;
use App\Models\Ubigeo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function actualizarCatalogoDeColegios(): void
{
    (require database_path('migrations/2026_12_11_081008_actualizar_catalogo_de_colegios.php'))->up();
}

test('the colegios update replaces the catalog and keeps the colegios that inscripciones use', function () {
    DB::table('tbl_tipo_colegio')->insert([
        ['id_tco' => 1, 'codigo_tco' => '1', 'nombre_tco' => 'COLEGIO NACIONAL', 'estado_tco' => 'HABILITADO'],
        ['id_tco' => 2, 'codigo_tco' => '2', 'nombre_tco' => 'COLEGIO PARTICULAR', 'estado_tco' => 'HABILITADO'],
    ]);
    Ubigeo::query()->create([
        'id_ubi' => '250102', 'codigo_departamento_ubi' => '25', 'codigo_provincia_ubi' => '01', 'codigo_distrito_ubi' => '02',
        'nombre_departamento_ubi' => 'UCAYALI', 'nombre_provincia_ubi' => 'CORONEL PORTILLO', 'nombre_distrito_ubi' => 'YARINACOCHA', 'estado_ubi' => 'HABILITADO',
    ]);
    DB::table('tbl_colegio')->insert([
        ['id_col' => '0666479', 'codigo_modular_col' => '0666479', 'nombre_col' => 'BILINGUE ANTIGUO', 'id_tipo_colegio' => 2, 'direccion_col' => 'JR ANTIGUO 1', 'estado_col' => 'DESHABILITADO', 'eliminado_en' => now()],
        ['id_col' => '9999999', 'codigo_modular_col' => '9999999', 'nombre_col' => 'COLEGIO CON INSCRITOS', 'id_tipo_colegio' => 1, 'direccion_col' => null, 'estado_col' => 'HABILITADO', 'eliminado_en' => null],
        ['id_col' => '9999998', 'codigo_modular_col' => '9999998', 'nombre_col' => 'COLEGIO SIN INSCRITOS', 'id_tipo_colegio' => 1, 'direccion_col' => null, 'estado_col' => 'HABILITADO', 'eliminado_en' => null],
    ]);
    $tipoDocumento = TipoDocumento::query()->create(['codigo_tdo' => 'DNI', 'nombre_tdo' => 'DNI', 'longitud_minima_tdo' => 8, 'longitud_maxima_tdo' => 8, 'estado_tdo' => 'HABILITADO']);
    $persona = Persona::query()->create(['id_tipo_documento' => $tipoDocumento->id_tdo, 'numero_documento_per' => '71234567', 'apellido_paterno_per' => 'PRUEBA', 'nombres_per' => 'POSTULANTE']);
    Inscripcion::query()->create(['codigo_ins' => '262010001', 'id_persona' => $persona->id_per, 'id_colegio' => '9999999']);

    actualizarCatalogoDeColegios();

    expect(Colegio::query()->where('estado_col', 'HABILITADO')->count())->toBe(26725)
        ->and(Colegio::query()->find('0666479'))
        ->nombre_col->toBe('BILINGÜE')
        ->nivel_col->toBe('Instituto Superior Pedagógico')
        ->id_ubigeo->toBe('250102')
        ->id_tipo_colegio->toBe(2)
        ->direccion_col->toBe('JR ANTIGUO 1')
        ->estado_col->value->toBe('HABILITADO')
        ->and(Colegio::query()->find('9999999')?->estado_col->value)->toBe('DESHABILITADO')
        ->and(Colegio::withTrashed()->find('9999998'))->toBeNull();
});

test('on a new installation the colegios update leaves the catalog to the seeder', function () {
    actualizarCatalogoDeColegios();

    expect(Schema::hasColumn('tbl_colegio', 'nivel_col'))->toBeTrue()
        ->and(DB::table('tbl_colegio')->count())->toBe(0);
});

test('the colegio search also offers colegios without type and shows their level', function () {
    $nacional = TipoColegio::query()->create(['codigo_tco' => '1', 'nombre_tco' => 'COLEGIO NACIONAL', 'estado_tco' => 'HABILITADO']);
    $particular = TipoColegio::query()->create(['codigo_tco' => '2', 'nombre_tco' => 'COLEGIO PARTICULAR', 'estado_tco' => 'HABILITADO']);
    Colegio::query()->create(['id_col' => '1000001', 'codigo_modular_col' => '1000001', 'nombre_col' => 'LA INMACULADA', 'nivel_col' => 'Secundaria de Adultos', 'estado_col' => 'HABILITADO']);
    Colegio::query()->create(['id_col' => '1000002', 'codigo_modular_col' => '1000002', 'nombre_col' => 'LA INMACULADA', 'nivel_col' => 'Secundaria', 'id_tipo_colegio' => $particular->id_tco, 'estado_col' => 'HABILITADO']);

    $this->actingAs(Usuario::factory()->create())
        ->getJson(route('api.colegio.search', ['query' => 'inmaculada', 'id_tipo_colegio' => $nacional->id_tco]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.value', '1000001')
        ->assertJsonPath('0.description', 'Secundaria de Adultos · Codigo modular: 1000001');
});
