<?php

use App\Http\Controllers\Api\ColegioSearchController;
use App\Http\Controllers\Api\UbigeoSearchController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\ConfiguracionAcademica\AulaProcesoController;
use App\Http\Controllers\ConfiguracionAcademica\CarnetController;
use App\Http\Controllers\ConfiguracionAcademica\CodigoAdmisionController;
use App\Http\Controllers\ConfiguracionAcademica\ConvenioController;
use App\Http\Controllers\ConfiguracionAcademica\OfertaController;
use App\Http\Controllers\ConfiguracionAcademica\ProcesoController;
use App\Http\Controllers\ConfiguracionAcademica\ReglaPagoController;
use App\Http\Controllers\DocumentoInscripcionController;
use App\Http\Controllers\FotoPostulanteController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\Inscripciones\AsistenteInscripcionController;
use App\Http\Controllers\Inscripciones\DocumentoBeneficioController;
use App\Http\Controllers\Inscripciones\FotoController;
use App\Http\Controllers\Inscripciones\InscripcionController;
use App\Http\Controllers\Inscripciones\InscripcionDatosPersonalesController;
use App\Http\Controllers\Inscripciones\InscripcionDetalleController;
use App\Http\Controllers\Inscripciones\InscripcionEdicionController;
use App\Http\Controllers\Inscripciones\SincronizarDriveController;
use App\Http\Controllers\Mantenedores\AulaController;
use App\Http\Controllers\Mantenedores\CarreraController;
use App\Http\Controllers\Mantenedores\ColegioController;
use App\Http\Controllers\Mantenedores\ConceptoPagoController;
use App\Http\Controllers\Mantenedores\ModalidadController;
use App\Http\Controllers\Mantenedores\SedeController;
use App\Http\Controllers\Mantenedores\TurnoController;
use App\Http\Controllers\NovedadController;
use App\Http\Controllers\Pagos\ImportacionPagoController;
use App\Http\Controllers\Pagos\PagoController;
use App\Http\Controllers\Pagos\ValidarPagoController;
use App\Http\Controllers\Publico\InscripcionPortalController;
use App\Http\Controllers\Publico\PortalController;
use App\Http\Controllers\Reportes\ListaAulaController;
use App\Http\Controllers\Reportes\ReporteInscripcionController;
use App\Http\Controllers\Seguridad\PermisoController;
use App\Http\Controllers\Seguridad\RolController;
use App\Http\Controllers\Seguridad\RolPermisosController;
use App\Http\Controllers\Seguridad\UsuarioController;
use App\Http\Controllers\VerificacionCarnetController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/auth', '/auth/login');
Route::middleware('guest')->group(function (): void {
    Route::get('/auth/login', [SesionController::class, 'create'])->name('login');
    Route::post('/auth/login', [SesionController::class, 'store'])->name('login.store');
});

Route::post('/auth/logout', [SesionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Catálogo de componentes de la interfaz React, solo para desarrollo.
if (app()->environment(['local', 'testing'])) {
    Route::get('/dev/componentes', fn () => Inertia::render('dev/componentes'))
        ->middleware('auth')
        ->name('dev.componentes');
}

Route::get('/verificar/{token}', VerificacionCarnetController::class)
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{40}')
    ->name('carnet.verificar');

// Portal del postulante: sin iniciar sesión.
Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/api/ubigeos/search', UbigeoSearchController::class)
        ->name('api.ubigeo.search');

    Route::get('/api/colegios/search', ColegioSearchController::class)
        ->name('api.colegio.search');
});

Route::get('/postulante', [PortalController::class, 'portal'])->name('publico.portal');
Route::get('/postulante/inscripcion', [InscripcionPortalController::class, 'crear'])->name('publico.inscripcion');
Route::get('/postulante/inscripcion/{token}', [InscripcionPortalController::class, 'mostrar'])->name('publico.inscripcion.asistente');
Route::post('/postulante/inscripcion/{token}', [InscripcionPortalController::class, 'actualizar'])
    ->middleware('throttle:120,1')
    ->name('publico.inscripcion.actualizar');
