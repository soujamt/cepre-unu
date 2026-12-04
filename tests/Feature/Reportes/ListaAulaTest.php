<?php

use App\Enums\EstadoInscripcion;
use App\Exports\ListaEstudiantesExport;
use App\Models\Accion;
use App\Models\Aula;
use App\Models\Inscripcion;
use App\Models\ModalidadAdmision;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\ProcesoAula;
use App\Models\ProcesoCarrera;
use App\Models\Rol;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Usuario;
use Carbon\Carbon;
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
use Inertia\Testing\AssertableInertia;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach ([
        TurnoSeeder::class, TipoDocumentoSeeder::class, ConceptoPagoSeeder::class, PaisSeeder::class, UbigeoSeeder::class,
        SedeSeeder::class, CarreraSeeder::class, ModalidadAdmisionSeeder::class, ConfiguracionAcademicaInicialSeeder::class,
    ] as $seeder) {
        Artisan::call('db:seed', ['--class' => $seeder, '--no-interaction' => true]);
    }

    Carbon::setTestNow('2026-04-15 10:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function usuarioListaAula(array $claves): Usuario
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

function inscripcionEnAula(ProcesoAula $asignacion, string $dni, string $apellido, EstadoInscripcion $estado): Inscripcion
{
    $procesoCarrera = ProcesoCarrera::query()->orderBy('id_pca')->firstOrFail();
    $persona = Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->where('longitud_minima_tdo', 8)->value('id_tdo'),
        'numero_documento_per' => $dni,
        'solo_un_apellido_per' => false,
        'apellido_paterno_per' => $apellido,
        'apellido_materno_per' => 'RIOS',
        'nombres_per' => 'ANA',
        'id_pais_nacimiento' => Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'),
        'estado_per' => 'HABILITADO',
    ]);

    return Inscripcion::query()->create([
        'codigo_ins' => 'L-'.$dni,
        'id_persona' => $persona->id_per,
        'id_proceso' => $asignacion->id_proceso,
        'id_sede' => $procesoCarrera->id_sede,
        'id_modalidad_admision' => ModalidadAdmision::query()->where('codigo_mad', 'ORD')->value('id_mad'),
        'id_carrera' => $procesoCarrera->id_carrera,
        'id_turno' => $asignacion->id_turno,
        'id_proceso_aula' => $asignacion->id_pau,
        'fecha_inscripcion_ins' => now(),
        'estado_ins' => $estado->value,
    ]);
}

function aulaDelTurnoManana(string $nombre = 'A-101'): ProcesoAula
{
    $aula = Aula::query()->create(['id_sede' => ProcesoCarrera::query()->orderBy('id_pca')->value('id_sede'), 'nombre_aul' => $nombre, 'piso_aul' => 'PISO 1', 'lugar_aul' => 'UAP', 'orden_aul' => 1, 'estado_aul' => 'HABILITADO']);

    return ProcesoAula::query()->create([
        'id_proceso' => ProcesoCarrera::query()->value('id_proceso'),
        'id_turno' => Turno::query()->where('codigo_tur', 'MAN')->value('id_tur'),
        'id_aula' => $aula->id_aul,
        'capacidad_pau' => 40,
        'estado_pau' => 'HABILITADO',
    ]);
}

test('the shift list is an excel with one sheet per aula, its students and their carrera', function () {
    Excel::fake();
    $asignacion = aulaDelTurnoManana();
    aulaDelTurnoManana('A-102');
    inscripcionEnAula($asignacion, '46027801', 'ZEVALLOS', EstadoInscripcion::Activo);
    inscripcionEnAula($asignacion, '46027802', 'ARIAS', EstadoInscripcion::Pendiente);
    inscripcionEnAula($asignacion, '46027803', 'BRAVO', EstadoInscripcion::Anulado);

    $this->actingAs(usuarioListaAula(['inscripcion_indice']))
        ->get(route('turnos.estudiantes', $asignacion->id_turno))
        ->assertOk();

    Excel::assertDownloaded('lista-man-2026-i.xlsx', function (ListaEstudiantesExport $export): bool {
        [$primera, $segunda] = $export->sheets();
        $filas = $primera->filas;

        return $primera->title() === 'A-101'
            && $segunda->title() === 'A-102'
            && in_array('LISTA DE ESTUDIANTES · PROCESO 2026-I', $primera->encabezado, true)
            && in_array('AULA: A-101 (PISO 1 · UAP) · TURNO: MAÑANA (07:00 am - 12:00 pm)', $primera->encabezado, true)
            && $primera->columnas === ['N°', 'N° REG.', 'APELLIDOS Y NOMBRES', 'DNI', 'CARRERA', 'ESTADO', 'FIRMA']
            && array_column($filas, 3) === ['46027802', '46027801']
            && array_column($filas, 5) === ['NO APTO', 'APTO']
            && $filas[0][4] !== null
            && $segunda->filas === [];
    });
});

test('the list of one aula is an excel with a single sheet', function () {
    Excel::fake();
    $asignacion = aulaDelTurnoManana();
    inscripcionEnAula($asignacion, '46027805', 'DIAZ', EstadoInscripcion::Activo);

    $this->actingAs(usuarioListaAula(['inscripcion_indice']))
        ->get(route('aulas.estudiantes', $asignacion->id_pau))
        ->assertOk();

    Excel::assertDownloaded('lista-a-101-2026-i.xlsx', fn (ListaEstudiantesExport $export): bool => count($export->sheets()) === 1
        && array_column($export->sheets()[0]->filas, 3) === ['46027805']);
});

test('the downloaded excel has the header, the column titles and one row per student', function () {
    $asignacion = aulaDelTurnoManana();
    inscripcionEnAula($asignacion, '06027806', 'ESPINOZA', EstadoInscripcion::Activo);

    $respuesta = $this->actingAs(usuarioListaAula(['inscripcion_indice']))
        ->get(route('aulas.estudiantes', $asignacion->id_pau))
        ->assertDownload('lista-a-101-2026-i.xlsx');

    $hoja = IOFactory::load($respuesta->baseResponse->getFile()->getPathname())->getSheet(0);

    expect($hoja->getTitle())->toBe('A-101')
        ->and($hoja->getCell('A2')->getValue())->toBe('LISTA DE ESTUDIANTES · PROCESO 2026-I')
        ->and($hoja->getCell('C8')->getValue())->toBe('APELLIDOS Y NOMBRES')
        ->and($hoja->getCell('D9')->getValue())->toBe('06027806')
        ->and($hoja->getCell('F9')->getValue())->toBe('APTO')
        ->and($hoja->getCell('A9')->getValue())->toBe(1);
});

test('only users who see inscripciones print the lists', function () {
    $asignacion = aulaDelTurnoManana();

    $this->actingAs(usuarioListaAula(['turno_indice']))
        ->get(route('aulas.estudiantes', $asignacion->id_pau))
        ->assertForbidden();
});

test('shifts show the aulas and students of the current process', function () {
    $asignacion = aulaDelTurnoManana();
    aulaDelTurnoManana('A-102');
    inscripcionEnAula($asignacion, '46027804', 'CRUZ', EstadoInscripcion::Activo);

    $this->actingAs(usuarioListaAula(['turno_indice']))
        ->get(route('turnos.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('proceso', '2026-I')
            ->where('turnos.data', fn ($turnos): bool => collect($turnos)->firstWhere('codigo', 'MAN')['aulas'] === 2
                && collect($turnos)->firstWhere('codigo', 'MAN')['estudiantes'] === 1));
});
