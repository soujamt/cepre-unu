<?php

namespace App\Console\Commands;

use App\Models\Parametro;
use App\Support\Drive\SincronizadorDrive;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Deja el sistema listo para empezar un proceso real: borra las inscripciones, los pagos,
 * las importaciones TXT, los postulantes con sus fotos y documentos y, con --procesos,
 * los procesos con su configuración. Conserva usuarios, roles, catálogos y el carnet.
 *
 * Antes de borrar muestra qué se borra y pide escribir BORRAR. En la carpeta del respaldo
 * guarda siempre las filas que borra (datos-borrados.sql, con PHP) y, si puede, la base
 * completa con mysqldump; las fotos y documentos se mueven ahí, no se eliminan. Las filas
 * se borran de verdad para que el código de inscripción vuelva a 0001.
 */
#[Signature('cepre:limpiar-datos
    {--procesos : También borra los procesos con su oferta, aulas por proceso, reglas de pago y códigos de Admisión}
    {--sin-respaldo : No respalda la base (solo si ya se respaldó por otro medio)}')]
#[Description('Borra inscripciones, pagos y postulantes (y los procesos) para empezar un proceso real')]
class LimpiarDatos extends Command
{
    /**
     * Movimientos, en el orden en que se borran: primero los que apuntan a otros.
     *
     * @var array<string, string>
     */
    private const MOVIMIENTOS = [
        'tbl_inscripcion_pago' => 'Pagos asociados a inscripciones',
        'tbl_inscripcion_cambio' => 'Historial de cambios de inscripción',
        'tbl_inscripcion_obligacion_pago' => 'Obligaciones de pago',
        'tbl_inscripcion' => 'Inscripciones',
        'tbl_importacion_banco_detalle' => 'Pagos (TXT y manuales)',
        'tbl_importacion_banco' => 'Importaciones TXT',
        'tbl_foto_postulante' => 'Fotos de postulantes',
        'tbl_persona' => 'Postulantes',
    ];

    /**
     * Procesos y su configuración, en el orden en que se borran.
     *
     * @var array<string, string>
     */
    private const PROCESOS = [
        'tbl_proceso_codigo_admision' => 'Códigos de Admisión',
        'tbl_regla_pago' => 'Reglas de pago',
        'tbl_proceso_aula' => 'Aulas por proceso',
        'tbl_proceso_convenio' => 'Convenios del proceso',
        'tbl_proceso_carrera' => 'Oferta (carreras por sede y modalidad)',
        'tbl_proceso_modalidad' => 'Modalidades del proceso',
        'tbl_proceso_oferta' => 'Oferta anterior (histórico)',
        'tbl_proceso' => 'Procesos',
    ];

    /** Carpetas del disco privado con las fotos y los documentos de los postulantes. */
    private const CARPETAS = ['fotos', 'beneficios'];

    /** Director que pone cepre:datos-prueba en el carnet si no había uno. */
    private const DIRECTOR_DE_PRUEBA = 'MG. CARLOS ALBERTO RIOS PAREDES';

    private const DISCO = 'local';

    public function handle(): int
    {
        $conProcesos = (bool) $this->option('procesos');
        $tablas = $conProcesos ? [...self::MOVIMIENTOS, ...self::PROCESOS] : self::MOVIMIENTOS;
        $cantidades = collect($tablas)->map(fn (string $nombre, string $tabla): int => DB::table($tabla)->count());
        $archivos = $this->contarArchivos();

        if ($cantidades->sum() === 0 && $archivos === 0) {
            $this->info('No hay datos que borrar.');

            return self::SUCCESS;
        }

        $this->warn('Se va a borrar:');
        $this->table(['Dato', 'Cantidad'], [
            ...collect($tablas)->map(fn (string $nombre, string $tabla): array => [$nombre, $cantidades[$tabla]])->values()->all(),
            ['Archivos de fotos y documentos (se mueven al respaldo)', $archivos],
        ]);
        $this->line('Se conserva: usuarios, roles y permisos; sedes, carreras, modalidades, turnos, aulas, colegios y conceptos de pago; la configuración del carnet'
            .($conProcesos ? '.' : '; y los procesos con su oferta, aulas por proceso, reglas de pago y códigos de Admisión.'));
        $this->newLine();

        if ($this->ask('Escriba BORRAR para continuar') !== 'BORRAR') {
            $this->info('No se borró nada.');

            return self::SUCCESS;
        }

        $carpetaRespaldo = 'respaldos/limpieza-'.now()->format('Ymd-His');
        $this->info('Copia de las filas que se borran: '.$this->respaldarFilas($tablas, $carpetaRespaldo));

        if (! $this->option('sin-respaldo') && ! $this->respaldarBase($carpetaRespaldo)) {
            $this->info('No se borró nada.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($tablas): void {
            foreach (array_keys($tablas) as $tabla) {
                DB::table($tabla)->delete();
            }
        });

        Parametro::query()->where('clave_par', SincronizadorDrive::PARAMETRO_ULTIMA)->delete();
        $archivosMovidos = $this->moverArchivos($carpetaRespaldo);

        $this->newLine();
        $this->info('Listo: se borraron '.number_format($cantidades->sum()).' registros.');

        $this->line('Respaldo: '.Storage::disk(self::DISCO)->path($carpetaRespaldo).($archivosMovidos ? ' (incluye las fotos y documentos).' : '.'));

        if ($conProcesos) {
            $this->line('Siguiente paso: cree el proceso real en Configuración académica > Procesos y configure su oferta, aulas por proceso y reglas de pago.');
        }

        if (Parametro::valor('carnet_director_nombre') === self::DIRECTOR_DE_PRUEBA) {
            $this->warn('El carnet tiene el director ficticio de los datos de prueba: cámbielo en Configuración académica > Carnet.');
        }

        $this->line('Si sincroniza con el Drive, borre allí las hojas de los procesos anteriores.');

        return self::SUCCESS;
    }

