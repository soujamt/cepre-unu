<?php

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\DocumentoInscripcionController;
use App\Models\Accion;
use App\Models\Aula;
use App\Models\ConceptoPago;
use App\Models\FotoPostulante;
use App\Models\Inscripcion;
use App\Models\InscripcionObligacionPago;
use App\Models\InscripcionPago;
use App\Models\ModalidadAdmision;
use App\Models\Pais;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Persona;
use App\Models\ProcesoAula;
use App\Models\ProcesoCarrera;
use App\Models\ProcesoConvenio;
use App\Models\ReglaPago;
use App\Models\Rol;
use App\Models\Sede;
use App\Models\TipoDocumento;
use App\Models\Turno;
use App\Models\Usuario;
use App\Support\ProcesadorFotoPostulante;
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
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Inertia\Support\SessionKey;
use Tests\Support\AsistentePrueba;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    foreach ([
        TurnoSeeder::class,
        TipoDocumentoSeeder::class,
        ConceptoPagoSeeder::class,
        PaisSeeder::class,
        UbigeoSeeder::class,
        SedeSeeder::class,
        CarreraSeeder::class,
        ModalidadAdmisionSeeder::class,
        ConfiguracionAcademicaInicialSeeder::class,
    ] as $seeder) {
        Artisan::call('db:seed', ['--class' => $seeder, '--no-interaction' => true]);
    }
});

function otorgarPermisosDocumentos(Usuario $usuario, array $claves): void
{
    $rol = Rol::query()->create([
        'nombre_rol' => 'ROL '.Str::upper(Str::random(10)),
        'descripcion_rol' => 'Rol de pruebas',
        'estado_rol' => 'HABILITADO',
    ]);

    $usuario->roles()->attach($rol->id_rol);

    foreach ($claves as $clave) {
        $accion = Accion::query()->where('clave_accion', Str::afterLast($clave, '_'))->firstOrFail();
        $permiso = Permiso::query()->firstOrCreate(
            ['clave_permiso' => Str::beforeLast($clave, '_')],
            ['nombre_permiso' => Str::upper($clave), 'estado_permiso' => 'HABILITADO'],
        );
        $permisoAccion = PermisoAccion::query()->updateOrCreate(
            ['id_permiso' => $permiso->id_permiso, 'id_accion' => $accion->id_acc],
            ['clave_peracc' => $clave, 'estado_peracc' => 'HABILITADO', 'eliminado_en' => null],
        );

        $rol->permisoAcciones()->syncWithoutDetaching([$permisoAccion->id_peracc]);
    }
}

function crearInscripcionDocumento(EstadoInscripcion $estado, string $documento = '47940211'): Inscripcion
{
    $procesoCarrera = ProcesoCarrera::query()->orderBy('id_pca')->firstOrFail();

    $persona = Persona::query()->create([
        'id_tipo_documento' => TipoDocumento::query()->where('longitud_minima_tdo', 8)->value('id_tdo'),
        'numero_documento_per' => $documento,
        'solo_un_apellido_per' => false,
        'apellido_paterno_per' => 'RUIZ',
        'apellido_materno_per' => 'LOPEZ',
        'nombres_per' => 'MARIA',
        'id_pais_nacimiento' => Pais::query()->whereIn('codigo_pai', ['1', 'PE'])->value('id_pai'),
        'estado_per' => 'HABILITADO',
    ]);

    return Inscripcion::query()->create([
        'codigo_ins' => 'INS-'.$documento,
        'id_persona' => $persona->id_per,
        'id_proceso' => $procesoCarrera->id_proceso,
        'id_sede' => $procesoCarrera->id_sede,
        'id_modalidad_admision' => ModalidadAdmision::query()->where('codigo_mad', 'ORD')->value('id_mad'),
        'id_carrera' => $procesoCarrera->id_carrera,
        'id_turno' => Turno::query()->where('codigo_tur', 'MAN')->value('id_tur'),
        'fecha_inscripcion_ins' => now(),
        'estado_ins' => $estado->value,
    ]);
}

/**
 * Obligación de la inscripción de S/ 550 en dos cuotas, con lo pagado hasta ahora.
 */
