<?php

namespace App\Support\Inscripcion;

use App\Enums\EstadoCatalogo;
use App\Enums\SexoPersona;
use App\Enums\TipoLenguaMaternaPersona;
use App\Models\Persona;
use App\Models\TipoDocumento;
use Closure;

/**
 * Formulario de los datos personales del postulante: lo usan el asistente de inscripción
 * (paso de datos personales) y la corrección de datos de una inscripción registrada, para
 * que los dos validen y guarden igual.
 */
class DatosPersona
{
    /**
     * Formulario vacío.
     *
     * @return array<string, string|bool>
     */
    public function vacio(): array
    {
        return [
            'id_tipo_documento' => '',
            'numero_documento' => '',
            'solo_un_apellido' => false,
            'tiene_apellido_casada' => false,
            'apellido_paterno' => '',
            'apellido_materno' => '',
            'apellido_casada' => '',
            'nombres' => '',
            'fecha_nacimiento' => '',
            'sexo' => '',
            'id_estado_civil' => '',
            'id_pais_nacimiento' => '',
            'id_nacionalidad' => '',
            'id_ubigeo_nacimiento' => '',
            'id_ubigeo_domicilio' => '',
            'direccion' => '',
            'celular' => '',
            'telefono' => '',
            'correo_electronico' => '',
            'nombre_apoderado' => '',
            'celular_apoderado' => '',
            'discapacidad' => false,
            'id_tipo_discapacidad' => '',
            'tipo_lengua_materna' => '',
            'id_identidad_etnica' => '',
            'id_lengua_nativa' => '',
            'id_lengua_extranjera' => '',
            'observacion' => '',
        ];
    }

    /**
     * Formulario con los datos registrados de la persona.
     *
     * @return array<string, string|bool>
     */
    public function desdePersona(Persona $persona): array
    {
        return $this->normalizar([
            'id_tipo_documento' => (string) $persona->id_tipo_documento,
            'numero_documento' => (string) $persona->numero_documento_per,
            'solo_un_apellido' => (bool) $persona->solo_un_apellido_per,
            'tiene_apellido_casada' => filled($persona->apellido_casada_per),
            'apellido_paterno' => (string) ($persona->apellido_paterno_per ?? ''),
            'apellido_materno' => (string) ($persona->apellido_materno_per ?? ''),
            'apellido_casada' => (string) ($persona->apellido_casada_per ?? ''),
            'nombres' => (string) ($persona->nombres_per ?? ''),
            'fecha_nacimiento' => $persona->fecha_nacimiento_per?->format('Y-m-d') ?? '',
            'sexo' => $persona->sexo_per?->value ?? '',
            'id_estado_civil' => (string) ($persona->id_estado_civil ?? ''),
            'id_pais_nacimiento' => (string) ($persona->id_pais_nacimiento ?? ''),
            'id_nacionalidad' => (string) ($persona->id_nacionalidad ?? ''),
            'id_ubigeo_nacimiento' => (string) ($persona->id_ubigeo_nacimiento ?? ''),
            'id_ubigeo_domicilio' => (string) ($persona->id_ubigeo_domicilio ?? ''),
            'direccion' => (string) ($persona->direccion_per ?? ''),
            'celular' => (string) ($persona->celular_per ?? ''),
            'telefono' => (string) ($persona->telefono_per ?? ''),
            'correo_electronico' => (string) ($persona->correo_electronico_per ?? ''),
            'nombre_apoderado' => (string) ($persona->nombre_apoderado_per ?? ''),
            'celular_apoderado' => (string) ($persona->celular_apoderado_per ?? ''),
            'discapacidad' => (bool) $persona->discapacidad_per,
            'id_tipo_discapacidad' => (string) ($persona->id_tipo_discapacidad ?? ''),
            'tipo_lengua_materna' => $persona->tipo_lengua_materna_per?->value ?? '',
            'id_identidad_etnica' => (string) ($persona->id_identidad_etnica ?? ''),
            'id_lengua_nativa' => (string) ($persona->id_lengua_nativa ?? ''),
            'id_lengua_extranjera' => (string) ($persona->id_lengua_extranjera ?? ''),
            'observacion' => (string) ($persona->observacion_per ?? ''),
        ]);
    }

