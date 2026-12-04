<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Libro de Excel con una o más listas de estudiantes (por ejemplo, una hoja por aula).
 */
class ListaEstudiantesExport implements Export, WithMultipleSheets
{
    /**
     * @param  list<ListaEstudiantesHoja>  $hojas
     */
    public function __construct(public array $hojas) {}

    /**
     * Las pestañas no pueden repetir nombre: si dos aulas se llaman igual (en sedes
     * distintas) la segunda lleva un número al final.
     *
     * @return list<ListaEstudiantesHoja>
     */
    public function sheets(): array
    {
        $usados = [];

        foreach ($this->hojas as $hoja) {
            $base = $hoja->title();
            $titulo = $base;

            for ($numero = 2; in_array(mb_strtoupper($titulo), $usados, true); $numero++) {
                $titulo = mb_substr($base, 0, 31 - strlen(" ({$numero})"))." ({$numero})";
            }

            $usados[] = mb_strtoupper($titulo);
            $hoja->titulo = $titulo;
        }

        return $this->hojas;
    }
}