function pagarInscripcionDocumento(Inscripcion $inscripcion, float $pagado): InscripcionObligacionPago
{
    $regla = ReglaPago::query()->create([
        'id_concepto_pago' => ConceptoPago::query()->where('codigo_cpg', 'INS_CUO')->value('id_cpg'), 'id_proceso' => $inscripcion->id_proceso,
        'monto_total_rpa' => 550, 'permite_cuotas_rpa' => true, 'monto_minimo_primera_cuota_rpa' => 275, 'numero_maximo_cuotas_rpa' => 2,
        'requiere_pago_completo_rpa' => false, 'vigente_desde_rpa' => '2026-01-01', 'vigente_hasta_rpa' => '2027-12-31', 'estado_rpa' => 'HABILITADO',
    ]);
    $obligacion = (new InscripcionObligacionPago)->forceFill([
        'id_inscripcion' => $inscripcion->id_ins, 'id_regla_pago' => $regla->id_rpa, 'monto_total_iop' => 550,
        'monto_pagado_iop' => $pagado, 'saldo_iop' => 550 - $pagado, 'numero_cuotas_iop' => 2, 'estado_iop' => $pagado >= 550 ? 'PAGADO' : 'PARCIAL',
    ]);
    $obligacion->save();

    return $obligacion;
}

/**
 * Captura los datos con los que se arma la vista del PDF.
 *
 * @return ArrayObject<string, mixed>
 */
function capturarVistaPdf(string $vista): ArrayObject
{
    $datos = new ArrayObject;

    View::composer($vista, function ($view) use ($datos): void {
        $datos->exchangeArray($view->getData());
    });

    return $datos;
}

test('every inscripcion gets an unguessable verification token', function () {
    $primera = crearInscripcionDocumento(EstadoInscripcion::Activo);
    $segunda = crearInscripcionDocumento(EstadoInscripcion::Activo, '61417851');

    expect($primera->token_verificacion_ins)->toHaveLength(40)
        ->and($primera->token_verificacion_ins)->not->toBe($segunda->token_verificacion_ins);
});

test('the ficha de matricula is a pdf with the postulante data and photo', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_indice']);
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Pendiente);
    app(ProcesadorFotoPostulante::class)->guardar(UploadedFile::fake()->image('foto.jpg', 300, 400), '47940211');
    $datos = capturarVistaPdf('pdf.ficha-matricula');

    $this->actingAs($usuario)
        ->get(route('inscripciones.ficha', encode($inscripcion->id_ins)))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($datos['inscripcion']->is($inscripcion))->toBeTrue()
        ->and($datos['persona']->numero_documento_per)->toBe('47940211')
        ->and($datos['foto'])->toStartWith('data:image/jpeg;base64,');
});

test('the carnet of an active inscripcion carries its data and qr', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_indice']);
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Activo);
    $datos = capturarVistaPdf('pdf.carnet');

    $this->actingAs($usuario)
        ->get(route('inscripciones.carnet', encode($inscripcion->id_ins)))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($datos['carnets'])->toHaveCount(1)
        ->and($datos['carnets'][0])->toMatchArray([
            'documento' => 'DNI N° 47940211',
            'apellidos' => 'RUIZ LOPEZ',
            'nombres' => 'MARIA',
            'foto' => null,
        ])
        ->and($datos['carnets'][0]['qr'])->toStartWith('data:image/svg+xml;base64,');
});

test('a NO APTO inscripcion that paid its first installment has a carnet whose qr says it is not apto yet', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_indice']);
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Pendiente);
    pagarInscripcionDocumento($inscripcion, 275);
    $ficha = capturarVistaPdf('pdf.ficha-matricula');

    $this->actingAs($usuario);

    $this->get(route('inscripciones.carnet', encode($inscripcion->id_ins)))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    $this->get(route('inscripciones.ficha', encode($inscripcion->id_ins)))->assertOk();

    expect($ficha['carnet'])->not->toBeNull()
        ->and(DocumentoInscripcionController::enlacesPublicos($inscripcion)['carnet'])->not->toBeNull();

    $this->get(route('carnet.verificar', $inscripcion->token_verificacion_ins))
        ->assertOk()
        ->assertSee('NO APTO · PAGO INCOMPLETO')
        ->assertSee('falta pagar S/ 275.00')
        ->assertDontSee('CARNET VÁLIDO');
});

test('a NO APTO inscripcion without a payment or in revision has no carnet', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_indice']);
    $sinPago = crearInscripcionDocumento(EstadoInscripcion::Pendiente);
    $enRevision = crearInscripcionDocumento(EstadoInscripcion::Pendiente, '61417851');
    pagarInscripcionDocumento($enRevision, 275);
    $enRevision->update(['requiere_revision_ins' => true]);

    $this->actingAs($usuario);

    $this->get(route('inscripciones.carnet', encode($sinPago->id_ins)))->assertStatus(409);
    $this->get(route('inscripciones.carnet', encode($enRevision->id_ins)))->assertStatus(409);

    expect(DocumentoInscripcionController::enlacesPublicos($sinPago)['carnet'])->toBeNull()
        ->and(DocumentoInscripcionController::enlacesPublicos($enRevision)['carnet'])->toBeNull();
});