    /**
     * Vacía los datos que dejan de aplicar: el segundo apellido con "solo un apellido", el de
     * casado(a), el tipo de discapacidad y la lengua que no corresponde a la lengua materna.
     *
     * @param  array<string, mixed>  $formulario
     * @return array<string, mixed>
     */
    public function normalizar(array $formulario): array
    {
        $formulario = [...$this->vacio(), ...$formulario];
        $lengua = $formulario['tipo_lengua_materna'];

        if ($formulario['solo_un_apellido']) {
            $formulario['apellido_materno'] = '';
        }

        if (! $formulario['tiene_apellido_casada']) {
            $formulario['apellido_casada'] = '';
        }

        if (! $formulario['discapacidad']) {
            $formulario['id_tipo_discapacidad'] = '';
        }

        if ($lengua !== TipoLenguaMaternaPersona::Nativa->value) {
            $formulario['id_lengua_nativa'] = '';
        }

        if ($lengua !== TipoLenguaMaternaPersona::Extranjera->value) {
            $formulario['id_lengua_extranjera'] = '';
        }

        return $formulario;
    }

    /**
     * Reglas de validación. $prefijo es el nombre del formulario en el asistente ("personaForm.").
     *
     * @param  array<string, mixed>  $formulario
     * @return array<string, list<mixed>>
     */
    public function reglas(array $formulario, ?TipoDocumento $tipoDocumento, string $prefijo = ''): array
    {
        $formulario = [...$this->vacio(), ...$formulario];
        $siFalta = fn (bool $obligatorio, string $mensaje): Closure => function (string $atributo, mixed $valor, Closure $falla) use ($obligatorio, $mensaje): void {
            if ($obligatorio && blank($valor)) {
                $falla($mensaje);
            }
        };

        return collect([
            'id_tipo_documento' => ['required', 'integer', 'exists:tbl_tipo_documento,id_tdo'],
            'numero_documento' => [
                'required',
                'string',
                'max:25',
                function (string $atributo, mixed $valor, Closure $falla) use ($tipoDocumento): void {
                    if ($tipoDocumento === null || blank($valor)) {
                        return;
                    }

                    $longitud = mb_strlen(trim((string) $valor));

                    if ($tipoDocumento->longitud_minima_tdo !== null && $longitud < (int) $tipoDocumento->longitud_minima_tdo) {
                        $falla("El numero de documento debe tener al menos {$tipoDocumento->longitud_minima_tdo} caracteres.");

                        return;
                    }

                    if ($tipoDocumento->longitud_maxima_tdo !== null && $longitud > (int) $tipoDocumento->longitud_maxima_tdo) {
                        $falla("El numero de documento no debe superar {$tipoDocumento->longitud_maxima_tdo} caracteres.");
                    }
                },
            ],
            'solo_un_apellido' => ['boolean'],
            'tiene_apellido_casada' => ['boolean'],
            'apellido_paterno' => ['required', 'string', 'max:255'],
            'apellido_materno' => ['nullable', 'string', 'max:255', $siFalta(! $formulario['solo_un_apellido'], 'El segundo apellido es obligatorio cuando no se marca solo un apellido.')],
            'apellido_casada' => ['nullable', 'string', 'max:255', $siFalta((bool) $formulario['tiene_apellido_casada'], 'Debe registrar el apellido de casado(a).')],
            'nombres' => ['required', 'string', 'max:255'],
            'fecha_nacimiento' => ['required', 'date'],
            'sexo' => ['required', 'in:'.collect(SexoPersona::cases())->pluck('value')->implode(',')],
            'id_estado_civil' => ['required', 'integer', 'exists:tbl_estado_civil,id_eci'],
            'id_pais_nacimiento' => ['required', 'integer', 'exists:tbl_pais,id_pai'],
            'id_nacionalidad' => ['required', 'integer', 'exists:tbl_nacionalidad,id_nac'],
            'id_ubigeo_nacimiento' => ['required', 'string', 'exists:tbl_ubigeo,id_ubi'],
            'id_ubigeo_domicilio' => ['required', 'string', 'exists:tbl_ubigeo,id_ubi'],
            'direccion' => ['required', 'string', 'max:255'],
            'celular' => ['required', 'regex:/^9\d{8}$/'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo_electronico' => ['required', 'email', 'max:255'],
            'nombre_apoderado' => ['required', 'string', 'max:255'],
            'celular_apoderado' => ['required', 'regex:/^9\d{8}$/'],
            'discapacidad' => ['boolean'],
            'id_tipo_discapacidad' => ['nullable', 'integer', 'exists:tbl_tipo_discapacidad,id_tdi', $siFalta((bool) $formulario['discapacidad'], 'Debe seleccionar el tipo de discapacidad.')],
            'tipo_lengua_materna' => ['required', 'in:'.collect(TipoLenguaMaternaPersona::cases())->pluck('value')->implode(',')],
            'id_identidad_etnica' => ['nullable', 'integer', 'exists:tbl_identidad_etnica,id_iet'],
            'id_lengua_nativa' => ['nullable', 'integer', 'exists:tbl_lengua_nativa,id_lna', $siFalta($formulario['tipo_lengua_materna'] === TipoLenguaMaternaPersona::Nativa->value, 'Debe seleccionar la lengua nativa.')],
            'id_lengua_extranjera' => ['nullable', 'integer', 'exists:tbl_lengua_extranjera,id_lex', $siFalta($formulario['tipo_lengua_materna'] === TipoLenguaMaternaPersona::Extranjera->value, 'Debe seleccionar la lengua extranjera.')],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ])->mapWithKeys(fn (array $reglas, string $campo): array => [$prefijo.$campo => $reglas])->all();
    }

    /**
     * @return array<string, string>
     */
    public function mensajes(string $prefijo = ''): array
    {
        return collect([
            'id_tipo_documento.required' => 'El tipo de documento es obligatorio.',
            'numero_documento.required' => 'El numero de documento es obligatorio.',
            'apellido_paterno.required' => 'El primer apellido es obligatorio.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'sexo.required' => 'El sexo es obligatorio.',
            'id_estado_civil.required' => 'El estado civil es obligatorio.',
            'id_pais_nacimiento.required' => 'El pais de nacimiento es obligatorio.',
            'id_nacionalidad.required' => 'La nacionalidad es obligatoria.',
            'id_ubigeo_nacimiento.required' => 'El ubigeo de nacimiento es obligatorio.',
            'id_ubigeo_domicilio.required' => 'El ubigeo de domicilio es obligatorio.',
            'direccion.required' => 'La direccion es obligatoria.',
            'tipo_lengua_materna.required' => 'El tipo de lengua materna es obligatorio.',
            'correo_electronico.email' => 'El correo electronico debe ser valido.',
            'correo_electronico.required' => 'El correo electronico es obligatorio.',
            'celular.required' => 'El celular es obligatorio.',
            'celular.regex' => 'El celular debe tener 9 dígitos y empezar con 9.',
            'nombre_apoderado.required' => 'El nombre del apoderado o contacto de emergencia es obligatorio.',
            'celular_apoderado.required' => 'El celular del apoderado es obligatorio.',
            'celular_apoderado.regex' => 'El celular del apoderado debe tener 9 dígitos y empezar con 9.',
        ])->mapWithKeys(fn (string $mensaje, string $regla): array => [$prefijo.$regla => $mensaje])->all();
    }

    /**
     * Columnas de tbl_persona a partir del formulario ya validado: nombres en mayúsculas,
     * correo en minúsculas y vacíos como nulos.
     *
     * @param  array<string, mixed>  $formulario
     * @return array<string, mixed>
     */
    public function atributos(array $formulario): array
    {
        $formulario = $this->normalizar($formulario);
        $lengua = $formulario['tipo_lengua_materna'];

        return [
            'id_tipo_documento' => (int) $formulario['id_tipo_documento'],
            'numero_documento_per' => trim((string) $formulario['numero_documento']),
            'solo_un_apellido_per' => (bool) $formulario['solo_un_apellido'],
            'apellido_paterno_per' => $this->mayusculas($formulario['apellido_paterno']),
            'apellido_materno_per' => $formulario['solo_un_apellido'] ? null : $this->mayusculas($formulario['apellido_materno']),
            'apellido_casada_per' => $formulario['tiene_apellido_casada'] ? $this->mayusculas($formulario['apellido_casada']) : null,
            'nombres_per' => $this->mayusculas($formulario['nombres']),
            'fecha_nacimiento_per' => $formulario['fecha_nacimiento'],
            'sexo_per' => $formulario['sexo'],
            'id_estado_civil' => (int) $formulario['id_estado_civil'],
            'id_pais_nacimiento' => (int) $formulario['id_pais_nacimiento'],
            'id_nacionalidad' => (int) $formulario['id_nacionalidad'],
            'id_ubigeo_nacimiento' => $formulario['id_ubigeo_nacimiento'],
            'id_ubigeo_domicilio' => $formulario['id_ubigeo_domicilio'],
            'direccion_per' => $this->mayusculas($formulario['direccion']),
            'celular_per' => $this->recortado($formulario['celular']),
            'telefono_per' => $this->recortado($formulario['telefono']),
            'correo_electronico_per' => ($correo = $this->recortado($formulario['correo_electronico'])) === null ? null : mb_strtolower($correo, 'UTF-8'),
            'nombre_apoderado_per' => $this->mayusculas($formulario['nombre_apoderado']),
            'celular_apoderado_per' => $this->recortado($formulario['celular_apoderado']),
            'discapacidad_per' => (bool) $formulario['discapacidad'],
            'id_tipo_discapacidad' => $formulario['discapacidad'] ? (int) $formulario['id_tipo_discapacidad'] : null,
            'tipo_lengua_materna_per' => $lengua,
            'id_identidad_etnica' => filled($formulario['id_identidad_etnica']) ? (int) $formulario['id_identidad_etnica'] : null,
            'id_lengua_nativa' => $lengua === TipoLenguaMaternaPersona::Nativa->value ? (int) $formulario['id_lengua_nativa'] : null,
            'id_lengua_extranjera' => $lengua === TipoLenguaMaternaPersona::Extranjera->value ? (int) $formulario['id_lengua_extranjera'] : null,
            'observacion_per' => $this->mayusculas($formulario['observacion']),
            'estado_per' => EstadoCatalogo::Habilitado->value,
        ];
    }

    /**
     * DNI peruano: código 1 o DNI, o un documento de identidad de 8 dígitos.
     */
    public function esDni(TipoDocumento $tipoDocumento): bool
    {
        $codigo = trim((string) $tipoDocumento->codigo_tdo);
        $nombre = mb_strtoupper(trim((string) $tipoDocumento->nombre_tdo), 'UTF-8');

        return in_array($codigo, ['1', 'DNI'], true)
            || ((int) ($tipoDocumento->longitud_minima_tdo ?? 0) === 8
                && (int) ($tipoDocumento->longitud_maxima_tdo ?? 0) === 8
                && str_contains($nombre, 'IDENTIDAD'));
    }

    /**
     * En mayúsculas y con un solo espacio entre palabras.
     */
    private function mayusculas(mixed $valor): ?string
    {
        $valor = $this->recortado(preg_replace('/\s+/u', ' ', (string) $valor));

        return $valor === null ? null : mb_strtoupper($valor, 'UTF-8');
    }

    private function recortado(mixed $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor !== '' ? $valor : null;
    }
}
