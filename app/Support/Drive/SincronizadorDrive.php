<?php

namespace App\Support\Drive;

use App\Enums\EstadoImportacionBancoDetalle;
use App\Enums\EstadoInscripcion;
use App\Exports\InscripcionesFormatoCepreExport;
use App\Exports\PagosExport;
use App\Models\FotoPostulante;
use App\Models\ImportacionBancoDetalle;
use App\Models\Inscripcion;
use App\Models\InscripcionCambio;
use App\Models\Parametro;
use App\Models\Proceso;
use App\Models\ProcesoConvenio;
use App\Support\Inscripcion\CorreccionDatosPersonales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Mantiene al día el Drive de CEPRE UNU virtual, con la estructura que usan allí:
 *
 *   PROCESOS/{proceso}/MATRÍCULA/DATA_{proceso}/DATA CEPRE-UNU {proceso}   pestaña DATA
 *   PROCESOS/{proceso}/MATRÍCULA/PAGOS_{proceso}/PAGOS {proceso}           pestaña PAGOS
 *   PROCESOS/{proceso}/MATRÍCULA/FOTOS_{proceso}/{DNI}.jpg
 *
 * Lo recibe un Apps Script publicado como aplicación web (resources/drive/SincronizarCepre.gs).
 * El sistema solo escribe sus columnas: las de la asistencia (EST_ASIST, URL_ASIST y URL_QR)
 * se conservan para cada DNI y el script completa los enlaces de los alumnos nuevos.
 */
class SincronizadorDrive
{
    /** Parámetro con la fecha y hora de la última sincronización correcta. */
    public const PARAMETRO_ULTIMA = 'drive_ultima_sincronizacion';

    /** Carpeta del proceso donde van las hojas y las fotos. */
    public const CARPETA_MATRICULA = 'MATRÍCULA';

    /** Columna de la hoja DATA con el enlace a la foto del Drive. */
    public const COLUMNA_FOTO = 'FOTO';

    /** Columnas de la asistencia: el sistema no las llena, se conservan para cada DNI. */
    public const COLUMNAS_ASISTENCIA = ['EST_ASIST', 'URL_ASIST', 'URL_QR'];

    /** Fotos que se suben como máximo en cada sincronización; las demás, en las siguientes. */
    public const MAXIMO_FOTOS = 60;

    /** Fotos que sube como máximo el botón Drive, para que la página no espere demasiado. */
    public const MAXIMO_FOTOS_BOTON = 15;

    /** Fotos por envío, para no mandar al script pedidos muy pesados. */
    private const FOTOS_POR_ENVIO = 15;

    private const TEXTO = '@';

    /** Columnas de la hoja DATA, en el orden de la hoja del Drive. */
    private const COLUMNAS_DATA = [
        'NRO_REG', 'FECHA_Y_HORA', 'CODIGO_TIPO_DOCUMENTO', 'NUMERO_DOCUMENTO', 'CODIGO_SOLO_UN_APELLIDO',
        'PRIMER_APELLIDO', 'SEGUNDO_APELLIDO', 'NOMBRES', 'ESTADO_CIVIL', 'APELLIDO_CASADA', 'SEXO',
        'CODIGO_NACIMIENTO_PAIS', 'CODIGO_NACIONALIDAD', 'CODIGO_NACIMIENTO_UBIGEO', 'FECHA_NACIMIENTO',
        'CONDICION_DISCAPACIDAD', 'TIPO_DISCAPACIDAD', 'CELULAR', 'TELEFONO', 'CORREO_ELECTRONICO',
        'CODIGO_UBIGEO_DIRECCION', 'DIRECCION', 'CONTACTO_EMERGENCIA', 'CELULAR_EMERGENCIA', 'GRADUACION',
        'CODIGO_PAIS_COLEGIO', 'CODIGO_COLEGIO', 'NOMBRE_COLEGIO', 'TIPO_COLEGIO', 'VECES_POST_UNU',
        'VECES_POST_OTROS', 'LENGUA_MATERNA', 'IDENTIDAD_ETNICA', 'LENGUA_NATIVA', 'LENGUA_EXTRANJERA',
        'MODALIDAD', 'SEDE', 'PROCESO', 'CARRERA PROFESIONAL', 'TURNO', 'UBICACIÓN', 'AULA',
        'MODALIDAD_DE_PAGO', 'PARENTESCO_UNU_O_N°_RESOLUCIÓN', 'IMPORTE TOTAL', 'ESTADO', 'OBSERVACIÓN',
    ];

