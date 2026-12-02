<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Carbon;

/**
 * Novedades de cada versión del sistema (config/novedades.php): qué cambió y cómo
 * usarlo. Cada usuario ve solo los cambios de las pantallas a las que tiene acceso,
 * y al entrar después de una actualización se le avisa de lo nuevo una sola vez.
 *
 * @phpstan-type Cambio array{titulo: string, modulo: ?string, descripcion: string, pasos: list<string>, enlace: ?string}
 * @phpstan-type Version array{version: string, fecha: string, titulo: string, resumen: string, actual: bool, cambios: list<Cambio>}
 */
class NovedadesSistema
{
    /**
     * Versión actual: la primera de la lista de novedades.
     */
    public function versionActual(): string
    {
        return (string) (config('novedades.versiones.0.version') ?? '1.0');
    }

    /**
     * Versiones con los cambios que el usuario puede ver, de la más reciente a la más antigua.
     *
     * @return list<Version>
     */
    public function paraUsuario(Usuario $usuario): array
    {
        $versionActual = $this->versionActual();

        return collect(config('novedades.versiones', []))
            ->map(fn (array $version): array => [
                'version' => $version['version'],
                'fecha' => Carbon::parse($version['fecha'])->format('d/m/Y'),
                'titulo' => $version['titulo'],
                'resumen' => $version['resumen'] ?? '',
                'actual' => $version['version'] === $versionActual,
                'cambios' => $this->cambiosVisibles($version['cambios'] ?? [], $usuario),
            ])
            ->filter(fn (array $version): bool => $version['cambios'] !== [])
            ->values()
            ->all();
    }

    /**
     * Novedades de la versión actual si el usuario aún no las vio y alguna le corresponde.
     *
     * @return Version|null
     */
    public function avisoPendiente(Usuario $usuario): ?array
    {
        if ($usuario->version_novedades_vista_usu === $this->versionActual()) {
            return null;
        }

        $actual = $this->paraUsuario($usuario)[0] ?? null;

        return $actual !== null && $actual['actual'] ? $actual : null;
    }

    /**
     * Registra que el usuario ya vio las novedades de la versión actual, sin tocar sus
     * datos de auditoría (no es una edición del usuario).
     */
    public function marcarVistas(Usuario $usuario): void
    {
        $version = $this->versionActual();

        if ($usuario->version_novedades_vista_usu === $version) {
            return;
        }

        $usuario->forceFill(['version_novedades_vista_usu' => $version]);
        $usuario->timestamps = false;
        $usuario->saveQuietly();
        $usuario->timestamps = true;
    }

    /**
     * @param  list<array<string, mixed>>  $cambios
     * @return list<Cambio>
     */
    private function cambiosVisibles(array $cambios, Usuario $usuario): array
    {
        return collect($cambios)
            ->filter(fn (array $cambio): bool => ! isset($cambio['permiso']) || $usuario->hasPermisoAccion($cambio['permiso']))
            ->map(fn (array $cambio): array => [
                'titulo' => $cambio['titulo'],
                'modulo' => $cambio['modulo'] ?? null,
                'descripcion' => $cambio['descripcion'],
                'pasos' => $cambio['pasos'] ?? [],
                'enlace' => isset($cambio['ruta']) ? route($cambio['ruta']) : null,
            ])
            ->values()
            ->all();
    }
}
