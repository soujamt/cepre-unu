<?php

namespace App\Http\Requests\ConfiguracionAcademica;

use App\Enums\TipoSede;
use App\Http\Requests\CatalogoRequest;
use App\Models\ProcesoConvenio;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ConvenioRequest extends CatalogoRequest
{
    /**
     * @return list<string>
     */
    protected function camposEnMayusculas(): array
    {
        return ['numero_convenio'];
    }

    /**
     * La municipalidad es una sede de tipo convenio y tiene un solo convenio por proceso.
     * El cupo se amplía con una adenda, pero no puede quedar por debajo de los alumnos
     * ya inscritos.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var ProcesoConvenio|null $convenio */
        $convenio = $this->route('convenio');

        return [
            'id_proceso' => ['required', 'integer', Rule::exists('tbl_proceso', 'id_pro')->whereNull('eliminado_en')],
            'id_sede' => [
                'required',
                'integer',
                Rule::exists('tbl_sede', 'id_sed')->where('tipo_sed', TipoSede::Convenio->value)->whereNull('eliminado_en'),
                Rule::unique('tbl_proceso_convenio', 'id_sede')->where('id_proceso', $this->integer('id_proceso'))->whereNull('eliminado_en')->ignore($convenio?->id_pcv, 'id_pcv'),
            ],
            'numero_convenio' => ['required', 'string', 'max:100'],
            'cupo_maximo' => ['required', 'integer', 'min:1', 'max:9999'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var ProcesoConvenio|null $convenio */
                $convenio = $this->route('convenio');

                if ($convenio === null || $validator->errors()->has('cupo_maximo')) {
                    return;
                }

                $inscritos = $convenio->inscritos();

                if ($this->integer('cupo_maximo') < $inscritos) {
                    $validator->errors()->add('cupo_maximo', "El cupo no puede ser menor que los {$inscritos} alumnos ya inscritos.");
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_proceso.required' => 'Seleccione el proceso.',
            'id_proceso.exists' => 'Seleccione un proceso válido.',
            'id_sede.required' => 'Seleccione la municipalidad.',
            'id_sede.exists' => 'Seleccione una municipalidad registrada como sede de tipo convenio.',
            'id_sede.unique' => 'La municipalidad ya tiene un convenio en este proceso.',
            'numero_convenio.required' => 'El número del convenio es obligatorio.',
            'numero_convenio.max' => 'El número del convenio no debe superar los 100 caracteres.',
            'cupo_maximo.required' => 'El cupo es obligatorio.',
            'cupo_maximo.integer' => 'El cupo debe ser un número entero.',
            'cupo_maximo.min' => 'El cupo debe ser de al menos 1 alumno.',
            'cupo_maximo.max' => 'El cupo no debe superar los 9999 alumnos.',
            'fecha_inicio.date' => 'Ingrese una fecha de inicio válida.',
            'fecha_fin.date' => 'Ingrese una fecha de fin válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
        ];
    }
}
