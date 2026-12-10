<?php

namespace App\Http\Requests\Pagos;

use App\Models\ImportacionBancoDetalle;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CorregirDniPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => trim((string) $this->input('dni')),
            'observacion' => trim((string) $this->input('observacion')),
        ]);
    }

    /**
     * El DNI nuevo debe ser otro y la observación explica por qué se corrige.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var ImportacionBancoDetalle $pago */
        $pago = $this->route('pago');

        return [
            'dni' => [
                'required',
                'regex:/^\d{8,12}$/',
                function (string $attribute, mixed $value, Closure $fail) use ($pago): void {
                    if (ltrim((string) $value, '0') === ltrim((string) $pago->numero_documento_ibd, '0')) {
                        $fail('Es el mismo DNI que ya tiene el pago.');
                    }
                },
            ],
            'observacion' => ['required', 'string', 'min:10', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.required' => 'Ingrese el DNI correcto.',
            'dni.regex' => 'El DNI debe tener entre 8 y 12 dígitos.',
            'observacion.required' => 'Indique el motivo de la corrección.',
            'observacion.min' => 'El motivo debe tener al menos 10 caracteres.',
            'observacion.max' => 'El motivo no debe superar los 255 caracteres.',
        ];
    }
}
