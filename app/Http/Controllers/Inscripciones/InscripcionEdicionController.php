<?php

namespace App\Http\Controllers\Inscripciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripciones\ActualizarPostulacionRequest;
use App\Models\Inscripcion;
use App\Support\Inscripcion\CambioPostulacion;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Cambio de año de egreso, modalidad, sede, carrera o turno de una inscripción registrada,
 * confirmado con un motivo que queda en el historial. El cambio de carrera y el de turno se
 * cobran con un pago libre del postulante, según la regla de pago vigente de cada uno; el año
 * de egreso y la modalidad se corrigen sin costo.
 */
class InscripcionEdicionController extends Controller
{
    public function edit(string $inscripcion, CambioPostulacion $cambio): Response|RedirectResponse
    {
        $id = decode($inscripcion);
        abort_if($id === null, 404);

        $registro = Inscripcion::query()
            ->with(['persona', 'proceso', 'sede', 'carrera', 'turno', 'modalidadAdmision', 'procesoAula.aula'])
            ->findOrFail($id);

        if (! $cambio->esEditable($registro)) {
            return $this->alDetalle($inscripcion, 'Solo se pueden editar inscripciones que no estén anuladas.', 'warning');
        }

        return Inertia::render('inscripciones/editar', [
            'inscripcion' => [
                'id' => $inscripcion,
                'codigo' => $registro->codigo_ins,
                'estado' => $registro->estado_ins->value,
                'enRevision' => $registro->enRevision(),
                'postulante' => $registro->nombrePostulante(),
                'documento' => $registro->persona?->numero_documento_per,
                'proceso' => $registro->proceso?->nombre_pro,
                'modalidad' => $registro->modalidadAdmision?->nombre_mad,
                'aula' => $registro->procesoAula?->aula?->nombre_aul,
                'anioEgreso' => (string) ($registro->anio_graduacion_ins ?? ''),
                'idModalidad' => (string) ($registro->id_modalidad_admision ?? ''),
                'sede' => (string) $registro->id_sede,
                'carrera' => (string) $registro->id_carrera,
                'turno' => (string) $registro->id_turno,
            ],
            'modalidades' => $cambio->modalidades($registro),
            'anioMaximoOrdinario' => $registro->proceso?->anioEgresoMaximoOrdinario(),
            'anioEgresoMaximo' => (int) now()->format('Y') + 2,
            'turnos' => $cambio->turnos($registro),
            'requisitos' => $cambio->requisitosDeCambio($registro),
            'pagosLibres' => $cambio->pagosLibres($registro),
        ]);
    }

    public function update(ActualizarPostulacionRequest $request, string $inscripcion, CambioPostulacion $cambio): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $cambio->aplicar(
                idInscripcion: $request->inscripcion()->id_ins,
                anioEgreso: (int) $datos['anio_egreso'],
                modalidad: (int) $datos['modalidad'],
                sede: (int) $datos['sede'],
                carrera: (int) $datos['carrera'],
                turno: (int) $datos['turno'],
                motivo: $datos['motivo'],
                pagoCarrera: isset($datos['pago_carrera']) ? (int) $datos['pago_carrera'] : null,
                pagoTurno: isset($datos['pago_turno']) ? (int) $datos['pago_turno'] : null,
            );
        } catch (RuntimeException $error) {
            return back()->withErrors(['cambios' => $error->getMessage()]);
        }

        return $this->alDetalle($inscripcion, "Postulación de la inscripción {$request->inscripcion()->codigo_ins} actualizada. Vuelva a imprimir la ficha y el carnet.");
    }

    private function alDetalle(string $inscripcion, string $mensaje, string $tipo = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $tipo, 'message' => $mensaje]);

        return to_route('inscripciones.detalle', $inscripcion);
    }
}
