<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\Turno;
use App\Support\Reportes\ListaEstudiantesAula;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Listas de estudiantes por aula en PDF, para imprimir: las del turno (desde Turnos) o la
 * de una sola aula (desde Aulas por proceso).
 */
class ListaAulaController extends Controller
{
    public function turno(Request $request, Turno $turno, ListaEstudiantesAula $listas): Response
    {
        $proceso = $request->filled('proceso') ? Proceso::query()->findOrFail((int) $request->query('proceso')) : Proceso::actual();
        abort_if($proceso === null, 404, 'No hay un proceso vigente.');

        return $listas->delTurno($proceso, $turno)->stream("lista-{$turno->codigo_tur}-{$proceso->nombre_pro}.pdf");
    }

    public function aula(ProcesoAula $asignacion, ListaEstudiantesAula $listas): Response
    {
        $asignacion->loadMissing(['aula', 'proceso']);

        return $listas->delAula($asignacion)->stream("lista-{$asignacion->aula?->nombre_aul}-{$asignacion->proceso?->nombre_pro}.pdf");
    }
}
