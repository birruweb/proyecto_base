<?php

namespace App\Filament\Resources\Productos\Pages;

use App\Filament\Resources\Productos\Exports\ProductosExcel;
use App\Filament\Resources\Productos\ProductoResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

// ManageRecords = crear y editar en un modal, sin salir de la tabla.
class ListProductos extends ManageRecords
{
    protected static string $resource = ProductoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Exporta lo que se ve en la tabla: respeta búsqueda, filtros y orden.
            Action::make('exportar')
                ->label('Exportar a Excel')
                ->icon(asset('img/excel.svg'))
                ->color('gray')
                ->action(fn (): StreamedResponse => ProductosExcel::descargar($this->getTableQueryForExport())),
            CreateAction::make(),
        ];
    }
}
