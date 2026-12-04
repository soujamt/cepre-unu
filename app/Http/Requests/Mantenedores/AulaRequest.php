<?php

namespace App\Http\Requests\Mantenedores;

use App\Enums\LugarAula;
use App\Enums\PisoAula;
use App\Http\Requests\CatalogoRequest;
use App\Models\Aula;
use Illuminate\Validation\Rule;

class AulaRequest extends CatalogoRequest
{
    /**
     * @return list<string>
     */
    protected function camposEnMayusculas(): array
    {
        return ['nombre'];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['virtual' => $this->boolean('virtual'), 'enlace' => trim((string) $this->input('enlace')) ?: null]);
    }

    /**
     * El nombre es único dentro de la sede, también frente a aulas eliminadas. El local
     * (UNU o UAP) solo aplica a las aulas de Pucallpa. Un aula virtual no tiene piso ni
     * local, pero puede llevar el enlace de la clase.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Aula|null $aula */
        $aula = $this->route('aula');

        return [
            'id_sede' => ['required', 'integer', Rule::exists('tbl_sede', 'id_sed')->whereNull('eliminado_en')],
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tbl_aula', 'nombre_aul')->where('id_sede', $this->integer('id_sede'))->ignore($aula?->id_aul, 'id_aul'),
            ],
            'virtual' => ['boolean'],
            'piso' => [Rule::excludeIf($this->boolean('virtual')), 'required', Rule::enum(PisoAula::class)],
            'lugar' => [Rule::excludeIf($this->boolean('virtual')), 'nullable', Rule::enum(LugarAula::class)],
            'enlace' => [Rule::excludeIf(! $this->boolean('virtual')), 'nullable', 'url:http,https', 'max:500'],
            'orden' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_sede.required' => 'Seleccione la sede del aula.',
            'id_sede.exists' => 'Seleccione una sede válida.',
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no debe superar los 255 caracteres.',
            'nombre.unique' => 'Ya existe un aula con ese nombre en la sede.',
            'piso.required' => 'El piso es obligatorio.',
            'piso.enum' => 'Seleccione un piso válido.',
            'lugar.enum' => 'Seleccione un lugar válido.',
            'enlace.url' => 'Ingrese un enlace válido, por ejemplo https://meet.google.com/...',
            'enlace.max' => 'El enlace no debe superar los 500 caracteres.',
            'orden.required' => 'El orden es obligatorio.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden debe ser mayor o igual a 1.',
        ];
    }
}
