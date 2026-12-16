<?php

namespace App\Http\Controllers\Inscripciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripciones\CorregirDatosPersonalesRequest;
use App\Models\Inscripcion;
use App\Models\TipoDocumento;
use App\Services\ReniecService;
use App\Support\Inscripcion\CorreccionDatosPersonales;
use App\Support\Inscripcion\DatosPersona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Corrección de los datos personales (nombres, documento, nacimiento, contacto...) de una
 * inscripción registrada, confirmada con un motivo que queda en el historial.
 */
class InscripcionDatosPersonalesController extends Controller
{
    public function edit(string $inscripcion, CorreccionDatosPersonales $correccion, DatosPersona $datos): Response|RedirectResponse
    {
        $registro = $this->inscripcion($inscripcion);
        $persona = $registro->persona;
        abort_if($persona === null, 404);

        if (! $correccion->esCorregible($registro)) {
            return $this->alDetalle($inscripcion, 'Solo se pueden corregir inscripciones que no estén anuladas.', 'warning');
        }

        $persona->loadMissing(['ubigeoNacimiento', 'ubigeoDomicilio']);

        return Inertia::render('inscripciones/datos-personales', [
            'inscripcion' => [
                'id' => $inscripcion,
                'codigo' => $registro->codigo_ins,
                'estado' => $registro->estado_ins->value,
                'enRevision' => $registro->enRevision(),
                'postulante' => $registro->nombrePostulante(),
                'documento' => $persona->numero_documento_per,
                'proceso' => $registro->proceso?->nombre_pro,
            ],
            'persona' => $datos->desdePersona($persona),
            'etiquetas' => [
                'ubigeoNacimiento' => $correccion->etiquetaUbigeo($persona->ubigeoNacimiento),
                'ubigeoDomicilio' => $correccion->etiquetaUbigeo($persona->ubigeoDomicilio),
            ],
            'catalogos' => $correccion->catalogos(),
        ]);
    }

    public function update(CorregirDatosPersonalesRequest $request, string $inscripcion, CorreccionDatosPersonales $correccion): RedirectResponse
    {
        try {
            $correccion->aplicar($request->inscripcion()->id_ins, $request->formulario(), $request->validated('motivo'));
        } catch (RuntimeException $error) {
            return back()->withErrors(['cambios' => $error->getMessage()]);
        }

        return $this->alDetalle($inscripcion, "Datos personales de la inscripción {$request->inscripcion()->codigo_ins} corregidos. Vuelva a imprimir la ficha y el carnet.");
    }

    /**
     * Revisa el documento escrito: si otra persona ya lo tiene y, con DNI y ?reniec=1, los
     * nombres en RENIEC.
     */
    public function documento(Request $request, string $inscripcion, CorreccionDatosPersonales $correccion, DatosPersona $datos, ReniecService $reniec): JsonResponse
    {
        $validados = $request->validate([
            'tipo' => ['required', 'integer', 'exists:tbl_tipo_documento,id_tdo'],
            'numero' => ['required', 'string', 'max:25'],
            'reniec' => ['nullable', 'boolean'],
        ]);
        $registro = $this->inscripcion($inscripcion);
        $tipo = TipoDocumento::query()->findOrFail((int) $validados['tipo']);
        $esDni = $datos->esDni($tipo);
        $numero = $esDni ? (preg_replace('/\D+/', '', $validados['numero']) ?? '') : trim($validados['numero']);
        $consulta = $esDni && $request->boolean('reniec') ? $reniec->consultar($numero) : null;

        return response()->json([
            'numero' => $numero,
            'registrado' => $correccion->documentoRegistrado($registro, $tipo->id_tdo, $numero),
            'reniec' => $consulta === null ? null : [
                'encontrado' => ($consulta['success'] ?? false) === true,
                'disponible' => ($consulta['disponible'] ?? true) !== false,
                'mensaje' => ($consulta['success'] ?? false) === true
                    ? 'Nombres según RENIEC. Revíselos antes de guardar.'
                    : (string) ($consulta['message'] ?? 'No se pudo consultar RENIEC.'),
                'datos' => ($consulta['success'] ?? false) === true ? [
                    'nombres' => (string) data_get($consulta, 'data.nombres', ''),
                    'apellido_paterno' => (string) data_get($consulta, 'data.apellido_paterno', ''),
                    'apellido_materno' => (string) data_get($consulta, 'data.apellido_materno', ''),
                ] : null,
            ],
        ]);
    }

    private function inscripcion(string $inscripcion): Inscripcion
    {
        $id = decode($inscripcion);
        abort_if($id === null, 404);

        return Inscripcion::query()->with(['persona', 'proceso'])->findOrFail($id);
    }

    private function alDetalle(string $inscripcion, string $mensaje, string $tipo = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $tipo, 'message' => $mensaje]);

        return to_route('inscripciones.detalle', $inscripcion);
    }
}
