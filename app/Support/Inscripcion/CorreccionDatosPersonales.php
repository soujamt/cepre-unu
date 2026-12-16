<?php

namespace App\Support\Inscripcion;

use App\Enums\EstadoCatalogo;
use App\Enums\EstadoInscripcion;
use App\Enums\SexoPersona;
use App\Enums\TipoLenguaMaternaPersona;
use App\Models\EstadoCivil;
use App\Models\FotoPostulante;
use App\Models\IdentidadEtnica;
use App\Models\Inscripcion;
use App\Models\InscripcionCambio;
use App\Models\LenguaExtranjera;
use App\Models\LenguaNativa;
use App\Models\Nacionalidad;
use App\Models\Pais;
use App\Models\Persona;
use App\Models\TipoDiscapacidad;
use App\Models\TipoDocumento;
use App\Models\Ubigeo;
use App\Support\ProcesadorFotoPostulante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Corrección de los datos personales de una inscripción registrada (nombres, documento,
 * nacimiento, contacto...), confirmada con un motivo que queda en el historial.
 *
 * Si cambia el documento:
 *   - si otra persona ya tiene ese documento, la inscripción pasa a ella (no se duplica);
 *   - si la persona tiene otras inscripciones, se crea una nueva solo para esta y la anterior
 *     queda con sus otras inscripciones;
 *   - si no, se corrige la misma persona;
 *   - la foto pasa al documento nuevo, y la persona que queda sin inscripciones se borra.
 * El Drive usa el historial para mover la fila del alumno y su foto al documento nuevo.
 */
class CorreccionDatosPersonales
{
    /** Campo del historial con el cambio de número de documento (lo lee la sincronización del Drive). */
    public const CAMPO_DOCUMENTO = 'Número de documento';

    /** Datos que se comparan, con su nombre en el historial. */
    private const CAMPOS = [
        'id_tipo_documento' => 'Tipo de documento',
        'numero_documento_per' => self::CAMPO_DOCUMENTO,
        'apellido_paterno_per' => 'Primer apellido',
        'apellido_materno_per' => 'Segundo apellido',
        'apellido_casada_per' => 'Apellido de casado(a)',
        'nombres_per' => 'Nombres',
        'fecha_nacimiento_per' => 'Fecha de nacimiento',
        'sexo_per' => 'Sexo',
        'id_estado_civil' => 'Estado civil',
        'id_pais_nacimiento' => 'País de nacimiento',
        'id_nacionalidad' => 'Nacionalidad',
        'id_ubigeo_nacimiento' => 'Ubigeo de nacimiento',
        'id_ubigeo_domicilio' => 'Ubigeo de domicilio',
        'direccion_per' => 'Dirección',
        'celular_per' => 'Celular',
        'telefono_per' => 'Teléfono',
        'correo_electronico_per' => 'Correo electrónico',
        'nombre_apoderado_per' => 'Apoderado',
        'celular_apoderado_per' => 'Celular del apoderado',
        'discapacidad_per' => 'Discapacidad',
        'id_tipo_discapacidad' => 'Tipo de discapacidad',
        'tipo_lengua_materna_per' => 'Lengua materna',
        'id_identidad_etnica' => 'Identidad étnica',
        'id_lengua_nativa' => 'Lengua nativa',
        'id_lengua_extranjera' => 'Lengua extranjera',
        'observacion_per' => 'Observación',
    ];

    /** Catálogo de cada dato que se guarda con su id: modelo y columna con el nombre. */
    private const CATALOGOS = [
        'id_tipo_documento' => [TipoDocumento::class, 'nombre_tdo'],
        'id_estado_civil' => [EstadoCivil::class, 'nombre_eci'],
        'id_pais_nacimiento' => [Pais::class, 'nombre_pai'],
        'id_nacionalidad' => [Nacionalidad::class, 'nombre_nac'],
        'id_tipo_discapacidad' => [TipoDiscapacidad::class, 'nombre_tdi'],
        'id_identidad_etnica' => [IdentidadEtnica::class, 'nombre_iet'],
        'id_lengua_nativa' => [LenguaNativa::class, 'nombre_lna'],
        'id_lengua_extranjera' => [LenguaExtranjera::class, 'nombre_lex'],
    ];

    public function __construct(private DatosPersona $datos, private ProcesadorFotoPostulante $procesadorFoto) {}

    public function esCorregible(Inscripcion $inscripcion): bool
    {
        return in_array($inscripcion->estado_ins, [EstadoInscripcion::Activo, EstadoInscripcion::Pendiente], true);
    }