    public function configurado(): bool
    {
        return filled(config('services.drive.url')) && filled(config('services.drive.token'));
    }

    public function ultimaSincronizacion(): ?Carbon
    {
        $valor = Parametro::valor(self::PARAMETRO_ULTIMA);

        return blank($valor) ? null : Carbon::parse($valor);
    }

    /**
     * Sube las fotos que faltan (hasta $maximoFotos) y envía las hojas del proceso (por
     * defecto el vigente).
     *
     * @return array{proceso: string, hojas: list<array{archivo: string, filas: int}>, fotos: array{subidas: int, pendientes: int}}
     *
     * @throws RuntimeException si falta configurar, no hay conexión o el Drive rechaza el envío
     */
    public function sincronizar(?Proceso $proceso = null, int $maximoFotos = self::MAXIMO_FOTOS): array
    {
        $proceso = $this->procesoASincronizar($proceso);
        $inscripciones = $this->inscripciones($proceso);
        $fotos = $this->subirFotos($proceso, $inscripciones, $maximoFotos);
        $hojas = [$this->hojaInscritos($proceso, $inscripciones), $this->hojaPagos($proceso)];

        $this->enviar(['accion' => 'hojas', 'proceso' => $this->periodo($proceso), 'hojas' => $hojas]);

        Parametro::guardar(self::PARAMETRO_ULTIMA, now()->toIso8601String());

        return [
            'proceso' => $this->periodo($proceso),
            'hojas' => array_map(fn (array $hoja): array => ['archivo' => $hoja['archivo'], 'filas' => count($hoja['filas'])], $hojas),
            'fotos' => $fotos,
        ];
    }

