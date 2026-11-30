<?php

namespace App\Http\Requests\Inscripciones;

use App\Support\Inscripcion\DocumentoBeneficio;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Documento escaneado del beneficio (constancia o resolución) que se sube desde el detalle
 * de la inscripción, con su N° (se puede corregir al subirlo).
 */
class DocumentoBeneficioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['numero' => mb_strtoupper(trim((string) $this->input('numero')), 'UTF-8')]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'numero' => ['required', 'string', 'max:60'],
            ...DocumentoBeneficio::reglas('documento'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'numero.required' => 'Ingrese el N° del documento.',
            'numero.max' => 'El N° no debe superar los 60 caracteres.',
            ...DocumentoBeneficio::mensajes('documento'),
        ];
    }
}