    /**
     * Catálogos del formulario, como los del asistente de inscripción.
     *
     * @return array<string, mixed>
     */
    public function catalogos(): array
    {
        $tipos = TipoDocumento::query()->where('estado_tdo', EstadoCatalogo::Habilitado->value)->orderBy('id_tdo')->get();
        $paises = $this->opciones(Pais::class, 'id_pai', 'nombre_pai', 'estado_pai');
        $peru = Pais::query()
            ->where('estado_pai', EstadoCatalogo::Habilitado->value)
            ->get()
            ->first(fn (Pais $pais): bool => in_array(trim((string) $pais->codigo_pai), ['1', 'PE'], true) || Str::of((string) $pais->nombre_pai)->ascii()->upper()->trim()->value() === 'PERU');

        return [
            'tiposDocumento' => $tipos->map(fn (TipoDocumento $tipo): array => [
                'valor' => (string) $tipo->id_tdo,
                'nombre' => (string) $tipo->nombre_tdo,
                'longitudMinima' => $tipo->longitud_minima_tdo,
                'longitudMaxima' => $tipo->longitud_maxima_tdo,
            ])->values()->all(),
            'tipoDocumentoDni' => (string) ($tipos->first(fn (TipoDocumento $tipo): bool => $this->datos->esDni($tipo))?->id_tdo ?? ''),
            'estadosCiviles' => $this->opciones(EstadoCivil::class, 'id_eci', 'nombre_eci', 'estado_eci'),
            'paises' => $paises,
            'paisPeru' => (string) ($peru?->id_pai ?? ''),
            'nacionalidades' => $this->opciones(Nacionalidad::class, 'id_nac', 'nombre_nac', 'estado_nac'),
            'identidadesEtnicas' => $this->opciones(IdentidadEtnica::class, 'id_iet', 'nombre_iet', 'estado_iet'),
            'lenguasNativas' => $this->opciones(LenguaNativa::class, 'id_lna', 'nombre_lna', 'estado_lna'),
            'lenguasExtranjeras' => $this->opciones(LenguaExtranjera::class, 'id_lex', 'nombre_lex', 'estado_lex'),
            'tiposDiscapacidad' => $this->opciones(TipoDiscapacidad::class, 'id_tdi', 'nombre_tdi', 'estado_tdi'),
            'sexos' => array_map(fn (SexoPersona $sexo): array => ['valor' => $sexo->value, 'nombre' => $sexo->getNombre()], SexoPersona::cases()),
            'lenguasMaternas' => array_map(fn (TipoLenguaMaternaPersona $tipo): array => ['valor' => $tipo->value, 'nombre' => $tipo->getNombre()], TipoLenguaMaternaPersona::cases()),
        ];
    }

    /**
     * Texto de un ubigeo en los selectores con búsqueda, como en el asistente.
     */
    public function etiquetaUbigeo(?Ubigeo $ubigeo): string
    {
        return $ubigeo === null ? '' : "{$ubigeo->id_ubi} | {$ubigeo->nombre_departamento_ubi} / {$ubigeo->nombre_provincia_ubi} / {$ubigeo->nombre_distrito_ubi}";
    }

    /**
     * Otra persona registrada con ese documento y, si la tiene, su inscripción vigente en el
     * proceso de esta inscripción (en ese caso no se puede corregir sin anular una de las dos).
     *
     * @return array{nombre: string, inscripcion: ?string}|null
     */
    public function documentoRegistrado(Inscripcion $inscripcion, int $tipoDocumento, string $numero): ?array
    {
        $otra = Persona::withTrashed()
            ->where('id_tipo_documento', $tipoDocumento)
            ->where('numero_documento_per', trim($numero))
            ->where('id_per', '!=', $inscripcion->id_persona)
            ->first();

        if ($otra === null) {
            return null;
        }

        return [
            'nombre' => trim(implode(' ', array_filter([$otra->apellido_paterno_per, $otra->apellido_materno_per]))).', '.$otra->nombres_per,
            'inscripcion' => $this->inscripcionEnElProceso($otra, $inscripcion)?->codigo_ins,
        ];
    }

