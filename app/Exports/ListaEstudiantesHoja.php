<?php

namespace App\Exports;

use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Hoja de una lista de estudiantes para imprimir: líneas de encabezado (universidad,
 * proceso, aula…), una fila en blanco y la tabla con bordes. Los textos quedan como
 * texto para que el DNI y el número de registro no pierdan los ceros de la izquierda.
 */
class ListaEstudiantesHoja extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithStrictNullComparison, WithTitle
{
    /**
     * @param  list<string>  $encabezado  Líneas sobre la tabla.
     * @param  list<string>  $columnas
     * @param  list<list<mixed>>  $filas
     */
    public function __construct(
        public string $titulo,
        public array $encabezado,
        public array $columnas,
        public array $filas,
    ) {}

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return [
            ...array_map(fn (string $linea): array => [$linea], $this->encabezado),
            [''],
            $this->columnas,
            ...($this->filas === [] ? [['Sin estudiantes.']] : $this->filas),
        ];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * Nombre de la pestaña: Excel admite 31 caracteres y no admite : \ / ? * [ ].
     */
    public function title(): string
    {
        return Str::limit(trim((string) preg_replace('/[:\\\\\/?*\[\]]+/', ' ', $this->titulo)), 31, '') ?: 'Lista';
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $evento): void {
                $hoja = $evento->sheet->getDelegate();
                $ultimaColumna = Coordinate::stringFromColumnIndex(max(count($this->columnas), 1));
                $filaColumnas = count($this->encabezado) + 2;
                $ultimaFila = $filaColumnas + max(count($this->filas), 1);

                foreach (array_keys($this->encabezado) as $indice) {
                    $hoja->mergeCells('A'.($indice + 1).":{$ultimaColumna}".($indice + 1));
                }

                if ($this->encabezado !== []) {
                    $hoja->getStyle('A1:'.$ultimaColumna.min(2, count($this->encabezado)))->getFont()->setBold(true);
                }

                $hoja->getStyle("A{$filaColumnas}:{$ultimaColumna}{$filaColumnas}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8EFE6']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $hoja->getStyle("A{$filaColumnas}:{$ultimaColumna}{$ultimaFila}")
                    ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                if ($this->filas === []) {
                    $hoja->mergeCells('A'.($filaColumnas + 1).":{$ultimaColumna}".($filaColumnas + 1));
                }

                $hoja->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
                $hoja->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($filaColumnas, $filaColumnas);
            },
        ];
    }
}