Route::post('/postulante/inscripcion/{token}/documento', [InscripcionPortalController::class, 'documento'])
    ->middleware('throttle:20,1')
    ->name('publico.inscripcion.documento');
Route::get('/postulante/consulta', [PortalController::class, 'consulta'])->name('publico.consulta');
Route::post('/postulante/consulta', [PortalController::class, 'buscar'])->name('publico.consulta.buscar');

Route::middleware(['signed', 'throttle:30,1'])->group(function (): void {
    Route::get('/postulante/{inscripcion}/ficha', [DocumentoInscripcionController::class, 'fichaPublica'])
        ->name('publico.ficha');

    Route::get('/postulante/{inscripcion}/carnet', [DocumentoInscripcionController::class, 'carnetPublico'])
        ->name('publico.carnet');
});

Route::redirect('/', '/inicio');
Route::middleware('auth')->group(function (): void {
    // Dashboard
    Route::get('/inicio', InicioController::class)->name('inicio');

    // Novedades del sistema
    Route::get('/novedades', [NovedadController::class, 'index'])->name('novedades.index');
    Route::post('/novedades/vistas', [NovedadController::class, 'marcarVistas'])->name('novedades.vistas');

    // Seguridad
    Route::catalogo('/seguridad/usuarios', 'usuarios', 'usuario', UsuarioController::class, 'usuario');

    Route::catalogo('/seguridad/roles', 'roles', 'rol', RolController::class, 'rol');

    Route::get('/seguridad/roles/{rol}/permisos', [RolPermisosController::class, 'edit'])
        ->middleware('permiso:rol_permisos')
        ->name('roles.permisos');

    Route::put('/seguridad/roles/{rol}/permisos', [RolPermisosController::class, 'update'])
        ->middleware('permiso:rol_permisos')
        ->name('roles.permisos.update');

    Route::catalogo('/seguridad/permisos', 'permisos', 'permiso', PermisoController::class, 'permiso');

    // Mantenedores
    Route::catalogo('/mantenedores/aulas', 'mantenedor-aulas', 'aula', AulaController::class, 'aula');

    Route::catalogo('/mantenedores/carreras', 'carreras', 'carrera', CarreraController::class, 'carrera');

    Route::catalogo('/mantenedores/conceptos-pago', 'conceptos-pago', 'concepto_pago', ConceptoPagoController::class, 'concepto');

    Route::catalogo('/mantenedores/modalidades', 'modalidades', 'modalidad', ModalidadController::class, 'modalidad');

    Route::catalogo('/mantenedores/sedes', 'sedes', 'sede', SedeController::class, 'sede');

    Route::catalogo('/mantenedores/colegios', 'mantenedor-colegios', 'colegio', ColegioController::class, 'colegio');

    Route::catalogo('/mantenedores/turnos', 'turnos', 'turno', TurnoController::class, 'turno');

    // Configuración Académica
    Route::catalogo('/configuracion-academica/procesos', 'procesos', 'proceso', ProcesoController::class, 'proceso');

    Route::get('/configuracion-academica/ofertas', [OfertaController::class, 'index'])
        ->middleware('permiso:oferta_indice')
        ->name('ofertas.index');

    Route::put('/configuracion-academica/ofertas/{proceso}', [OfertaController::class, 'update'])
        ->middleware('permiso:oferta_editar')
        ->name('ofertas.update');

    Route::get('/configuracion-academica/aulas/asignar', [AulaProcesoController::class, 'asignar'])
        ->middleware('permiso:aula_proceso_crear')
        ->name('aulas.asignar');

    Route::catalogo('/configuracion-academica/aulas', 'aulas', 'aula_proceso', AulaProcesoController::class, 'asignacion');

    Route::get('/configuracion-academica/codigos-admision', [CodigoAdmisionController::class, 'index'])
        ->middleware('permiso:codigo_admision_indice')
        ->name('codigos-admision.index');

    Route::put('/configuracion-academica/codigos-admision/{proceso}', [CodigoAdmisionController::class, 'update'])
        ->middleware('permiso:codigo_admision_editar')
        ->name('codigos-admision.update');

    Route::get('/configuracion-academica/codigos-admision/{proceso}/plantilla', [CodigoAdmisionController::class, 'plantilla'])
        ->middleware('permiso:codigo_admision_indice')
        ->name('codigos-admision.plantilla');

    Route::post('/configuracion-academica/codigos-admision/{proceso}/plantilla', [CodigoAdmisionController::class, 'cargarPlantilla'])
        ->middleware('permiso:codigo_admision_editar')
        ->name('codigos-admision.cargar-plantilla');

    Route::get('/configuracion-academica/carnet', [CarnetController::class, 'edit'])
        ->middleware('permiso:parametro_indice')
        ->name('carnet.configuracion');

    Route::post('/configuracion-academica/carnet', [CarnetController::class, 'update'])
        ->middleware('permiso:parametro_editar')
        ->name('carnet.guardar');

    Route::get('/configuracion-academica/carnet/muestra', [DocumentoInscripcionController::class, 'muestra'])
        ->middleware('permiso:parametro_indice')
        ->name('carnet.muestra');

    Route::catalogo('/configuracion-academica/reglas-pago', 'reglas-pago', 'regla_pago', ReglaPagoController::class, 'regla');

    Route::catalogo('/configuracion-academica/convenios', 'convenios', 'convenio', ConvenioController::class, 'convenio');

    // Inscripciones
    Route::get('/inscripciones', [InscripcionController::class, 'index'])
        ->middleware('permiso:inscripcion_indice')
        ->name('inscripciones.index');

    Route::get('/inscripciones/nueva', [AsistenteInscripcionController::class, 'crear'])
        ->middleware('permiso:inscripcion_crear')
        ->name('inscripciones.crear');

    Route::get('/inscripciones/asistente/{token}', [AsistenteInscripcionController::class, 'mostrar'])
        ->middleware('permiso:inscripcion_crear')
        ->name('inscripciones.asistente');

    Route::post('/inscripciones/asistente/{token}', [AsistenteInscripcionController::class, 'actualizar'])
        ->middleware('permiso:inscripcion_crear')
        ->name('inscripciones.asistente.actualizar');

    Route::post('/inscripciones/asistente/{token}/foto', [AsistenteInscripcionController::class, 'foto'])
        ->middleware('permiso:inscripcion_crear')
        ->name('inscripciones.asistente.foto');

    Route::post('/inscripciones/asistente/{token}/documento', [AsistenteInscripcionController::class, 'documento'])
        ->middleware('permiso:inscripcion_crear')
        ->name('inscripciones.asistente.documento');

    Route::get('/inscripciones/{inscripcion}/continuar', [AsistenteInscripcionController::class, 'continuar'])
        ->middleware('permiso:inscripcion_crear')
        ->name('inscripciones.continuar');

    Route::get('/inscripciones/exportar', [InscripcionController::class, 'exportar'])
        ->middleware('permiso:inscripcion_exportar_excel')
        ->name('inscripciones.exportar');

    Route::post('/inscripciones/drive', SincronizarDriveController::class)
        ->middleware('permiso:inscripcion_exportar_excel')
        ->name('inscripciones.drive');

    Route::get('/inscripciones/carnets', [InscripcionController::class, 'carnets'])
        ->middleware('permiso:inscripcion_indice')
        ->name('inscripciones.carnets');

    Route::post('/inscripciones/{inscripcion}/aprobar', [InscripcionController::class, 'aprobar'])
        ->middleware('permiso:inscripcion_estado')
        ->name('inscripciones.aprobar');

    Route::post('/inscripciones/{inscripcion}/anular', [InscripcionController::class, 'anular'])
        ->middleware('permiso:inscripcion_estado')
        ->name('inscripciones.anular');

    Route::get('/inscripciones/{inscripcion}/aulas', [InscripcionController::class, 'aulasDisponibles'])
        ->middleware('permiso:inscripcion_editar')
        ->name('inscripciones.aulas');

    Route::put('/inscripciones/{inscripcion}/aula', [InscripcionController::class, 'asignarAula'])
        ->middleware('permiso:inscripcion_editar')
        ->name('inscripciones.aula');

    Route::get('/inscripciones/{inscripcion}/editar', [InscripcionEdicionController::class, 'edit'])
        ->middleware('permiso:inscripcion_editar')
        ->name('inscripciones.editar');

    Route::put('/inscripciones/{inscripcion}/postulacion', [InscripcionEdicionController::class, 'update'])
        ->middleware('permiso:inscripcion_editar')
        ->name('inscripciones.postulacion');

    Route::get('/inscripciones/{inscripcion}/datos-personales', [InscripcionDatosPersonalesController::class, 'edit'])
        ->middleware('permiso:inscripcion_editar')
        ->name('inscripciones.datos-personales');

    Route::put('/inscripciones/{inscripcion}/datos-personales', [InscripcionDatosPersonalesController::class, 'update'])
        ->middleware('permiso:inscripcion_editar')
        ->name('inscripciones.datos-personales.guardar');

    Route::get('/inscripciones/{inscripcion}/datos-personales/documento', [InscripcionDatosPersonalesController::class, 'documento'])
        ->middleware('permiso:inscripcion_editar')
        ->name('inscripciones.datos-personales.documento');

    Route::get('/mantenedores/turnos/{turno}/estudiantes', [ListaAulaController::class, 'turno'])
        ->middleware('permiso:inscripcion_indice')
        ->name('turnos.estudiantes');

    Route::get('/configuracion-academica/aulas/{asignacion}/estudiantes', [ListaAulaController::class, 'aula'])
        ->middleware('permiso:inscripcion_indice')
        ->whereNumber('asignacion')
        ->name('aulas.estudiantes');

    Route::get('/inscripciones/{inscripcion}/detalle', InscripcionDetalleController::class)
        ->middleware('permiso:inscripcion_indice')
        ->name('inscripciones.detalle');

    Route::get('/inscripciones/{inscripcion}/beneficio/{obligacion}', [DocumentoBeneficioController::class, 'mostrar'])
        ->middleware('permiso:inscripcion_indice')
        ->whereNumber('obligacion')
        ->name('inscripciones.beneficio');

    Route::post('/inscripciones/{inscripcion}/beneficio/{obligacion}', [DocumentoBeneficioController::class, 'guardar'])
        ->middleware('permiso:inscripcion_editar')
        ->whereNumber('obligacion')
        ->name('inscripciones.beneficio.guardar');

    Route::get('/inscripciones/{inscripcion}/ficha', [DocumentoInscripcionController::class, 'ficha'])
        ->middleware('permiso:inscripcion_indice')
        ->name('inscripciones.ficha');

    Route::get('/inscripciones/{inscripcion}/carnet', [DocumentoInscripcionController::class, 'carnet'])
        ->middleware('permiso:inscripcion_indice')
        ->name('inscripciones.carnet');

    Route::get('/inscripciones/fotos', [FotoController::class, 'index'])
        ->middleware('permiso:foto_indice')
        ->name('fotos.index');

    Route::get('/inscripciones/fotos/exportar', [FotoController::class, 'exportar'])
        ->middleware('permiso:foto_exportar_excel')
        ->name('fotos.exportar');

    Route::post('/inscripciones/fotos', [FotoController::class, 'store'])
        ->middleware('permiso:foto_crear')
        ->name('fotos.store');

    Route::delete('/inscripciones/fotos/{foto}', [FotoController::class, 'destroy'])
        ->middleware('permiso:foto_eliminar')
        ->name('fotos.destroy');

    Route::get('/fotos/{documento}', FotoPostulanteController::class)
        ->where('documento', '\d{8,12}')
        ->name('fotos.ver');

    Route::get('/inscripciones/pagos', [PagoController::class, 'index'])
        ->middleware('permiso:pago_indice')
        ->name('pagos.index');

    Route::get('/inscripciones/pagos/exportar', [PagoController::class, 'exportar'])
        ->middleware('permiso:pago_exportar_excel')
        ->name('pagos.exportar');

    Route::post('/inscripciones/pagos', [PagoController::class, 'store'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.store');

    Route::put('/inscripciones/pagos/{pago}', [PagoController::class, 'update'])
        ->middleware('permiso:pago_editar')
        ->name('pagos.update');

    Route::put('/inscripciones/pagos/{pago}/dni', [PagoController::class, 'corregirDni'])
        ->middleware('permiso:pago_editar')
        ->name('pagos.dni');

    Route::delete('/inscripciones/pagos/{pago}', [PagoController::class, 'destroy'])
        ->middleware('permiso:pago_eliminar')
        ->name('pagos.destroy');

    Route::get('/inscripciones/pagos/importaciones', [ImportacionPagoController::class, 'index'])
        ->middleware('permiso:pago_indice')
        ->name('pagos.importaciones');

    Route::post('/inscripciones/pagos/importaciones/previsualizar', [ImportacionPagoController::class, 'previsualizar'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.importaciones.previsualizar');

    Route::post('/inscripciones/pagos/importaciones/confirmar', [ImportacionPagoController::class, 'confirmar'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.importaciones.confirmar');

    Route::put('/inscripciones/pagos/importaciones/ubicacion', [ImportacionPagoController::class, 'actualizarUbicacion'])
        ->middleware('permiso:pago_editar')
        ->name('pagos.importaciones.ubicacion');

    Route::delete('/inscripciones/pagos/importaciones/previsualizacion', [ImportacionPagoController::class, 'cancelar'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.importaciones.cancelar');

    Route::delete('/inscripciones/pagos/importaciones/{importacion}', [ImportacionPagoController::class, 'destroy'])
        ->whereNumber('importacion')
        ->middleware('permiso:pago_eliminar')
        ->name('pagos.importaciones.destroy');

    Route::post('/inscripciones/pagos/importaciones/{importacion}/validar-pendientes', [ImportacionPagoController::class, 'validarPendientes'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.importaciones.validar-pendientes');

    Route::get('/inscripciones/pagos/importaciones/obligaciones', [ImportacionPagoController::class, 'obligaciones'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.importaciones.obligaciones');

    Route::post('/inscripciones/pagos/importaciones/pagos/{detalle}/asociar', [ImportacionPagoController::class, 'asociar'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.importaciones.asociar');

    Route::get('/inscripciones/pagos/validar', [ValidarPagoController::class, 'index'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.validar');

    Route::post('/inscripciones/pagos/validar', [ValidarPagoController::class, 'confirmar'])
        ->middleware('permiso:pago_crear')
        ->name('pagos.validar.confirmar');

    // Reportes
    Route::get('/reportes/inscripciones', [ReporteInscripcionController::class, 'index'])
        ->middleware('permiso:reporte_inscripcion_indice')
        ->name('reportes.inscripciones.index');

    Route::get('/reportes/inscripciones/exportar', [ReporteInscripcionController::class, 'exportar'])
        ->middleware('permiso:reporte_inscripcion_exportar_excel')
        ->name('reportes.inscripciones.exportar');

    Route::get('/reportes/inscripciones/lista', [ReporteInscripcionController::class, 'lista'])
        ->middleware('permiso:reporte_inscripcion_exportar_excel')
        ->name('reportes.inscripciones.lista');
});