test('ficha and carnet require the inscripcion indice permiso', function () {
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Activo);

    $this->actingAs(Usuario::factory()->create())
        ->get(route('inscripciones.ficha', encode($inscripcion->id_ins)))
        ->assertForbidden();

    $this->actingAs(Usuario::factory()->create())
        ->get(route('inscripciones.carnet', encode($inscripcion->id_ins)))
        ->assertForbidden();
});

test('batch carnets include the APTO and the NO APTO with a paid installment of the filtered list', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_indice']);
    crearInscripcionDocumento(EstadoInscripcion::Activo, '47940211');
    pagarInscripcionDocumento(crearInscripcionDocumento(EstadoInscripcion::Pendiente, '61417851'), 275);
    crearInscripcionDocumento(EstadoInscripcion::Pendiente, '61417852');
    pagarInscripcionDocumento(crearInscripcionDocumento(EstadoInscripcion::Anulado, '70000001'), 275);
    $datos = capturarVistaPdf('pdf.carnet');

    $this->actingAs($usuario);

    $this->get(route('inscripciones.carnets', ['proceso' => 'todos']))->assertDownload();

    expect(collect($datos['carnets'])->pluck('documento')->all())->toBe(['DNI N° 47940211', 'DNI N° 61417851']);
});

test('batch carnets warn when the filtered list has no inscripcion with a carnet', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_indice']);
    crearInscripcionDocumento(EstadoInscripcion::Pendiente);

    $this->actingAs($usuario);

    $this->get(route('inscripciones.carnets', ['proceso' => 'todos']))
        ->assertRedirect()
        ->assertSessionHas(SessionKey::FLASH_DATA.'.toast', ['type' => 'warning', 'message' => 'No hay inscripciones con carnet (APTO o con una cuota pagada) con los filtros actuales.']);
});

test('the public verification page shows a valid carnet with a masked dni', function () {
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Activo);

    $this->get(route('carnet.verificar', $inscripcion->token_verificacion_ins))
        ->assertOk()
        ->assertSee('CARNET VÁLIDO')
        ->assertSee('MARIA RUIZ LOPEZ')
        ->assertSee('****0211')
        ->assertDontSee('47940211');
});

test('the public verification page shows the photo and the classroom with its turno of a student with a carnet', function () {
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Activo);
    app(ProcesadorFotoPostulante::class)->guardar(UploadedFile::fake()->image('foto.jpg', 300, 400), '47940211');
    $aula = Aula::query()->create(['id_sede' => $inscripcion->id_sede, 'nombre_aul' => 'AULA 101', 'piso_aul' => 'PISO 1', 'lugar_aul' => 'UNU', 'orden_aul' => 1, 'estado_aul' => 'HABILITADO']);
    $procesoAula = ProcesoAula::query()->create(['id_proceso' => $inscripcion->id_proceso, 'id_turno' => $inscripcion->id_turno, 'id_aula' => $aula->id_aul, 'capacidad_pau' => 40, 'estado_pau' => 'HABILITADO']);
    $inscripcion->update(['id_proceso_aula' => $procesoAula->id_pau]);

    $this->get(route('carnet.verificar', $inscripcion->token_verificacion_ins))
        ->assertOk()
        ->assertSee('data:image/jpeg;base64,', false)
        ->assertSeeInOrder(['MARIA RUIZ LOPEZ', 'Monto pagado', 'Aula y turno', 'AULA 101', $aula->ubicacion(), 'Turno '.$inscripcion->turno->descripcionConHorario()]);
});

test('the public verification page shows the payment modality and the amount paid', function () {
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Activo);
    $regla = ReglaPago::query()->create([
        'id_concepto_pago' => ConceptoPago::query()->where('codigo_cpg', 'INS_CUO')->value('id_cpg'), 'id_proceso' => $inscripcion->id_proceso,
        'monto_total_rpa' => 550, 'permite_cuotas_rpa' => true, 'monto_minimo_primera_cuota_rpa' => 275, 'numero_maximo_cuotas_rpa' => 2,
        'requiere_pago_completo_rpa' => false, 'vigente_desde_rpa' => '2026-01-01', 'vigente_hasta_rpa' => '2027-12-31', 'estado_rpa' => 'HABILITADO',
    ]);
    $obligacion = (new InscripcionObligacionPago)->forceFill([
        'id_inscripcion' => $inscripcion->id_ins, 'id_regla_pago' => $regla->id_rpa, 'monto_total_iop' => 550,
        'monto_pagado_iop' => 550, 'saldo_iop' => 0, 'numero_cuotas_iop' => 2, 'estado_iop' => 'PAGADO',
    ]);
    $obligacion->save();
    $cuota = fn (int $numero, string $estado) => InscripcionPago::query()->create([
        'id_inscripcion_obligacion_pago' => $obligacion->id_iop, 'numero_cuota_ipa' => $numero, 'monto_ipa' => 275,
        'fecha_pago_ipa' => '2026-08-15', 'numero_operacion_ipa' => "4000{$numero}", 'estado_validacion_ipa' => $estado,
    ]);
    $cuota(1, 'VERIFICADO');
    $cuota(2, 'VERIFICADO');
    $cuota(3, 'RECHAZADO');

    $this->get(route('carnet.verificar', $inscripcion->token_verificacion_ins))
        ->assertOk()
        ->assertSeeInOrder(['Modalidad de pago', 'INSCRIPCION MAS CUOTAS', 'Monto pagado', 'S/ 550.00']);
});

