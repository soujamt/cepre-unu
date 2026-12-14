<?php

namespace App\Http\Requests\Inscripciones;

use App\Models\Inscripcion;
use App\Support\Inscripcion\CambioPostulacion;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Cambio de año de egreso, modalidad, sede, carrera o turno de una inscripción, con el
 * motivo obligatorio. Las opciones se validan contra la oferta del proceso de la propia
 * inscripción en la modalidad elegida; los pagos del cambio de carrera y de turno los
 * valida CambioPostulacion al aplicar.
 */
class ActualizarPostulacionRequest extends FormRequest
{
    private ?Inscripcion $registro = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $cambio = app(CambioPostulacion::class);
        $inscripcion = $this->inscripcion();

        return [
            'anio_egreso' => ['required', 'integer', 'digits:4', 'min:1950', 'max:'.$this->anioEgresoMaximo()],
            'modalidad' => ['required', 'integer', function (string $atributo, mixed $valor, Closure $falla) use ($cambio, $inscripcion): void {
                if (! $cambio->modalidadValida($inscripcion, (int) $valor)) {
                    $falla('La modalidad no está habilitada en el proceso de la inscripción.');
                }
            }],
            'sede' => ['required', 'integer', function (string $atributo, mixed $valor, Closure $falla) use ($cambio, $inscripcion): void {
                if (! $cambio->sedeValida($inscripcion, (int) $this->input('modalidad'), (int) $valor)) {
                    $falla('La sede no tiene carreras habilitadas para esa modalidad en el proceso de la inscripción.');
                }
            }],
            'carrera' => ['required', 'integer', function (string $atributo, mixed $valor, Closure $falla) use ($cambio, $inscripcion): void {
                if (! $cambio->carreraValida($inscripcion, (int) $this->input('modalidad'), (int) $this->input('sede'), (int) $valor)) {
                    $falla('La carrera no está habilitada en esa sede y modalidad para el proceso.');
                }
            }],
            'turno' => ['required', 'integer', function (string $atributo, mixed $valor, Closure $falla) use ($cambio, $inscripcion): void {
                if (! $cambio->turnoValido($inscripcion, (int) $this->input('sede'), (int) $valor)) {
                    $falla('El turno no tiene aulas habilitadas de esa sede en el proceso.');
                }
            }],
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
            'pago_carrera' => ['nullable', 'integer'],
            'pago_turno' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'anio_egreso.required' => 'El año de egreso es obligatorio.',
            'anio_egreso.integer' => 'El año de egreso debe ser numérico.',
            'anio_egreso.digits' => 'El año de egreso debe tener 4 dígitos.',
            'anio_egreso.min' => 'El año de egreso no puede ser menor a 1950.',
            'anio_egreso.max' => 'El año de egreso no puede ser mayor a '.$this->anioEgresoMaximo().' (alumnos de 4.° de secundaria).',
            'modalidad.required' => 'La modalidad es obligatoria.',
            'sede.required' => 'La sede es obligatoria.',
            'carrera.required' => 'La carrera es obligatoria.',
            'turno.required' => 'El turno es obligatorio.',
            'motivo.required' => 'El motivo del cambio es obligatorio.',
            'motivo.min' => 'El motivo debe tener al menos 10 caracteres.',
            'motivo.max' => 'El motivo no puede exceder 500 caracteres.',
        ];
    }

    /**
     * Último año de egreso aceptado: el de quien hoy cursa 4.° de secundaria, como en el alta.
     */
    public function anioEgresoMaximo(): int
    {
        return (int) now()->format('Y') + 2;
    }

    public function inscripcion(): Inscripcion
    {
        if ($this->registro === null) {
            $id = decode((string) $this->route('inscripcion'));
            abort_if($id === null, 404);

            $this->registro = Inscripcion::query()->with(['modalidadAdmision', 'proceso', 'sede', 'carrera', 'turno'])->findOrFail($id);
        }

        return $this->registro;
    }
}