    /**
     * Guarda como INSERT las filas que se van a borrar, para recuperarlas aunque no haya
     * mysqldump. Van en orden inverso al borrado: primero las tablas a las que otras apuntan.
     *
     * @param  array<string, string>  $tablas
     */
    private function respaldarFilas(array $tablas, string $carpetaRespaldo): string
    {
        $disco = Storage::disk(self::DISCO);
        $disco->makeDirectory($carpetaRespaldo);
        $ruta = $disco->path($carpetaRespaldo.'/datos-borrados.sql');
        $pdo = DB::connection()->getPdo();
        $archivo = fopen($ruta, 'wb');

        fwrite($archivo, '-- Filas borradas por cepre:limpiar-datos el '.now()->format('d/m/Y H:i:s').PHP_EOL.'SET FOREIGN_KEY_CHECKS = 0;'.PHP_EOL);

        foreach (array_reverse(array_keys($tablas)) as $tabla) {
            foreach (DB::table($tabla)->cursor() as $fila) {
                $columnas = implode(', ', array_map(fn (string $columna): string => "`{$columna}`", array_keys((array) $fila)));
                $valores = implode(', ', array_map(fn (mixed $valor): string => $valor === null ? 'NULL' : $pdo->quote((string) $valor), array_values((array) $fila)));
                fwrite($archivo, "INSERT INTO `{$tabla}` ({$columnas}) VALUES ({$valores});".PHP_EOL);
            }
        }

        fwrite($archivo, 'SET FOREIGN_KEY_CHECKS = 1;'.PHP_EOL);
        fclose($archivo);

        return $ruta;
    }

    /**
     * Respaldo completo de la base con mysqldump en la carpeta de la limpieza. Si no se
     * puede, el usuario decide si continuar solo con las filas guardadas.
     */
    private function respaldarBase(string $carpetaRespaldo): bool
    {
        $conexion = (array) config('database.connections.'.config('database.default'));

        if (! in_array($conexion['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->warn('La base no es MySQL y no se puede respaldar completa con mysqldump.');

            return $this->confirm('¿Continuar sin el respaldo completo de la base?', false);
        }

        $archivo = Storage::disk(self::DISCO)->path($carpetaRespaldo.'/'.$conexion['database'].'.sql');

        try {
            $resultado = Process::env(['MYSQL_PWD' => (string) ($conexion['password'] ?? '')])
                ->timeout(900)
                ->run([
                    'mysqldump', '--single-transaction', '--routines', '--triggers',
                    '-h', (string) $conexion['host'], '-P', (string) $conexion['port'], '-u', (string) $conexion['username'],
                    "--result-file={$archivo}", (string) $conexion['database'],
                ]);
            $error = $resultado->successful() ? null : trim($resultado->errorOutput());
        } catch (Throwable $excepcion) {
            $error = $excepcion->getMessage();
        }

        if ($error === null) {
            $this->info("Respaldo de la base: {$archivo}");

            return true;
        }

        $this->warn('No se pudo respaldar la base completa con mysqldump'.($error !== '' ? ": {$error}" : '.'));
        $this->line('Las filas que se borran sí quedaron guardadas en datos-borrados.sql.');

        return $this->confirm('¿Continuar sin el respaldo completo de la base?', false);
    }

    private function contarArchivos(): int
    {
        $disco = Storage::disk(self::DISCO);

        return (int) collect(self::CARPETAS)->sum(fn (string $carpeta): int => count($disco->allFiles($carpeta)));
    }

    /**
     * Mueve las carpetas de fotos y documentos a la carpeta del respaldo.
     */
    private function moverArchivos(string $carpetaRespaldo): bool
    {
        $disco = Storage::disk(self::DISCO);
        $movidas = false;

        foreach (self::CARPETAS as $carpeta) {
            if (! $disco->directoryExists($carpeta)) {
                continue;
            }

            File::ensureDirectoryExists($disco->path($carpetaRespaldo));
            File::moveDirectory($disco->path($carpeta), $disco->path($carpetaRespaldo.'/'.$carpeta));
            $movidas = true;
        }

        return $movidas;
    }
}
