<?php

namespace App\Http\Requests\Inscripciones;

use App\Models\Inscripcion;
use App\Models\TipoDocumento;
use App\Support\Inscripcion\DatosPersona;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Corrección de los datos personales de una inscripción, con las mismas reglas del asistente
 * de inscripción y el motivo obligatorio.
 */
class CorregirDatosPersonalesRequest extends FormRequest
{
    private ?Inscripcion $registro = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Con DNI el número queda solo con dígitos, y se vacían los datos que dejan de aplicar.
     */
    protected function prepareForValidation(): void
    {
        $datos = app(DatosPersona::class);
        $formulario = $datos->normalizar($this->only(array_keys($datos->vacio())));
        $tipo = $this->tipoDocumento();

        if ($tipo !== null && $datos->esDni($tipo)) {
            $formulario['numero_documento'] = preg_replace('/\D+/', '', (string) $formulario['numero_documento']) ?? '';
        }

        $this->merge($formulario);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...app(DatosPersona::class)->reglas($this->all(), $this->tipoDocumento()),
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...app(DatosPersona::class)->mensajes(),
            'motivo.required' => 'El motivo de la corrección es obligatorio.',
            'motivo.min' => 'El motivo debe tener al menos 10 caracteres.',
            'motivo.max' => 'El motivo no puede exceder 500 caracteres.',
        ];
    }

    /**
     * Datos de la persona ya validados, sin el motivo.
     *
     * @return array<string, mixed>
     */
    public function formulario(): array
    {
        return collect($this->validated())->except('motivo')->all();
    }

    public function inscripcion(): Inscripcion
    {
        if ($this->registro === null) {
            $id = decode((string) $this->route('inscripcion'));
            abort_if($id === null, 404);

            $this->registro = Inscripcion::query()->with('persona')->findOrFail($id);
        }

        return $this->registro;
    }

    private function tipoDocumento(): ?TipoDocumento
    {
        $id = $this->input('id_tipo_documento');

        return filled($id) && is_numeric($id) ? TipoDocumento::query()->find((int) $id) : null;
    }
}