test('the documents of a convenio student say that the municipality pays', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_indice']);
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Activo);
    $municipalidad = Sede::query()->create(['codigo_sed' => 'CONNES', 'nombre_sed' => 'MUNICIPALIDAD DE NESHUYA', 'tipo_sed' => 'CONVENIO', 'id_ubigeo' => Sede::query()->value('id_ubigeo'), 'estado_sed' => 'HABILITADO']);
    ProcesoConvenio::factory()->create(['id_proceso' => $inscripcion->id_proceso, 'id_sede' => $municipalidad->id_sed, 'numero_convenio_pcv' => '015-2026-UNU']);
    $inscripcion->update(['id_sede' => $municipalidad->id_sed]);
    $ficha = capturarVistaPdf('pdf.ficha-matricula');

    $this->actingAs($usuario)->get(route('inscripciones.ficha', encode($inscripcion->id_ins)))->assertOk();

    expect($ficha['convenio']->numero_convenio_pcv)->toBe('015-2026-UNU')
        ->and($ficha['carnet']['sede'])->toBe('CONVENIO MUNICIPALIDAD DE NESHUYA');

    $this->get(route('carnet.verificar', $inscripcion->token_verificacion_ins))
        ->assertOk()
        ->assertSeeInOrder(['Convenio', 'MUNICIPALIDAD DE NESHUYA', 'Modalidad de pago', 'CONVENIO N° 015-2026-UNU', 'Monto pagado', 'A cargo de la municipalidad']);
});

test('the public verification page marks a cancelled inscripcion as not valid, even with an installment paid, without its photo or classroom', function () {
    $inscripcion = crearInscripcionDocumento(EstadoInscripcion::Anulado);
    pagarInscripcionDocumento($inscripcion, 275);
    app(ProcesadorFotoPostulante::class)->guardar(UploadedFile::fake()->image('foto.jpg', 300, 400), '47940211');

    $this->get(route('carnet.verificar', $inscripcion->token_verificacion_ins))
        ->assertOk()
        ->assertSee('CARNET NO VÁLIDO')
        ->assertDontSee('PAGO INCOMPLETO')
        ->assertDontSee('data:image/jpeg;base64,', false)
        ->assertDontSee('Aula y turno');
});

test('an unknown verification token returns not found', function () {
    $this->get(route('carnet.verificar', Str::random(40)))->assertNotFound();
});

test('the revision step shows the postulante photo and lets the operator upload one', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_crear']);

    $this->actingAs($usuario);

    $componente = AsistentePrueba::personal(test())
        ->set('personaForm.numero_documento', '47940211');

    expect($componente->get('fotoPostulanteActual'))->toBeNull();

    $componente->set('fotoPostulante', UploadedFile::fake()->image('foto.png', 500, 500))
        ->assertHasNoErrors()
        ->assertDispatched('toast', message: 'Foto del postulante actualizada.', type: 'success');

    expect(FotoPostulante::deDocumento('47940211'))->not->toBeNull();
});

test('a photo already uploaded for the dni appears in the wizard as soon as the dni is known', function () {
    $usuario = Usuario::factory()->create();
    otorgarPermisosDocumentos($usuario, ['inscripcion_crear']);
    $this->actingAs($usuario);

    $foto = FotoPostulante::query()->create(['numero_documento_fot' => '47940211', 'archivo_fot' => 'fotos/47940211.jpg']);

    $componente = AsistentePrueba::personal(test())->set('pasoActual', 2);

    expect($componente->vista()['foto']['actual'])->toBeNull();

    $componente->set('personaForm.numero_documento', '47940211');

    expect($componente->vista()['foto']['actual'])->toBe($foto->url())
        ->and($componente->vista()['foto']['puedeCambiar'])->toBeTrue();
});
