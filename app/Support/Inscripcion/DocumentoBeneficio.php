<?php

namespace App\Support\Inscripcion;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\InscripcionObligacionPago;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Documento escaneado que sustenta un beneficio de pago: la constancia de parentesco de
 * RRHH o la resolución de una beca. Se guarda en el disco privado, en una carpeta por
 * proceso, y solo lo ven los usuarios que pueden ver la inscripción.
 *
 * En el asistente se sube como temporal y pasa a la carpeta del proceso al registrar la
 * inscripción; los temporales de asistentes que no se terminaron se borran a diario.
 */
class DocumentoBeneficio
{
    public const DISCO = 'local';

    public const CARPETA = 'beneficios';

    public const TEMPORALES = 'beneficios/temporales';

    /** Documento de la constancia de parentesco: es personal, un N° por postulante. */
    public const CONSTANCIA = 'N° DE CONSTANCIA';

    public const PESO_MAXIMO_KB = 5120;

    /**
     * @return array<string, list<string>>
     */
    public static function reglas(string $campo): array
    {
        return [$campo => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::PESO_MAXIMO_KB]];
    }

    /**
     * @return array<string, string>
     */
    public static function mensajes(string $campo): array
    {
        return [
            "{$campo}.required" => 'Seleccione el documento escaneado (PDF, JPG o PNG).',
            "{$campo}.file" => 'Seleccione el documento escaneado (PDF, JPG o PNG).',
            "{$campo}.uploaded" => 'El documento no se pudo subir: puede pesar más de lo que permite el servidor.',
            "{$campo}.mimes" => 'El documento debe ser PDF, JPG o PNG.',
            "{$campo}.max" => 'El documento no debe pesar más de 5 MB.',
        ];
    }

    /**
     * Guarda el documento subido en el asistente hasta que se registre la inscripción.
     */
    public function guardarTemporal(UploadedFile $archivo): string
    {
        $ruta = $archivo->storeAs(self::TEMPORALES, Str::uuid().'.'.$this->extension($archivo), self::DISCO);

        if ($ruta === false) {
            throw new RuntimeException('No se pudo guardar el documento escaneado.');
        }

        return $ruta;
    }

    public function existe(?string $ruta): bool
    {
        return filled($ruta) && Storage::disk(self::DISCO)->exists($ruta);
    }

    /**
     * Borra un documento temporal; los de la carpeta del proceso no se tocan.
     */
    public function descartarTemporal(?string $ruta): void
    {
        if ($this->esTemporal($ruta)) {
            Storage::disk(self::DISCO)->delete($ruta);
        }
    }

    /**
     * Copia el temporal del asistente a la carpeta del proceso y lo deja en la obligación.
     * El temporal se borra solo si la transacción que registra la inscripción termina bien.
     */
    public function adjuntarTemporal(InscripcionObligacionPago $obligacion, ?string $rutaTemporal): void
    {
        $disco = Storage::disk(self::DISCO);

        if (! $this->esTemporal($rutaTemporal) || ! $disco->exists($rutaTemporal)) {
            throw new RuntimeException('No se encontró el documento escaneado. Vuelva al paso 1 y súbalo de nuevo.');
        }

        $destino = $this->rutaDefinitiva($obligacion, pathinfo($rutaTemporal, PATHINFO_EXTENSION));
        $disco->delete($destino);
        $disco->copy($rutaTemporal, $destino);
        $this->reemplazar($obligacion, $destino);

        DB::afterCommit(fn () => $disco->delete($rutaTemporal));
    }

    /**
     * Guarda (o reemplaza) el documento subido desde el detalle de la inscripción.
     */
    public function adjuntar(InscripcionObligacionPago $obligacion, UploadedFile $archivo): void
    {
        $destino = $this->rutaDefinitiva($obligacion, $this->extension($archivo));

        if (Storage::disk(self::DISCO)->putFileAs(dirname($destino), $archivo, basename($destino)) === false) {
            throw new RuntimeException('No se pudo guardar el documento escaneado.');
        }

        $this->reemplazar($obligacion, $destino);
    }

    /**
     * Guarda un documento generado (los datos de prueba usan uno en PDF).
     */
    public function adjuntarContenido(InscripcionObligacionPago $obligacion, string $contenido, string $extension = 'pdf'): void
    {
        $destino = $this->rutaDefinitiva($obligacion, $extension);
        Storage::disk(self::DISCO)->put($destino, $contenido);
        $this->reemplazar($obligacion, $destino);
    }

    public function borrar(InscripcionObligacionPago $obligacion): void
    {
        if (filled($obligacion->archivo_documento_beneficio_iop)) {
            Storage::disk(self::DISCO)->delete($obligacion->archivo_documento_beneficio_iop);
        }
    }

    /**
     * Muestra el documento en el navegador (PDF o imagen).
     */
    public function mostrar(InscripcionObligacionPago $obligacion): StreamedResponse
    {
        $ruta = $obligacion->archivo_documento_beneficio_iop;
        abort_unless($this->existe($ruta), 404);

        $obligacion->loadMissing(['reglaPago', 'inscripcion']);
        $nombre = Str::slug($obligacion->reglaPago?->nombreDocumento() ?: 'documento').'-'.$obligacion->inscripcion?->codigo_ins.'.'.pathinfo((string) $ruta, PATHINFO_EXTENSION);

        return Storage::disk(self::DISCO)->response($ruta, $nombre, ['X-Content-Type-Options' => 'nosniff']);
    }

    /**
     * Inscripción vigente de otro postulante que ya usó ese N° de constancia de parentesco.
     */
    public function constanciaUsadaPorOtro(?string $numero, ?string $documentoPostulante, ?int $exceptoObligacion = null): ?Inscripcion
    {
        $numero = mb_strtoupper(trim((string) $numero), 'UTF-8');

        if ($numero === '') {
            return null;
        }

        return Inscripcion::query()
            ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value)
            ->whereHas('obligacionesPago', fn ($obligaciones) => $obligaciones
                ->where('numero_documento_beneficio_iop', $numero)
                ->when($exceptoObligacion !== null, fn ($query) => $query->whereKeyNot($exceptoObligacion))
                ->whereHas('reglaPago', fn ($regla) => $regla->where('documento_requerido_rpa', self::CONSTANCIA)))
            ->whereHas('persona', fn ($persona) => $persona->where('numero_documento_per', '!=', trim((string) $documentoPostulante)))
            ->first();
    }

    /**
     * Borra los temporales de asistentes que no se terminaron.
     */
    public function limpiarTemporales(int $horas = 24): int
    {
        $disco = Storage::disk(self::DISCO);
        $limite = now()->subHours($horas)->getTimestamp();
        $borrados = 0;

        foreach ($disco->files(self::TEMPORALES) as $ruta) {
            if ($disco->lastModified($ruta) < $limite) {
                $disco->delete($ruta);
                $borrados++;
            }
        }

        return $borrados;
    }

    private function reemplazar(InscripcionObligacionPago $obligacion, string $destino): void
    {
        $anterior = $obligacion->archivo_documento_beneficio_iop;
        $obligacion->archivo_documento_beneficio_iop = $destino;
        $obligacion->save();

        if (filled($anterior) && $anterior !== $destino) {
            Storage::disk(self::DISCO)->delete($anterior);
        }
    }

    /**
     * beneficios/2026-I/{código de inscripción}-{obligación}.pdf
     */
    private function rutaDefinitiva(InscripcionObligacionPago $obligacion, string $extension): string
    {
        $obligacion->loadMissing('inscripcion.proceso');
        $inscripcion = $obligacion->inscripcion;
        $proceso = Str::upper(Str::slug((string) ($inscripcion?->proceso?->nombre_pro ?? 'sin proceso')));

        return self::CARPETA."/{$proceso}/{$inscripcion?->codigo_ins}-{$obligacion->id_iop}.".strtolower($extension);
    }

    private function esTemporal(?string $ruta): bool
    {
        return filled($ruta) && Str::startsWith($ruta, self::TEMPORALES.'/') && ! Str::contains($ruta, '..');
    }

    private function extension(UploadedFile $archivo): string
    {
        $extension = strtolower((string) ($archivo->extension() ?: $archivo->getClientOriginalExtension()));

        return $extension === 'jpeg' ? 'jpg' : $extension;
    }
}
