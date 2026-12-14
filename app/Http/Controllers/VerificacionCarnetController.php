<?php

namespace App\Http\Controllers;

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoObligacionPago;
use App\Models\FotoPostulante;
use App\Models\Inscripcion;
use App\Support\DocumentosInscripcion;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class VerificacionCarnetController extends Controller
{
    /**
     * Página pública a la que lleva el QR del carnet: si el estudiante es APTO o aún debe parte
     * del pago, sus datos, la modalidad de pago de su inscripción y el monto pagado. Si la
     * inscripción tiene carnet, también la foto (para comparar con quien lo porta) y el aula con
     * su turno, para que el estudiante sepa a dónde ir.
     */
    public function __invoke(string $token, DocumentosInscripcion $documentos): View
    {
        $inscripcion = Inscripcion::query()
            ->with(['persona', 'proceso', 'sede', 'carrera', 'turno', 'procesoAula.aula'])
            ->where('token_verificacion_ins', $token)
            ->firstOrFail();

        $persona = $inscripcion->persona;
        $documento = (string) $persona?->numero_documento_per;
        $esApto = $inscripcion->estado_ins === EstadoInscripcion::Activo;
        $conCarnet = $inscripcion->emiteCarnet();
        $aula = $inscripcion->procesoAula?->aula;

        return view('verificacion-carnet', [
            'esValido' => $esApto,
            'conCarnet' => $conCarnet,
            'faltaPagar' => ! $esApto && $conCarnet
                ? 'S/ '.number_format((float) $inscripcion->obligacionInscripcion()?->saldo_iop, 2)
                : null,
            'foto' => $conCarnet ? FotoPostulante::deDocumento($documento)?->comoDataUri() : null,
            'aula' => $aula?->nombre_aul,
            'ubicacionAula' => $aula?->ubicacion() ?: null,
            'nombre' => trim($persona?->nombres_per.' '.$persona?->apellido_paterno_per.' '.$persona?->apellido_materno_per),
            'documento' => Str::mask($documento, '*', 0, max(strlen($documento) - 4, 0)),
            'proceso' => $inscripcion->proceso?->nombre_pro,
            'tipoSede' => $inscripcion->sede?->etiquetaTipo() ?? 'Sede',
            'sede' => $inscripcion->sede?->nombre_sed,
            'carrera' => $inscripcion->carrera?->nombre_car,
            'turno' => $inscripcion->turno?->descripcionConHorario(),
            ...$this->pago($inscripcion, $documentos),
        ]);
    }

    /**
     * @return array{modalidadPago: ?string, montoPagado: ?string}
     */
    private function pago(Inscripcion $inscripcion, DocumentosInscripcion $documentos): array
    {
        ['obligacion' => $obligacion, 'pagos' => $pagos] = $documentos->pagoDeInscripcion($inscripcion);

        if ($obligacion === null) {
            return $inscripcion->esPorConvenio()
                ? ['modalidadPago' => 'CONVENIO N° '.$inscripcion->convenio()?->numero_convenio_pcv, 'montoPagado' => 'A cargo de la municipalidad']
                : ['modalidadPago' => null, 'montoPagado' => null];
        }

        $monto = 'S/ '.number_format((float) $pagos->sum('monto_ipa'), 2);

        return [
            'modalidadPago' => $obligacion->reglaPago?->conceptoPago?->nombre_cpg,
            'montoPagado' => $obligacion->estado_iop === EstadoObligacionPago::Exonerado ? $monto.' (exonerado)' : $monto,
        ];
    }
}
