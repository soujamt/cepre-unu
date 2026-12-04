<?php

namespace App\Http\Requests\Mantenedores;

use App\Enums\TipoSede;
use App\Http\Requests\CatalogoRequest;
use App\Models\Sede;
use Illuminate\Validation\Rule;

class SedeRequest extends CatalogoRequest
{
    /**
     * @return list<string>
     */
    protected function camposEnMayusculas(): array
    {
        return ['codigo', 'nombre', 'direccion'];
    }

    /**
     * El código, el número y el nombre son únicos también frente a sedes eliminadas. El
     * número (01 a 99) va en el número de registro de las inscripciones de la sede.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Sede|null $sede */
        $sede = $this->route('sede');

        return [
            'codigo' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('tbl_sede', 'codigo_sed')->ignore($sede?->id_sed, 'id_sed')],
            'numero' => ['required', 'integer', 'between:1,99', Rule::unique('tbl_sede', 'numero_sed')->ignore($sede?->id_sed, 'id_sed')],
            'nombre' => ['required', 'string', 'max:255', Rule::unique('tbl_sede', 'nombre_sed')->ignore($sede?->id_sed, 'id_sed')],
            'tipo' => ['required', Rule::enum(TipoSede::class)],
            'id_ubigeo' => ['required', 'string', 'size:6', 'exists:tbl_ubigeo,id_ubi'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El código es obligatorio.',
            'codigo.max' => 'El código no debe superar los 20 caracteres.',
            'codigo.regex' => 'El código solo admite letras, números, guion y guion bajo.',
            'codigo.unique' => 'Ya existe una sede con ese código.',
            'numero.required' => 'El número para el registro es obligatorio.',
            'numero.integer' => 'El número para el registro debe ser un número entero.',
            'numero.between' => 'El número para el registro debe estar entre 1 y 99.',
            'numero.unique' => 'Otra sede ya usa ese número para el registro.',
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no debe superar los 255 caracteres.',
            'nombre.unique' => 'Ya existe una sede con ese nombre.',
            'tipo.required' => 'Seleccione el tipo de sede.',
            'tipo.enum' => 'Seleccione un tipo de sede válido.',
            'id_ubigeo.required' => 'El ubigeo es obligatorio.',
            'id_ubigeo.size' => 'Seleccione un ubigeo válido.',
            'id_ubigeo.exists' => 'Seleccione un ubigeo válido.',
            'direccion.max' => 'La dirección no debe superar los 255 caracteres.',
        ];
    }
}
