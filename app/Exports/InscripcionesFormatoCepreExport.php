<?php

namespace App\Exports;

use App\Enums\SexoPersona;
use App\Enums\TipoLenguaMaternaPersona;
use App\Models\Inscripcion;
use App\Models\ProcesoCodigoAdmision;
use App\Support\CodigosAdmisionProceso;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Inscripciones con las columnas de la hoja "DATA CEPRE-UNU" del Drive: NRO_REG
 * (el código de inscripción, el mismo "N° REG." de la hoja de pagos), la fecha y
 * hora de inscripción y luego las columnas codificadas que pide Admisión.
 */
class InscripcionesFormatoCepreExport implements FromCollection, ShouldAutoSize, WithEvents, WithHeadings, WithStrictNullComparison
{
    /**
     * Relaciones que hay que cargar en las inscripciones antes de exportarlas.
     */
    public const RELACIONES = [
        'persona.tipoDocumento', 'persona.estadoCivil', 'persona.paisNacimiento', 'persona.nacionalidad',
        'persona.ubigeoNacimiento', 'persona.ubigeoDomicilio', 'persona.tipoDiscapacidad', 'persona.identidadEtnica',
        'persona.lenguaNativa', 'persona.lenguaExtranjera', 'paisColegio', 'colegio', 'tipoColegio', 'sede',
        'modalidadAdmision', 'carrera',
    ];

    /**
     * Códigos de Admisión por "id_proceso|clave"; se cargan al exportar.
     *
     * @var array<string, string>|null
     */
    private ?array $codigosAdmision = null;

    /**
     * Relaciones extra para las columnas AULA y TURNO.
     */
    public const RELACIONES_AULA = ['turno', 'procesoAula.aula'];

    /**
     * Con $conAulaYEstado se agregan al final AULA, TURNO y ESTADO (APTO / NO APTO),
     * como en la hoja del Drive; el formato para Admisión no las lleva.
     */
    public function __construct(
        public Collection $inscripciones,
        public bool $conAulaYEstado = false,
    ) {}

    public function collection(): Collection
    {
        return $this->inscripciones
            ->values()
            ->map(fn (Inscripcion $inscripcion): array => $this->conAulaYEstado
                ? [...$this->mapInscripcion($inscripcion), $inscripcion->procesoAula?->aula?->nombre_aul, $inscripcion->turno?->nombre_tur, $inscripcion->estado_ins->getNombre()]
                : $this->mapInscripcion($inscripcion))
            ->values();
    }

    public function headings(): array
    {
        return [
            'NRO_REG',
            'FECHA_Y_HORA',
            'CODIGO_TIPO_DOCUMENTO',
            'NUMERO_DOCUMENTO',
            'CODIGO_SOLO_UN_APELLIDO',
            'PRIMER_APELLIDO',
            'SEGUNDO_APELLIDO',
            'NOMBRES',
            'ESTADO_CIVIL',
            'APELLIDO_CASADA',
            'SEXO',
            'CODIGO_NACIMIENTO_PAIS',
            'CODIGO_NACIONALIDAD',
            'CODIGO_NACIMIENTO_UBIGEO',
            'FECHA_NACIMIENTO',
            'CONDICION_DISCAPACIDAD',
            'TIPO_DISCAPACIDAD',
            'CELULAR',
            'TELEFONO',
            'CORREO_ELECTRONICO',
            'CODIGO_UBIGEO_DIRECCION',
            'DIRECCION',
            'GRADUACION',
            'CODIGO_PAIS_COLEGIO',
            'CODIGO_COLEGIO',
            'NOMBRE_COLEGIO',
            'TIPO_COLEGIO',
            'VECES_POST_UNU',
            'VECES_POST_OTROS',
            'LENGUA_MATERNA',
            'IDENTIDAD_ETNICA',
            'LENGUA_NATIVA',
            'LENGUA_EXTRANJERA',
            'CODIGO_LUGAR_INSCRIPCION',
            'CODIGO_CARRERA',
            'OBSERVACION',
            ...($this->conAulaYEstado ? ['AULA', 'TURNO', 'ESTADO'] : []),
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $highestRow = max(1, $event->sheet->getHighestRow());
                $range = 'A1:'.$event->sheet->getHighestColumn().$highestRow;

                $event->sheet->getStyle($range)->applyFromArray([
                    'font' => [
                        'name' => 'Arial',
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => [
                                'argb' => 'FFBFBFBF',
                            ],
                        ],
                    ],
                ]);
            },
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function mapInscripcion(Inscripcion $inscripcion): array
    {
        $persona = $inscripcion->persona;
        $tipoDocumento = $persona?->tipoDocumento;
        $sexo = $this->codigoSexo($persona?->sexo_per);
        $lenguaMaterna = $this->codigoLenguaMaterna($persona?->tipo_lengua_materna_per);

        return [
            $this->stringOrNull($inscripcion->codigo_ins),
            $inscripcion->fecha_inscripcion_ins?->format('d/m/Y H:i:s'),
            $this->stringOrNull($tipoDocumento?->codigo_tdo),
            $this->stringOrNull($persona?->numero_documento_per),
            $this->codigoBooleano($persona?->solo_un_apellido_per),
            $this->stringOrNull($persona?->apellido_paterno_per),
            $this->stringOrNull($persona?->apellido_materno_per),
            $this->stringOrNull($persona?->nombres_per),
            $this->stringOrNull($persona?->estadoCivil?->codigo_eci),
            $this->stringOrNull($persona?->apellido_casada_per),
            $sexo,
            $this->stringOrNull($persona?->paisNacimiento?->codigo_pai),
            $this->stringOrNull($persona?->nacionalidad?->codigo_nac),
            $this->stringOrNull($persona?->ubigeoNacimiento?->id_ubi),
            $persona?->fecha_nacimiento_per?->format('d/m/Y'),
            $this->codigoBooleano($persona?->discapacidad_per),
            $this->stringOrNull($persona?->tipoDiscapacidad?->codigo_tdi),
            $this->stringOrNull($persona?->celular_per),
            $this->stringOrNull($persona?->telefono_per),
            $this->stringOrNull($persona?->correo_electronico_per),
            $this->stringOrNull($persona?->ubigeoDomicilio?->id_ubi),
            $this->stringOrNull($persona?->direccion_per),
            $inscripcion->anio_graduacion_ins,
            $this->stringOrNull($inscripcion->paisColegio?->codigo_pai),
            $this->stringOrNull($inscripcion->colegio?->codigo_modular_col),
            $this->nombreColegio($inscripcion),
            $this->stringOrNull($inscripcion->tipoColegio?->codigo_tco),
            $inscripcion->veces_postula_unu_ins ?? 0,
            $inscripcion->veces_postula_otras_ins ?? 0,
            $lenguaMaterna,
            $this->stringOrNull($persona?->identidadEtnica?->nombre_iet),
            $this->stringOrNull($persona?->lenguaNativa?->codigo_lna),
            $this->stringOrNull($persona?->lenguaExtranjera?->codigo_lex),
            $this->lugarInscripcion($inscripcion),
            $this->codigoCarrera($inscripcion),
            $this->stringOrNull($inscripcion->observacion_ins ?: $persona?->observacion_per),
        ];
    }

