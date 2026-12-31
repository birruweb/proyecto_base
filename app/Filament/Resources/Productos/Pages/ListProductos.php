<?php

namespace App\Filament\Resources\Productos\Pages;

use App\Filament\Actions\ExportarExcelAction;
use App\Filament\Resources\Productos\ProductoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

// ManageRecords = crear y editar en un modal, sin salir de la tabla.
class ListProductos extends ManageRecords
{
    protected static string $resource = ProductoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportarExcelAction::make()
                ->columnas([
                    'Nombre' => 'nombre',
                    'Descripción' => 'descripcion',
                    'Precio' => 'precio',
                    'Stock' => 'stock',
                    'Activo' => 'activo',
                    'Actualizado' => 'updated_at',
                ])
                ->moneda(['Precio'])
                ->anchos(['Nombre' => 35, 'Descripción' => 50, 'Precio' => 14, 'Stock' => 14, 'Activo' => 14, 'Actualizado' => 18]),
            CreateAction::make(),
        ];
    }
}