    /**
     * Aplica la corrección y la registra en el historial.
     *
     * @param  array<string, mixed>  $formulario  datos validados con DatosPersona::reglas()
     *
     * @throws RuntimeException si la inscripción está anulada, no hay cambios o el documento nuevo ya tiene inscripción en el proceso
     */
    public function aplicar(int $idInscripcion, array $formulario, string $motivo): InscripcionCambio
    {
        return DB::transaction(function () use ($idInscripcion, $formulario, $motivo): InscripcionCambio {
            $inscripcion = Inscripcion::query()->with('persona')->lockForUpdate()->findOrFail($idInscripcion);
            $persona = $inscripcion->persona ?? throw new RuntimeException('La inscripción no tiene datos del postulante.');

            if (! $this->esCorregible($inscripcion)) {
                throw new RuntimeException('Solo se pueden corregir inscripciones que no estén anuladas.');
            }

            $atributos = $this->datos->atributos($formulario);
            $cambios = $this->cambios($persona, $atributos);

            if ($cambios === []) {
                throw new RuntimeException('No hay cambios: los datos son los mismos que ya tiene registrados.');
            }

            $documentoAnterior = (string) $persona->numero_documento_per;
            $cambiaDocumento = (int) $persona->id_tipo_documento !== $atributos['id_tipo_documento']
                || $documentoAnterior !== $atributos['numero_documento_per'];

            if (! $cambiaDocumento) {
                $persona->update($atributos);
            } else {
                $cambios = [...$cambios, ...$this->cambiarDocumento($inscripcion, $persona, $atributos, $documentoAnterior)];
            }

            return $inscripcion->cambios()->create(['cambios_ica' => $cambios, 'motivo_ica' => trim($motivo)]);
        });
    }

    /**
     * Pasa la inscripción a la persona con el documento nuevo y mueve la foto.
     *
     * @param  array<string, mixed>  $atributos
     * @return list<array{campo: string, antes: ?string, despues: ?string}>
     */
    private function cambiarDocumento(Inscripcion $inscripcion, Persona $persona, array $atributos, string $documentoAnterior): array
    {
        $cambios = [];
        $destino = Persona::withTrashed()
            ->where('id_tipo_documento', $atributos['id_tipo_documento'])
            ->where('numero_documento_per', $atributos['numero_documento_per'])
            ->where('id_per', '!=', $persona->id_per)
            ->first();
        $otrasInscripciones = Inscripcion::withTrashed()
            ->where('id_persona', $persona->id_per)
            ->where('id_ins', '!=', $inscripcion->id_ins)
            ->count();

        if ($destino !== null) {
            $duplicada = $this->inscripcionEnElProceso($destino, $inscripcion);

            if ($duplicada !== null) {
                throw new RuntimeException("El documento {$atributos['numero_documento_per']} ya tiene la inscripción {$duplicada->codigo_ins} en este proceso. Anule la que sobra antes de corregir el documento.");
            }

            if ($destino->trashed()) {
                $destino->restore();
            }

            $destino->update($atributos);
            $inscripcion->update(['id_persona' => $destino->id_per]);
            $cambios[] = ['campo' => 'Registro del postulante', 'antes' => null, 'despues' => 'Se usó el que ya existía con ese documento'];
        } elseif ($otrasInscripciones > 0) {
            $destino = Persona::query()->create($atributos);
            $inscripcion->update(['id_persona' => $destino->id_per]);
            $cambios[] = ['campo' => 'Registro del postulante', 'antes' => null, 'despues' => "Se creó uno nuevo: el documento anterior sigue en {$otrasInscripciones} inscripción(es) más"];
        } else {
            $persona->update($atributos);
            $destino = $persona;
        }

        $personaSinUso = $destino->id_per !== $persona->id_per
            && ! Inscripcion::withTrashed()->where('id_persona', $persona->id_per)->exists();
        $foto = $this->moverFoto($documentoAnterior, $atributos['numero_documento_per'], $personaSinUso);

        if ($foto !== null) {
            $cambios[] = $foto;
        }

        if ($personaSinUso) {
            $persona->forceDelete();
        }

        return $cambios;
    }

