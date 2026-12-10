<?php

namespace App\Http\Requests\Seguridad;

use App\Enums\EstadoCatalogo;
use App\Http\Requests\CatalogoRequest;
use App\Models\Accion;
use App\Models\Permiso;
use App\Support\PermisosDelSistema;
use Closure;
use Illuminate\Support\Str;

class PermisoRequest extends CatalogoRequest
{
    /**
     * @return list<string>
     */
    protected function camposEnMayusculas(): array
    {
        return ['nombre'];
    }

    /**
     * Clave del permiso a partir del nombre: "Reglas de pago" → "reglas_de_pago".
     */
    public static function claveDesdeNombre(string $nombre): string
    {
        return Str::replace('-', '_', Str::slug($nombre));
    }

    /**
     * El nombre no puede repetir el de otro permiso ni generar la misma clave, y un permiso
     * del sistema no puede perder sus acciones.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Permiso|null $permiso */
        $permiso = $this->route('permiso');

        return [
            'nombre' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($permiso): void {
                    $existe = Permiso::query()
                        ->withTrashed()
                        ->where(fn ($query) => $query
                            ->where('clave_permiso', self::claveDesdeNombre((string) $value))
                            ->orWhere('nombre_permiso', (string) $value))
                        ->when($permiso, fn ($query) => $query->whereKeyNot($permiso->id_permiso))
                        ->exists();

                    if ($existe) {
                        $fail('Ya existe un permiso con ese nombre.');
                    }
                },
            ],
            'acciones' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail) use ($permiso): void {
                    $faltan = Accion::query()
                        ->where('estado_accion', EstadoCatalogo::Habilitado->value)
                        ->whereIn('clave_accion', $permiso === null ? [] : PermisosDelSistema::accionesDe($permiso->clave_permiso) ?? [])
                        ->whereNotIn('id_acc', collect(is_array($value) ? $value : [])->map(fn (mixed $id): int => (int) $id)->all())
                        ->orderBy('id_acc')
                        ->pluck('nombre_accion');

                    if ($faltan->isNotEmpty()) {
                        $fail("{$permiso?->nombre_permiso} es un permiso del sistema: no se le pueden quitar sus acciones ({$faltan->join(', ', ' y ')}).");
                    }
                },
            ],
            'acciones.*' => ['integer', 'exists:tbl_accion,id_acc'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no debe superar los 255 caracteres.',
            'acciones.required' => 'Debe seleccionar al menos una acción.',
            'acciones.min' => 'Debe seleccionar al menos una acción.',
        ];
    }
}
