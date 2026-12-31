<?php

namespace App\Filament\Actions;

use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Para un Excel con formato propio (encabezado, totales, varias hojas).
 * Se usa con ExportarExcelAction::make()->formato(MiReporteExcel::class).
 */
interface FormatoExcel
{
    /**
     * Solo escribe las filas: el botón se encarga de abrir, cerrar y descargar el archivo.
     */
    public function escribir(Writer $excel, Builder $query): void;
}