    /**
     * Pasa la foto al documento nuevo, salvo que ese documento ya tenga una. Si la persona
     * anterior se borra y su foto no pasó, la foto también se borra.
     *
     * @return array{campo: string, antes: ?string, despues: ?string}|null
     */
    private function moverFoto(string $documentoAnterior, string $documentoNuevo, bool $personaSinUso): ?array
    {
        $anterior = preg_replace('/\D+/', '', $documentoAnterior) ?? '';
        $nuevo = preg_replace('/\D+/', '', $documentoNuevo) ?? '';
        $foto = $anterior === '' ? null : FotoPostulante::query()->where('numero_documento_fot', $anterior)->first();

        if ($foto === null || $nuevo === '' || $anterior === $nuevo) {
            return null;
        }

        $existente = FotoPostulante::withTrashed()->where('numero_documento_fot', $nuevo)->first();

        if ($existente !== null && ! $existente->trashed()) {
            if ($personaSinUso) {
                $this->procesadorFoto->eliminar($foto);
            }

            return ['campo' => 'Foto', 'antes' => null, 'despues' => 'Se mantiene la que ya tenía el documento nuevo'];
        }

        $disco = Storage::disk(FotoPostulante::DISCO);

        if ($existente !== null) {
            $disco->delete($existente->archivo_fot);
            $existente->forceDelete();
        }

        $ruta = FotoPostulante::CARPETA."/{$nuevo}.jpg";

        if ($foto->archivo_fot !== $ruta && $disco->exists($foto->archivo_fot)) {
            $disco->delete($ruta);
            $disco->move($foto->archivo_fot, $ruta);
        }

        $foto->update(['numero_documento_fot' => $nuevo, 'archivo_fot' => $ruta]);

        return ['campo' => 'Foto', 'antes' => null, 'despues' => 'Pasa al documento nuevo'];
    }

    /**
     * Inscripción vigente (no anulada) de la persona en el proceso de $inscripcion, sin contarla a ella.
     */
    private function inscripcionEnElProceso(Persona $persona, Inscripcion $inscripcion): ?Inscripcion
    {
        return Inscripcion::query()
            ->where('id_persona', $persona->id_per)
            ->where('id_proceso', $inscripcion->id_proceso)
            ->where('id_ins', '!=', $inscripcion->id_ins)
            ->where('estado_ins', '!=', EstadoInscripcion::Anulado->value)
            ->first();
    }

    /**
     * Datos que cambian, con su valor anterior y el nuevo en palabras.
     *
     * @param  array<string, mixed>  $atributos
     * @return list<array{campo: string, antes: ?string, despues: ?string}>
     */
    private function cambios(Persona $persona, array $atributos): array
    {
        $cambios = [];

        foreach (self::CAMPOS as $columna => $campo) {
            $antes = $this->comparable($columna, $persona->getAttribute($columna));
            $despues = $this->comparable($columna, $atributos[$columna] ?? null);

            if ($antes !== $despues) {
                $cambios[] = ['campo' => $campo, 'antes' => $this->legible($columna, $antes), 'despues' => $this->legible($columna, $despues)];
            }
        }

        return $cambios;
    }

    private function comparable(string $columna, mixed $valor): string
    {
        return match (true) {
            $columna === 'discapacidad_per' => (bool) $valor ? '1' : '0',
            $valor === null => '',
            $valor instanceof \BackedEnum => (string) $valor->value,
            is_bool($valor) => $valor ? '1' : '0',
            $columna === 'fecha_nacimiento_per' => trim((string) $valor) === '' ? '' : Carbon::parse($valor)->format('Y-m-d'),
            default => trim((string) $valor),
        };
    }

    private function legible(string $columna, string $valor): ?string
    {
        if ($valor === '') {
            return null;
        }

        if (isset(self::CATALOGOS[$columna])) {
            [$modelo, $nombre] = self::CATALOGOS[$columna];

            /** @var Model|null $registro */
            $registro = $modelo::query()->find($valor);

            return $registro === null ? $valor : (string) $registro->getAttribute($nombre);
        }

        return match ($columna) {
            'fecha_nacimiento_per' => Carbon::parse($valor)->format('d/m/Y'),
            'sexo_per' => SexoPersona::tryFrom($valor)?->getNombre() ?? $valor,
            'tipo_lengua_materna_per' => TipoLenguaMaternaPersona::tryFrom($valor)?->getNombre() ?? $valor,
            'discapacidad_per' => $valor === '1' ? 'Sí' : 'No',
            'id_ubigeo_nacimiento', 'id_ubigeo_domicilio' => ($ubigeo = Ubigeo::query()->find($valor)) === null
                ? $valor
                : "{$ubigeo->id_ubi} · {$ubigeo->nombre_distrito_ubi}, {$ubigeo->nombre_provincia_ubi}",
            default => $valor,
        };
    }

    /**
     * @param  class-string<Model>  $modelo
     * @return list<array{valor: string, nombre: string}>
     */
    private function opciones(string $modelo, string $id, string $nombre, string $estado): array
    {
        return $modelo::query()
            ->where($estado, EstadoCatalogo::Habilitado->value)
            ->orderBy($nombre)
            ->get([$id, $nombre])
            ->map(fn (Model $registro): array => ['valor' => (string) $registro->getAttribute($id), 'nombre' => (string) $registro->getAttribute($nombre)])
            ->values()
            ->all();
    }
}
