<?php

namespace App\Http\Controllers\Inscripciones;

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripciones\DocumentoBeneficioRequest;
use App\Models\InscripcionObligacionPago;
use App\Support\Inscripcion\DocumentoBeneficio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Documento escaneado del beneficio de pago (constancia de parentesco o resolución de beca)
 * desde el detalle de la inscripción: verlo, subirlo o reemplazarlo. Las inscripciones del
 * portal no se aprueban sin él.
 */
class DocumentoBeneficioController extends Controller
{
    public function mostrar(string $inscripcion, string $obligacion, DocumentoBeneficio $documentos): StreamedResponse
    {
        return $documentos->mostrar($this->obligacion($inscripcion, $obligacion));
    }

    public function guardar(DocumentoBeneficioRequest $request, string $inscripcion, string $obligacion, DocumentoBeneficio $documentos): RedirectResponse
    {
        $registro = $this->obligacion($inscripcion, $obligacion);
        $regla = $registro->reglaPago;
        $numero = (string) $request->validated('numero');

        if ($regla?->documento_requerido_rpa === null) {
            throw ValidationException::withMessages(['documento' => 'La modalidad de pago de esta inscripción no pide documento.']);
        }

        if ($registro->inscripcion?->estado_ins === EstadoInscripcion::Anulado) {
            throw ValidationException::withMessages(['documento' => 'La inscripción está anulada.']);
        }

        if ($regla->documento_requerido_rpa === DocumentoBeneficio::CONSTANCIA) {
            $usada = $documentos->constanciaUsadaPorOtro($numero, $registro->inscripcion?->persona?->numero_documento_per, $registro->id_iop);

            if ($usada !== null) {
                throw ValidationException::withMessages(['numero' => "La constancia {$numero} ya se usó en la inscripción {$usada->codigo_ins} de otro postulante."]);
            }
        }

        $registro->numero_documento_beneficio_iop = $numero;
        $documentos->adjuntar($registro, $request->file('documento'));

        Inertia::flash('toast', ['type' => 'success', 'message' => Str::ucfirst((string) $regla->nombreDocumento()).' escaneada guardada.']);

        return back();
    }

    private function obligacion(string $inscripcion, string $obligacion): InscripcionObligacionPago
    {
        $id = decode($inscripcion);
        abort_if($id === null, 404);

        return InscripcionObligacionPago::query()
            ->with(['reglaPago', 'inscripcion.proceso', 'inscripcion.persona'])
            ->where('id_inscripcion', $id)
            ->findOrFail((int) $obligacion);
    }
}
