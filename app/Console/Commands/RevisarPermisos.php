<?php

namespace App\Console\Commands;

use App\Support\PermisosDelSistema;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Revisa los permisos del sistema: que existan con su clave, estén habilitados y tengan sus
 * acciones marcadas, y qué roles tienen cada uno. Con --reparar los corrige sin quitar ni
 * agregar accesos a ningún rol.
 */
#[Signature('cepre:revisar-permisos
    {--reparar : Corrige los permisos del sistema que tengan problemas}')]
#[Description('Revisa (y con --reparar corrige) los permisos que usa el sistema para dar los accesos')]
class RevisarPermisos extends Command
{
    public function handle(): int
    {
        if ($this->option('reparar')) {
            try {
                $reparado = PermisosDelSistema::reparar();
            } catch (Throwable $error) {
                $this->components->error("No se pudo reparar: {$error->getMessage()}");

                return self::FAILURE;
            }

            if ($reparado === []) {
                $this->components->info('No había nada que reparar.');
            } else {
                $this->components->info('Se repararon los permisos del sistema:');
                $this->components->bulletList($reparado);
                $this->newLine();
            }
        }

        $revision = PermisosDelSistema::revisar();

        $this->table(
            ['Permiso', 'Clave', 'Estado', 'Roles con acceso (además del ADMINISTRADOR)'],
            array_map(fn (array $permiso): array => [
                $permiso['nombre'],
                $permiso['clave'],
                $permiso['problemas'] === [] ? 'Bien' : implode("\n", $permiso['problemas']),
                $permiso['roles'] === [] ? 'Ninguno' : implode(', ', $permiso['roles']),
            ], $revision),
        );

        $otros = PermisosDelSistema::otros();

        if ($otros !== []) {
            $this->newLine();
            $this->line('Otros permisos: el sistema no los usa, así que no dan acceso a ningún módulo.');
            $this->table(
                ['Permiso', 'Clave', 'Estado', 'Roles que lo tienen'],
                array_map(fn (array $permiso): array => [
                    $permiso['nombre'],
                    $permiso['clave'],
                    $permiso['estado'],
                    $permiso['roles'] === [] ? 'Ninguno' : implode(', ', $permiso['roles']),
                ], $otros),
            );
        }

        $conProblemas = count(array_filter($revision, fn (array $permiso): bool => $permiso['problemas'] !== []));

        if ($conProblemas === 0) {
            $this->components->info('Los '.count($revision).' permisos del sistema están bien.');

            return self::SUCCESS;
        }

        $this->components->error("{$conProblemas} permiso(s) del sistema con problemas.".($this->option('reparar') ? '' : ' Para corregirlos: php artisan cepre:revisar-permisos --reparar'));

        return self::FAILURE;
    }
}