    /**
     * Lo que haría la sincronización, sin escribir nada en el Drive: las fotos que se subirían
     * y, por hoja, las filas nuevas, las que se quitarían, las celdas que cambiarían en cada
     * columna (y cuántas quedarían vacías) y las columnas que se agregarían.
     *
     * @return array{proceso: string, fotos: list<string>, hojas: list<array{archivo: string, existe: bool, filasAntes: int, filasDespues: int, renombradas: list<array{antes: string, despues: string, nombre: string}>, nuevas: list<array{clave: string, nombre: string}>, quitadas: list<array{clave: string, nombre: string}>, columnas: list<array{columna: string, cambian: int, seVacian: int}>, columnasNuevas: list<string>, ordenCambia: bool, comparaFilas: bool}>}
     *
     * @throws RuntimeException si falta configurar, no hay conexión o el Drive rechaza el pedido
     */
    public function vistaPrevia(?Proceso $proceso = null): array
    {
        $proceso = $this->procesoASincronizar($proceso);
        $inscripciones = $this->inscripciones($proceso);

        $respuesta = $this->enviar([
            'accion' => 'vista-previa',
            'proceso' => $this->periodo($proceso),
            'fotos' => [
                'ruta' => $this->ruta($proceso, 'FOTOS'),
                'fotos' => $this->fotosDelProceso($inscripciones)
                    ->map(fn (array $foto, string $nombre): array => ['nombre' => $nombre, 'huella' => $foto['huella']])
                    ->values()
                    ->all(),
                'renombrar' => $this->documentosCorregidos($inscripciones),
            ],
            'hojas' => [$this->hojaInscritos($proceso, $inscripciones), $this->hojaPagos($proceso)],
        ]);

        $personas = fn (mixed $filas): array => collect(is_array($filas) ? $filas : [])
            ->map(fn (mixed $fila): array => ['clave' => (string) data_get($fila, 'clave', ''), 'nombre' => (string) data_get($fila, 'nombre', '')])
            ->values()
            ->all();

        return [
            'proceso' => $this->periodo($proceso),
            'fotos' => collect($respuesta['fotos'] ?? [])->filter(fn (mixed $nombre): bool => is_string($nombre))->values()->all(),
            'hojas' => collect($respuesta['hojas'] ?? [])
                ->map(fn (mixed $hoja): array => [
                    'archivo' => (string) data_get($hoja, 'archivo', ''),
                    'existe' => (bool) data_get($hoja, 'existe', false),
                    'filasAntes' => (int) data_get($hoja, 'filasAntes', 0),
                    'filasDespues' => (int) data_get($hoja, 'filasDespues', 0),
                    'renombradas' => collect(data_get($hoja, 'renombradas', []))
                        ->map(fn (mixed $fila): array => [
                            'antes' => (string) data_get($fila, 'antes', ''),
                            'despues' => (string) data_get($fila, 'despues', ''),
                            'nombre' => (string) data_get($fila, 'nombre', ''),
                        ])
                        ->values()
                        ->all(),
                    'nuevas' => $personas(data_get($hoja, 'nuevas')),
                    'quitadas' => $personas(data_get($hoja, 'quitadas')),
                    'columnas' => collect(data_get($hoja, 'columnas', []))
                        ->map(fn (mixed $columna): array => [
                            'columna' => (string) data_get($columna, 'columna', ''),
                            'cambian' => (int) data_get($columna, 'cambian', 0),
                            'seVacian' => (int) data_get($columna, 'seVacian', 0),
                        ])
                        ->values()
                        ->all(),
                    'columnasNuevas' => collect(data_get($hoja, 'columnasNuevas', []))->map(fn (mixed $columna): string => (string) $columna)->values()->all(),
                    'ordenCambia' => (bool) data_get($hoja, 'ordenCambia', false),
                    'comparaFilas' => (bool) data_get($hoja, 'comparaFilas', false),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Hojas que se envían: archivo, carpeta, pestaña, encabezados, formato de cada columna y filas.
     *
     * @return list<array<string, mixed>>
     */
    public function hojas(Proceso $proceso): array
    {
        return [$this->hojaInscritos($proceso, $this->inscripciones($proceso)), $this->hojaPagos($proceso)];
    }

    /**
     * Nombre del periodo en el Drive: el del proceso (por ejemplo 2027-III).
     */
    public function periodo(Proceso $proceso): string
    {
        return (string) $proceso->nombre_pro;
    }

    /**
     * Carpetas desde PROCESOS hasta la de DATA, FOTOS o PAGOS del proceso.
     *
     * @return list<string>
     */
    public function ruta(Proceso $proceso, string $carpeta): array
    {
        $periodo = $this->periodo($proceso);

        return [$periodo, self::CARPETA_MATRICULA, "{$carpeta}_{$periodo}"];
    }

    /**
     * El proceso indicado o, si no se indica, el vigente.
     *
     * @throws RuntimeException si falta configurar el Drive o no hay proceso
     */
    private function procesoASincronizar(?Proceso $proceso): Proceso
    {
        if (! $this->configurado()) {
            throw new RuntimeException('La sincronización con el Drive no está configurada. Complete DRIVE_SYNC_URL y DRIVE_SYNC_TOKEN en el archivo .env.');
        }

        return $proceso ?? Proceso::actual() ?? throw new RuntimeException('No hay un proceso para sincronizar.');
    }

    /**
     * Envía un pedido al script y devuelve su respuesta.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function enviar(array $datos): array
    {
        try {
            $respuesta = Http::timeout(120)->acceptJson()->post((string) config('services.drive.url'), [
                'token' => (string) config('services.drive.token'),
                ...$datos,
            ]);
        } catch (ConnectionException) {
            throw new RuntimeException('No se pudo conectar con el Drive. Revise la conexión a internet de esta PC.');
        }

        $contenido = $respuesta->json();

        if (! $respuesta->successful() || ! is_array($contenido)) {
            throw new RuntimeException('El Drive no respondió como se esperaba. Revise que el script esté publicado como aplicación web con acceso para "Cualquier usuario".');
        }

        if (($contenido['ok'] ?? false) !== true) {
            throw new RuntimeException('El Drive rechazó la sincronización: '.($contenido['error'] ?? 'error desconocido').'.');
        }

        return $contenido;
    }

    /**
     * Inscripciones no anuladas del proceso, en orden de registro.
     *
     * @return Collection<int, Inscripcion>
     */
    private function inscripciones(Proceso $proceso): Collection
    {
        return Inscripcion::query()
            ->with([...InscripcionesFormatoCepreExport::RELACIONES, 'proceso', 'turno', 'procesoAula.aula', 'obligacionesPago.reglaPago.conceptoPago'])
            ->where('id_proceso', $proceso->id_pro)
            ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value)
            ->orderBy('id_ins')
            ->get()
            ->values();
    }

    /**
     * Sube a FOTOS_{proceso} las fotos que el Drive no tiene o que cambiaron (se comparan
     * por su huella). Sube como máximo $maximo; las demás quedan para la siguiente vez.
     * Antes, el script renombra las fotos de los alumnos con el documento corregido.
     *
     * @param  Collection<int, Inscripcion>  $inscripciones
     * @return array{subidas: int, pendientes: int}
     */
    private function subirFotos(Proceso $proceso, Collection $inscripciones, int $maximo): array
    {
        $disco = Storage::disk(FotoPostulante::DISCO);
        $fotos = $this->fotosDelProceso($inscripciones);
        $renombrar = $this->documentosCorregidos($inscripciones);

        if ($fotos->isEmpty() && $renombrar === []) {
            return ['subidas' => 0, 'pendientes' => 0];
        }

        $ruta = $this->ruta($proceso, 'FOTOS');
        $faltan = collect($this->enviar([
            'accion' => 'fotos-faltantes',
            'ruta' => $ruta,
            'fotos' => $fotos->map(fn (array $foto, string $nombre): array => ['nombre' => $nombre, 'huella' => $foto['huella']])->values()->all(),
            'renombrar' => $renombrar,
        ])['faltan'] ?? [])->filter(fn (mixed $nombre): bool => is_string($nombre) && $fotos->has($nombre))->values();

        $porSubir = $faltan->take(max(0, $maximo));

        foreach ($porSubir->chunk(self::FOTOS_POR_ENVIO) as $grupo) {
            $this->enviar([
                'accion' => 'fotos',
                'ruta' => $ruta,
                'fotos' => $grupo->map(fn (string $nombre): array => [
                    'nombre' => $nombre,
                    'huella' => $fotos[$nombre]['huella'],
                    'tipo' => 'image/jpeg',
                    'contenido' => base64_encode((string) $disco->get($fotos[$nombre]['archivo'])),
                ])->values()->all(),
            ]);
        }

        return ['subidas' => $porSubir->count(), 'pendientes' => $faltan->count() - $porSubir->count()];
    }

    /**
     * Fotos de los alumnos que el sistema tiene, con el nombre que llevan en el Drive
     * ({DNI}.jpg) y su huella (md5), para saber si cambiaron.
     *
     * @param  Collection<int, Inscripcion>  $inscripciones
     * @return Collection<string, array{archivo: string, huella: string}>
     */
    private function fotosDelProceso(Collection $inscripciones): Collection
    {
        $disco = Storage::disk(FotoPostulante::DISCO);
        $documentos = $inscripciones->map(fn (Inscripcion $inscripcion): ?string => $inscripcion->persona?->numero_documento_per)->filter()->unique();

        return FotoPostulante::query()
            ->whereIn('numero_documento_fot', $documentos->all())
            ->get()
            ->filter(fn (FotoPostulante $foto): bool => $disco->exists($foto->archivo_fot))
            ->mapWithKeys(fn (FotoPostulante $foto): array => [
                $foto->numero_documento_fot.'.jpg' => ['archivo' => $foto->archivo_fot, 'huella' => md5((string) $disco->get($foto->archivo_fot))],
            ]);
    }

    /**
     * Hoja DATA con las columnas del Drive. La fila de cada alumno se reconoce por su DNI:
     * así el script le conserva la asistencia y le pone el enlace de su foto. NRO_REG es su
     * N° de registro del Drive (1, 2, 3... en el proceso), que no cambia si se anulan otras.
     * Con "renombrar", el script pasa la fila de un DNI corregido al documento nuevo.
     *
     * @param  Collection<int, Inscripcion>  $inscripciones
     * @return array<string, mixed>
     */
    private function hojaInscritos(Proceso $proceso, Collection $inscripciones): array
    {
        $exportacion = new InscripcionesFormatoCepreExport($inscripciones);
        $encabezadosExportacion = $exportacion->headings();
        $convenios = ProcesoConvenio::query()->where('id_proceso', $proceso->id_pro)->get()->keyBy('id_sede');

        return [
            'archivo' => 'DATA CEPRE-UNU '.$this->periodo($proceso),
            'ruta' => $this->ruta($proceso, 'DATA'),
            'pestana' => 'DATA',
            'clave' => 'NUMERO_DOCUMENTO',
            'nombre' => ['PRIMER_APELLIDO', 'SEGUNDO_APELLIDO', 'NOMBRES'],
            'encabezados' => self::COLUMNAS_DATA,
            'formatos' => array_map(fn (string $columna): string => match ($columna) {
                'NRO_REG' => '0',
                'IMPORTE TOTAL' => '',
                default => self::TEXTO,
            }, self::COLUMNAS_DATA),
            'conservar' => [self::COLUMNA_FOTO, ...self::COLUMNAS_ASISTENCIA],
            'foto' => ['columna' => self::COLUMNA_FOTO, 'ruta' => $this->ruta($proceso, 'FOTOS')],
            'enlaces' => ['asistencia' => 'URL_ASIST', 'qr' => 'URL_QR'],
            'renombrar' => $this->documentosCorregidos($inscripciones),
            'filas' => $exportacion->collection()
                ->map(function (array $fila, int $indice) use ($inscripciones, $encabezadosExportacion, $convenios): array {
                    $inscripcion = $inscripciones[$indice];
                    $datos = [
                        ...array_combine($encabezadosExportacion, $fila),
                        ...$this->datosDeLaHoja($inscripcion, $inscripcion->esPorConvenio() ? $convenios->get($inscripcion->id_sede) : null),
                        'NRO_REG' => $inscripcion->numero_registro_drive_ins,
                    ];

                    return $this->limpiar(array_map(fn (string $columna): mixed => $datos[$columna] ?? null, self::COLUMNAS_DATA));
                })
                ->all(),
        ];
    }

    /**
     * Columnas de la hoja DATA que no están en el formato de Admisión.
     *
     * @return array<string, mixed>
     */
    private function datosDeLaHoja(Inscripcion $inscripcion, ?ProcesoConvenio $convenio): array
    {
        $persona = $inscripcion->persona;
        $aula = $inscripcion->procesoAula?->aula;
        $obligacion = $inscripcion->obligacionInscripcion();

        return [
            'CONTACTO_EMERGENCIA' => $persona?->nombre_apoderado_per,
            'CELULAR_EMERGENCIA' => $persona?->celular_apoderado_per,
            'MODALIDAD' => $inscripcion->modalidadAdmision?->nombre_mad,
            'SEDE' => $inscripcion->sede?->nombre_sed,
            'PROCESO' => $inscripcion->proceso?->nombre_pro,
            'CARRERA PROFESIONAL' => $inscripcion->carrera?->nombre_car,
            'TURNO' => $inscripcion->turno?->nombre_tur,
            'UBICACIÓN' => $aula?->ubicacion() ?: null,
            'AULA' => $aula?->nombre_aul,
            'MODALIDAD_DE_PAGO' => $convenio !== null ? 'CONVENIO' : $obligacion?->reglaPago?->conceptoPago?->nombre_cpg,
            'PARENTESCO_UNU_O_N°_RESOLUCIÓN' => $convenio !== null ? "CONVENIO N° {$convenio->numero_convenio_pcv}" : $obligacion?->numero_documento_beneficio_iop,
            'IMPORTE TOTAL' => $convenio !== null ? 0 : ($obligacion === null ? null : (float) $obligacion->monto_total_iop),
            'ESTADO' => $inscripcion->estado_ins->getNombre(),
            'OBSERVACIÓN' => $inscripcion->observacion_ins ?: $inscripcion->persona?->observacion_per,
        ];
    }

    /**
     * Pagos del periodo: los usados en inscripciones del proceso y los libres pagados
     * después de que terminó el proceso anterior. ESTADO va como en el Drive: 0 libre y
     * 1 registrado. N° REG. es el N° registro Drive de la inscripción (el NRO_REG de la
     * hoja DATA), no su código; N° REG. y SEDE van con "-" cuando el pago está libre.
     *
     * @return array<string, mixed>
     */
    private function hojaPagos(Proceso $proceso): array
    {
        $finAnterior = Proceso::query()
            ->where('id_pro', '!=', $proceso->id_pro)
            ->where('fecha_fin_pro', '<', $proceso->fecha_inicio_pro)
            ->max('fecha_fin_pro');

        $pagos = ImportacionBancoDetalle::query()
            ->with('inscripcionPago.obligacionPago.inscripcion.sede')
            ->where(fn (Builder $query) => $query
                ->whereHas('inscripcionPago.obligacionPago.inscripcion', fn (Builder $inscripcion) => $inscripcion->where('id_proceso', $proceso->id_pro))
                ->orWhere(fn (Builder $libre) => $libre
                    ->where('estado_ibd', EstadoImportacionBancoDetalle::Pendiente->value)
                    ->when($finAnterior !== null, fn (Builder $fecha) => $fecha->whereDate('fecha_pago_ibd', '>', Carbon::parse($finAnterior)->toDateString()))))
            ->orderBy('fecha_pago_ibd')
            ->orderBy('id_ibd')
            ->get()
            ->values();
        $exportacion = new PagosExport($pagos);
        $encabezados = $exportacion->headings();
        $estado = array_search('ESTADO', $encabezados, true);
        $registro = array_search('N° REG.', $encabezados, true);
        $sede = array_search('SEDE', $encabezados, true);

        return [
            'archivo' => 'PAGOS '.$this->periodo($proceso),
            'ruta' => $this->ruta($proceso, 'PAGOS'),
            'pestana' => 'PAGOS',
            'clave' => null,
            'encabezados' => $encabezados,
            'formatos' => array_map(fn (string $encabezado): string => match ($encabezado) {
                'NRO.', 'ESTADO', 'N° REG.' => '0',
                'IMPORTE' => '',
                default => self::TEXTO,
            }, $encabezados),
            'filas' => $exportacion->collection()
                ->map(function (array $fila, int $indice) use ($pagos, $estado, $registro, $sede): array {
                    $fila[$estado] = $pagos[$indice]->estaLibre() ? 0 : 1;
                    $fila[$registro] = $pagos[$indice]->inscripcionPago?->obligacionPago?->inscripcion?->numero_registro_drive_ins ?? '-';
                    $fila[$sede] = blank($fila[$sede]) ? '-' : $fila[$sede];

                    return $this->limpiar($fila);
                })
                ->all(),
        ];
    }

    /**
     * Documentos corregidos de los alumnos del proceso (historial de la corrección de datos
     * personales), del anterior al actual: con ellos el script mueve la fila y la foto del
     * alumno al documento nuevo. Las correcciones seguidas de una inscripción (A por B y luego
     * B por C) quedan como A por C y B por C, y no se envía un documento anterior que hoy tenga
     * otro alumno.
     *
     * @param  Collection<int, Inscripcion>  $inscripciones
     * @return list<array{antes: string, despues: string}>
     */
    private function documentosCorregidos(Collection $inscripciones): array
    {
        $actuales = $inscripciones
            ->map(fn (Inscripcion $inscripcion): string => (string) $inscripcion->persona?->numero_documento_per)
            ->filter()
            ->flip();
        $finales = InscripcionCambio::query()
            ->whereIn('id_inscripcion', $inscripciones->pluck('id_ins'))
            ->orderBy('id_ica')
            ->get()
            ->groupBy('id_inscripcion')
            ->flatMap(function (Collection $historial): array {
                $cadena = [];

                $historial
                    ->flatMap(fn (InscripcionCambio $cambio): array => $cambio->cambios_ica ?? [])
                    ->filter(fn (mixed $linea): bool => data_get($linea, 'campo') === CorreccionDatosPersonales::CAMPO_DOCUMENTO
                        && filled(data_get($linea, 'antes')) && filled(data_get($linea, 'despues')))
                    ->each(function (array $linea) use (&$cadena): void {
                        $despues = (string) $linea['despues'];

                        foreach ($cadena as $indice => $correccion) {
                            $cadena[$indice]['despues'] = $despues;
                        }

                        $cadena[] = ['antes' => (string) $linea['antes'], 'despues' => $despues];
                    });

                return $cadena;
            });

        return $finales
            ->filter(fn (array $correccion): bool => $correccion['antes'] !== $correccion['despues']
                && $actuales->has($correccion['despues'])
                && ! $actuales->has($correccion['antes']))
            ->unique('antes')
            ->values()
            ->all();
    }

    /**
     * Las hojas de Google no aceptan nulos: van como celdas vacías.
     *
     * @param  array<int, mixed>  $fila
     * @return list<string|int|float>
     */
    private function limpiar(array $fila): array
    {
        return array_values(array_map(fn (mixed $valor): string|int|float => $valor ?? '', $fila));
    }
}
