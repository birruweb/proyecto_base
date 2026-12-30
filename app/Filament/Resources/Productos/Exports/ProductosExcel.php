<?php

namespace App\Filament\Resources\Productos\Exports;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga directa en Excel. Usa OpenSpout, que ya viene con Filament,
 * así no hace falta tener corriendo un proceso de colas.
 */
class ProductosExcel
{
    /**
     * @param  Builder<Producto>  $query
     */
    public static function descargar(Builder $query): StreamedResponse
    {
        return response()->streamDownload(
            fn () => self::escribir($query),
            'productos-'.now()->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * @param  Builder<Producto>  $query
     */
    private static function escribir(Builder $query): void
    {
        $opciones = new Options;
        $opciones->setColumnWidth(35, 1);
        $opciones->setColumnWidth(50, 2);
        $opciones->setColumnWidth(14, 3, 4, 5);
        $opciones->setColumnWidth(18, 6);

        $excel = new Writer($opciones);
        $excel->openToFile('php://output');

        $excel->addRow(Row::fromValues(
            ['Nombre', 'Descripción', 'Precio', 'Stock', 'Activo', 'Actualizado'],
            (new Style)->setFontBold(),
        ));

        $moneda = (new Style)->setFormat('$#,##0.00');

        foreach ($query->cursor() as $producto) {
            // StringCell a propósito: Row::fromValues convierte en fórmula
            // cualquier texto que empiece con "=".
            $excel->addRow(new Row([
                new StringCell($producto->nombre, null),
                new StringCell((string) $producto->descripcion, null),
                new NumericCell((float) $producto->precio, $moneda),
                new NumericCell($producto->stock, null),
                new StringCell($producto->activo ? 'Sí' : 'No', null),
                new StringCell((string) $producto->updated_at?->format('d/m/Y H:i'), null),
            ]));
        }

        $excel->close();
    }
}