    /**
     * Código de lugar que Admisión dio para la sede y modalidad en el proceso.
     * Si aún no lo entregó, va el nombre para reemplazarlo a mano: "SEDE / MODALIDAD".
     */
    private function lugarInscripcion(Inscripcion $inscripcion): ?string
    {
        $codigo = $this->codigoAdmision($inscripcion, null);

        if ($codigo !== null) {
            return $codigo;
        }

        $partes = array_filter([
            $inscripcion->sede?->nombre_sed,
            $inscripcion->modalidadAdmision?->nombre_mad,
        ]);

        return $partes === [] ? null : implode(' / ', $partes);
    }

    /**
     * Código de la oferta (carrera) en el proceso, o el nombre de la carrera.
     */
    private function codigoCarrera(Inscripcion $inscripcion): ?string
    {
        return $this->codigoAdmision($inscripcion, $inscripcion->id_carrera)
            ?? $this->stringOrNull($inscripcion->carrera?->nombre_car);
    }

    private function codigoAdmision(Inscripcion $inscripcion, ?int $idCarrera): ?string
    {
        if ($inscripcion->id_sede === null || $inscripcion->id_modalidad_admision === null) {
            return null;
        }

        $this->codigosAdmision ??= app(CodigosAdmisionProceso::class)->mapaParaInscripciones($this->inscripciones);
        $clave = ProcesoCodigoAdmision::clave((int) $inscripcion->id_sede, (int) $inscripcion->id_modalidad_admision, $idCarrera === null ? null : (int) $idCarrera);

        return $this->codigosAdmision[$inscripcion->id_proceso.'|'.$clave] ?? null;
    }

    private function codigoSexo(null|SexoPersona|string $sexo): ?string
    {
        if ($sexo instanceof SexoPersona) {
            return match ($sexo) {
                SexoPersona::Masculino => 'M',
                SexoPersona::Femenino => 'F',
                default => 'O',
            };
        }

        if (! is_string($sexo) || blank($sexo)) {
            return null;
        }

        return match (mb_strtoupper($sexo, 'UTF-8')) {
            'MASCULINO' => 'M',
            'FEMENINO' => 'F',
            default => 'O',
        };
    }

    private function codigoLenguaMaterna(null|TipoLenguaMaternaPersona|string $tipo): ?string
    {
        if ($tipo instanceof TipoLenguaMaternaPersona) {
            return $tipo->value;
        }

        if (! is_string($tipo) || blank($tipo)) {
            return null;
        }

        return mb_strtoupper($tipo, 'UTF-8');
    }

    private function codigoBooleano(?bool $valor): int
    {
        return $valor ? 1 : 0;
    }

    private function nombreColegio(Inscripcion $inscripcion): ?string
    {
        return $this->stringOrNull(
            $inscripcion->nombre_colegio_extranjero_ins
            ?: $inscripcion->colegio?->nombre_col
        );
    }

    private function stringOrNull(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return (string) $valor;
    }
}
