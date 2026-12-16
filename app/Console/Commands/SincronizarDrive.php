<?php

namespace App\Console\Commands;

use App\Models\Proceso;
use App\Support\Drive\SincronizadorDrive;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('cepre:sincronizar-drive {--proceso= : ID del proceso; por defecto el vigente} {--fotos= : Fotos que se suben como máximo; por defecto 60} {--vista-previa : Muestra qué cambiaría en el Drive, sin escribir nada}')]
#[Description('Envía las hojas DATA y PAGOS y las fotos del proceso al Drive de CEPRE UNU virtual')]
class SincronizarDrive extends Command
{
    /** Filas o fotos que se listan como máximo; del resto solo se dice cuántas son. */
    private const MAXIMO_LISTADO = 30;

    public function handle(SincronizadorDrive $sincronizador): int
    {
        $proceso = null;

        if (filled($this->option('proceso'))) {
            $proceso = Proceso::query()->find((int) $this->option('proceso'));

            if ($proceso === null) {
                $this->error('No existe el proceso indicado.');

                return self::FAILURE;
            }
        }

        if ($this->option('vista-previa')) {
            return $this->vistaPrevia($sincronizador, $proceso);
        }

        try {
            $resultado = $sincronizador->sincronizar($proceso, ctype_digit((string) $this->option('fotos')) ? (int) $this->option('fotos') : SincronizadorDrive::MAXIMO_FOTOS);
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        foreach ($resultado['hojas'] as $hoja) {
            $this->info("{$hoja['archivo']}: {$hoja['filas']} filas.");
        }

        if ($resultado['fotos']['subidas'] > 0) {
            $this->info("Fotos: {$resultado['fotos']['subidas']} subidas.");
        }

        if ($resultado['fotos']['pendientes'] > 0) {
            $this->info("Quedan {$resultado['fotos']['pendientes']} fotos por subir en la siguiente sincronización.");
        }

        return self::SUCCESS;
    }

    /**
     * Muestra qué haría la sincronización sin escribir nada en el Drive.
     */
    private function vistaPrevia(SincronizadorDrive $sincronizador, ?Proceso $proceso): int
    {
        try {
            $vista = $sincronizador->vistaPrevia($proceso);
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info("Vista previa del proceso {$vista['proceso']}: no se escribió nada en el Drive.");

        foreach ($vista['hojas'] as $hoja) {
            $this->newLine();
            $this->line("<options=bold>{$hoja['archivo']}</>");

            if (! $hoja['existe']) {
                $this->line("  No existe todavía: se crearía con {$hoja['filasDespues']} filas.");

                continue;
            }

            if (! $hoja['comparaFilas']) {
                $this->line("  Se reescribe completa: {$hoja['filasAntes']} filas ahora, {$hoja['filasDespues']} después.");

                continue;
            }

            $this->line("  Filas: {$hoja['filasAntes']} ahora, {$hoja['filasDespues']} después.");
            $this->listarPersonas(
                array_map(fn (array $fila): array => ['clave' => "{$fila['antes']} → {$fila['despues']}", 'nombre' => $fila['nombre']], $hoja['renombradas']),
                'Pasarían al documento corregido %d filas (conservan su asistencia):',
                false,
            );
            $this->listarPersonas($hoja['nuevas'], 'Se agregarían %d alumnos que no están en la hoja:', false);
            $this->listarPersonas($hoja['quitadas'], 'Se quitarían %d filas (DNI que no está en el sistema, anulado, repetido o vacío):', true);

            if ($hoja['ordenCambia']) {
                $this->line('  Las filas quedarían en el orden de inscripción del sistema.');
            }

            if ($hoja['columnasNuevas'] !== []) {
                $this->line('  Columnas que se agregarían al final: '.implode(', ', $hoja['columnasNuevas']).'.');
            }

            if ($hoja['columnas'] === []) {
                $this->line('  Ninguna celda de los alumnos que ya están cambiaría.');

                continue;
            }

            $this->line('  Celdas que cambiarían en los alumnos que ya están:');
            $this->table(
                ['Columna', 'Cambian', 'Quedarían vacías'],
                array_map(fn (array $columna): array => [$columna['columna'], $columna['cambian'], $columna['seVacian'] > 0 ? "<comment>{$columna['seVacian']}</comment>" : 0], $hoja['columnas']),
            );
        }

        $this->newLine();

        if ($vista['fotos'] === []) {
            $this->line('Fotos: no hay fotos por subir.');
        } else {
            $total = count($vista['fotos']);
            $this->line("Fotos por subir: {$total} (cada sincronización sube hasta ".SincronizadorDrive::MAXIMO_FOTOS.'; con --fotos=N se suben más).');
            $this->line('  '.implode(', ', array_slice($vista['fotos'], 0, self::MAXIMO_LISTADO)).($total > self::MAXIMO_LISTADO ? ' y '.($total - self::MAXIMO_LISTADO).' más.' : '.'));
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<array{clave: string, nombre: string}>  $personas
     */
    private function listarPersonas(array $personas, string $titulo, bool $esAviso): void
    {
        if ($personas === []) {
            return;
        }

        $encabezado = '  '.sprintf($titulo, count($personas));
        $esAviso ? $this->warn($encabezado) : $this->line($encabezado);

        foreach (array_slice($personas, 0, self::MAXIMO_LISTADO) as $persona) {
            $this->line('    '.trim(($persona['clave'] !== '' ? $persona['clave'] : '(sin DNI)').'  '.$persona['nombre']));
        }

        if (count($personas) > self::MAXIMO_LISTADO) {
            $this->line('    y '.(count($personas) - self::MAXIMO_LISTADO).' más.');
        }
    }
}
