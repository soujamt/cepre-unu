<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Models\Proceso;
use App\Models\ProcesoAula;
use App\Models\Turno;
use App\Support\Reportes\ListaEstudiantesAula;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Listas de estudiantes por aula en Excel, para imprimir: las del turno (desde Turnos,
 * una hoja por aula) o la de una sola aula (desde Aulas por proceso).
 */
class ListaAulaController extends Controller
{
    public function turno(Request $request, Turno $turno, ListaEstudiantesAula $listas): BinaryFileResponse
    {
        $proceso = $request->filled('proceso') ? Proceso::query()->findOrFail((int) $request->query('proceso')) : Proceso::actual();
        abort_if($proceso === null, 404, 'No hay un proceso vigente.');

        return Excel::download($listas->delTurno($proceso, $turno), 'lista-'.Str::slug($turno->codigo_tur.' '.$proceso->nombre_pro).'.xlsx');
    }

    public function aula(ProcesoAula $asignacion, ListaEstudiantesAula $listas): BinaryFileResponse
    {
        $asignacion->loadMissing(['aula', 'proceso']);

        return Excel::download($listas->delAula($asignacion), 'lista-'.Str::slug($asignacion->aula?->nombre_aul.' '.$asignacion->proceso?->nombre_pro).'.xlsx');
    }
}
