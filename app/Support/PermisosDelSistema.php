<?php

namespace App\Support;

use App\Enums\EstadoCatalogo;
use App\Http\Requests\Seguridad\PermisoRequest;
use App\Models\Accion;
use App\Models\Permiso;
use App\Models\PermisoAccion;
use App\Models\Rol;
use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Permisos del sistema: el código da los accesos con sus claves (pago_indice,
 * inscripcion_crear…). Por eso no se pueden deshabilitar, eliminar ni perder sus acciones,
 * y `cepre:revisar-permisos` revisa que estén completos y los repara.
 */
class PermisosDelSistema
{
    /**
     * @return list<array{clave_permiso:string,nombre_permiso:string,acciones:list<string>}>
     */
    public static function modulos(): array
    {
        return [
            [
                'clave_permiso' => 'usuario',
                'nombre_permiso' => 'USUARIOS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'rol',
                'nombre_permiso' => 'ROLES',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'permisos', 'eliminar'],
            ],
            [
                'clave_permiso' => 'permiso',
                'nombre_permiso' => 'PERMISOS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'aula',
                'nombre_permiso' => 'AULAS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'colegio',
                'nombre_permiso' => 'COLEGIOS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'carrera',
                'nombre_permiso' => 'CARRERAS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'sede',
                'nombre_permiso' => 'SEDES',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'modalidad',
                'nombre_permiso' => 'MODALIDADES',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'turno',
                'nombre_permiso' => 'TURNOS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'concepto_pago',
                'nombre_permiso' => 'CONCEPTOS DE PAGO',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'proceso',
                'nombre_permiso' => 'PROCESOS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'oferta',
                'nombre_permiso' => 'OFERTA DEL PROCESO',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'aula_proceso',
                'nombre_permiso' => 'AULAS POR PROCESO',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'regla_pago',
                'nombre_permiso' => 'REGLAS DE PAGO',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'convenio',
                'nombre_permiso' => 'CONVENIOS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar'],
            ],
            [
                'clave_permiso' => 'foto',
                'nombre_permiso' => 'FOTOS',
                'acciones' => ['indice', 'crear', 'eliminar', 'exportar_excel'],
            ],
            [
                'clave_permiso' => 'parametro',
                'nombre_permiso' => 'CONFIGURACIÓN DEL CARNET',
                'acciones' => ['indice', 'editar'],
            ],
            [
                'clave_permiso' => 'codigo_admision',
                'nombre_permiso' => 'CÓDIGOS DE ADMISIÓN',
                'acciones' => ['indice', 'editar'],
            ],
            [
                'clave_permiso' => 'pago',
                'nombre_permiso' => 'PAGOS',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar', 'exportar_excel'],
            ],
            [
                'clave_permiso' => 'inscripcion',
                'nombre_permiso' => 'INSCRIPCIONES',
                'acciones' => ['indice', 'crear', 'editar', 'estado', 'eliminar', 'exportar_excel'],
            ],
            [
                'clave_permiso' => 'reporte_inscripcion',
                'nombre_permiso' => 'REPORTES DE INSCRIPCIONES',
                'acciones' => ['indice', 'exportar_excel'],
            ],
        ];
    }

    /**
     * Acciones del permiso del sistema con esa clave, o null si no es del sistema.
     *
     * @return list<string>|null
     */
    public static function accionesDe(string $clavePermiso): ?array
    {
        foreach (self::modulos() as $modulo) {
            if ($modulo['clave_permiso'] === $clavePermiso) {
                return $modulo['acciones'];
            }
        }

        return null;
    }

    /**
     * Cada permiso del sistema con sus problemas y los roles que tienen alguna de sus
     * acciones (además del ADMINISTRADOR, que entra a todo).
     *
     * @return list<array{nombre:string,clave:string,problemas:list<string>,roles:list<string>}>
     */
    public static function revisar(): array
    {
        $acciones = Accion::query()->withTrashed()->get()->keyBy('clave_accion');
        $revision = [];

        foreach (self::modulos() as $modulo) {
            $clave = $modulo['clave_permiso'];
            $permiso = Permiso::query()->withTrashed()->where('clave_permiso', $clave)->first();

            if ($permiso === null) {
                $anterior = self::permisoQuePerdioLaClave($modulo);

                $revision[] = [
                    'nombre' => $modulo['nombre_permiso'],
                    'clave' => $clave,
                    'problemas' => [$anterior === null ? 'No existe.' : "Su clave cambió a «{$anterior->clave_permiso}»."],
                    'roles' => $anterior === null ? [] : self::rolesCon($anterior),
                ];

                continue;
            }

            $problemas = [];

            if ($permiso->trashed()) {
                $problemas[] = 'Está eliminado.';
            } elseif (! self::habilitado($permiso->estado_permiso)) {
                $problemas[] = 'Está deshabilitado.';
            }

            $permisoAcciones = $permiso->permisoAcciones()->withTrashed()->get()->keyBy('id_accion');

            foreach ($modulo['acciones'] as $claveAccion) {
                $accion = $acciones->get($claveAccion);

                if ($accion === null) {
                    $problemas[] = "No existe la acción «{$claveAccion}».";

                    continue;
                }

                if ($accion->trashed() || ! self::habilitado($accion->estado_accion)) {
                    $problemas[] = "La acción {$accion->nombre_accion} está deshabilitada en todo el sistema.";
                }

                $permisoAccion = $permisoAcciones->get($accion->id_acc);

                if ($permisoAccion === null) {
                    $problemas[] = "Le falta la acción {$accion->nombre_accion}.";

                    continue;
                }

                if ($permisoAccion->trashed() || ! self::habilitado($permisoAccion->estado_peracc)) {
                    $problemas[] = "La acción {$accion->nombre_accion} está desmarcada.";
                }

                if ($permisoAccion->clave_peracc !== "{$clave}_{$claveAccion}") {
                    $problemas[] = "La acción {$accion->nombre_accion} tiene la clave «{$permisoAccion->clave_peracc}».";
                }
            }

            $revision[] = [
                'nombre' => $permiso->nombre_permiso,
                'clave' => $clave,
                'problemas' => $problemas,
                'roles' => self::rolesCon($permiso),
            ];
        }

        return $revision;
    }

    /**
     * Permisos que el código no usa (por ejemplo, uno creado a mano o un duplicado).
     *
     * @return list<array{nombre:string,clave:string,estado:string,roles:list<string>}>
     */
    public static function otros(): array
    {
        return Permiso::query()
            ->whereNotIn('clave_permiso', array_column(self::modulos(), 'clave_permiso'))
            ->orderBy('nombre_permiso')
            ->get()
            ->map(fn (Permiso $permiso): array => [
                'nombre' => $permiso->nombre_permiso,
                'clave' => $permiso->clave_permiso,
                'estado' => $permiso->estado_permiso->value,
                'roles' => self::rolesCon($permiso),
            ])
            ->values()
            ->all();
    }

    /**
     * Deja los permisos del sistema como los necesita el código: con su clave, habilitados
     * y con sus acciones marcadas. Corrige las mismas filas, así que los roles conservan
     * las acciones que ya tenían; no quita ni agrega accesos a ningún rol.
     *
     * @return list<string> Lo que se reparó.
     */
    public static function reparar(): array
    {
        return DB::transaction(function (): array {
            $reparado = self::repararAcciones();
            $acciones = Accion::query()->pluck('id_acc', 'clave_accion');

            foreach (self::modulos() as $modulo) {
                [$permiso, $hecho] = self::repararPermiso($modulo);
                array_push($reparado, ...$hecho);

                if (self::corregirClavesDeAcciones($permiso)) {
                    $reparado[] = "Se corrigieron las claves de las acciones de {$permiso->nombre_permiso}.";
                }

                foreach ($modulo['acciones'] as $claveAccion) {
                    $hecho = self::repararPermisoAccion($permiso, (int) $acciones[$claveAccion], $claveAccion);

                    if ($hecho !== null) {
                        $reparado[] = $hecho;
                    }
                }
            }

            return $reparado;
        });
    }

    /**
     * @return list<string>
     */
    private static function repararAcciones(): array
    {
        $reparado = [];
        $claves = collect(self::modulos())->pluck('acciones')->flatten()->unique()->values();

        foreach ($claves as $claveAccion) {
            $accion = Accion::query()->withTrashed()->where('clave_accion', $claveAccion)->first();

            if ($accion === null) {
                $accion = Accion::query()->create([
                    'clave_accion' => $claveAccion,
                    'nombre_accion' => Str::ucfirst(str_replace('_', ' ', $claveAccion)),
                    'estado_accion' => EstadoCatalogo::Habilitado->value,
                ]);
                $reparado[] = "Se creó la acción {$accion->nombre_accion}.";

                continue;
            }

            if ($accion->trashed() || ! self::habilitado($accion->estado_accion)) {
                $accion->restore();
                $accion->update(['estado_accion' => EstadoCatalogo::Habilitado->value]);
                $reparado[] = "Se habilitó la acción {$accion->nombre_accion}.";
            }
        }

        return $reparado;
    }

    /**
     * @param  array{clave_permiso:string,nombre_permiso:string,acciones:list<string>}  $modulo
     * @return array{0: Permiso, 1: list<string>}
     */
    private static function repararPermiso(array $modulo): array
    {
        $clave = $modulo['clave_permiso'];
        $permiso = Permiso::query()->withTrashed()->where('clave_permiso', $clave)->first();

        if ($permiso === null) {
            $permiso = self::permisoQuePerdioLaClave($modulo);

            if ($permiso === null) {
                $permiso = Permiso::query()->create([
                    'clave_permiso' => $clave,
                    'nombre_permiso' => $modulo['nombre_permiso'],
                    'estado_permiso' => EstadoCatalogo::Habilitado->value,
                ]);

                return [$permiso, ["Se creó el permiso {$permiso->nombre_permiso}."]];
            }

            $anterior = $permiso->clave_permiso;
            $permiso->update(['clave_permiso' => $clave]);
            $reparado = ["{$permiso->nombre_permiso} recuperó su clave «{$clave}» (tenía «{$anterior}»)."];
        } else {
            $reparado = [];
        }

        if ($permiso->trashed()) {
            $permiso->restore();
            $reparado[] = "Se recuperó el permiso {$permiso->nombre_permiso}, que estaba eliminado.";
        }

        if (! self::habilitado($permiso->estado_permiso)) {
            $permiso->update(['estado_permiso' => EstadoCatalogo::Habilitado->value]);
            $reparado[] = "Se habilitó el permiso {$permiso->nombre_permiso}.";
        }

        return [$permiso, $reparado];
    }

    /**
     * Cada acción del permiso con la clave "{permiso}_{accion}".
     */
    private static function corregirClavesDeAcciones(Permiso $permiso): bool
    {
        $acciones = Accion::query()->withTrashed()->pluck('clave_accion', 'id_acc');
        $corregidas = false;

        foreach ($permiso->permisoAcciones()->withTrashed()->get() as $permisoAccion) {
            $esperada = "{$permiso->clave_permiso}_{$acciones[$permisoAccion->id_accion]}";

            if ($permisoAccion->clave_peracc === $esperada) {
                continue;
            }

            self::liberarClave($esperada, $permisoAccion->id_peracc);
            $permisoAccion->update(['clave_peracc' => $esperada]);
            $corregidas = true;
        }

        return $corregidas;
    }

    /**
     * Si otra fila tiene la clave que le corresponde a esta, le da la suya propia.
     */
    private static function liberarClave(string $clave, int $exceptoId): void
    {
        $otra = PermisoAccion::query()->withTrashed()->with(['permiso' => fn ($query) => $query->withTrashed(), 'accion' => fn ($query) => $query->withTrashed()])
            ->where('clave_peracc', $clave)
            ->whereKeyNot($exceptoId)
            ->first();

        if ($otra === null) {
            return;
        }

        $propia = "{$otra->permiso?->clave_permiso}_{$otra->accion?->clave_accion}";
        $libre = $propia !== $clave && ! PermisoAccion::query()->withTrashed()->where('clave_peracc', $propia)->exists();

        $otra->update(['clave_peracc' => $libre ? $propia : "{$clave}_{$otra->id_peracc}"]);
    }

    private static function repararPermisoAccion(Permiso $permiso, int $idAccion, string $claveAccion): ?string
    {
        $permisoAccion = $permiso->permisoAcciones()->withTrashed()->where('id_accion', $idAccion)->first();
        $nombreAccion = Accion::query()->whereKey($idAccion)->value('nombre_accion');

        if ($permisoAccion === null) {
            self::liberarClave("{$permiso->clave_permiso}_{$claveAccion}", 0);
            $permiso->permisoAcciones()->create([
                'id_accion' => $idAccion,
                'clave_peracc' => "{$permiso->clave_permiso}_{$claveAccion}",
                'estado_peracc' => EstadoCatalogo::Habilitado->value,
            ]);

            return "Se agregó la acción {$nombreAccion} a {$permiso->nombre_permiso}.";
        }

        if ($permisoAccion->trashed() || ! self::habilitado($permisoAccion->estado_peracc)) {
            $permisoAccion->restore();
            $permisoAccion->update(['estado_peracc' => EstadoCatalogo::Habilitado->value]);

            return "Se volvió a marcar la acción {$nombreAccion} de {$permiso->nombre_permiso}.";
        }

        return null;
    }

    /**
     * Permiso que tenía la clave del sistema y la perdió al editarlo en versiones
     * anteriores: tiene el nombre del módulo o la clave que sale de ese nombre (PAGOS → pagos).
     *
     * @param  array{clave_permiso:string,nombre_permiso:string,acciones:list<string>}  $modulo
     */
    private static function permisoQuePerdioLaClave(array $modulo): ?Permiso
    {
        return Permiso::query()
            ->withTrashed()
            ->whereNotIn('clave_permiso', array_column(self::modulos(), 'clave_permiso'))
            ->where(fn ($query) => $query
                ->where('nombre_permiso', $modulo['nombre_permiso'])
                ->orWhere('clave_permiso', PermisoRequest::claveDesdeNombre($modulo['nombre_permiso'])))
            ->orderBy('id_permiso')
            ->first();
    }

    /**
     * Roles habilitados, aparte del ADMINISTRADOR, con alguna acción marcada del permiso.
     *
     * @return list<string>
     */
    private static function rolesCon(Permiso $permiso): array
    {
        return Rol::query()
            ->where('estado_rol', EstadoCatalogo::Habilitado->value)
            ->where('nombre_rol', '!=', 'ADMINISTRADOR')
            ->whereHas('rolPermisoAcciones', fn ($query) => $query->whereHas('permisoAccion', fn ($permisoAccion) => $permisoAccion
                ->where('id_permiso', $permiso->id_permiso)
                ->where('estado_peracc', EstadoCatalogo::Habilitado->value)))
            ->orderBy('nombre_rol')
            ->pluck('nombre_rol')
            ->values()
            ->all();
    }

    private static function habilitado(mixed $estado): bool
    {
        return ($estado instanceof BackedEnum ? $estado->value : $estado) === EstadoCatalogo::Habilitado->value;
    }
}
