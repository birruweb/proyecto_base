<?php

namespace App\Filament\Widgets;

use App\Models\Producto;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ProductosPorAgotarse extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()->can('viewAny', Producto::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Productos por agotarse')
            ->query(Producto::stockBajo())
            ->defaultSort('stock')
            ->paginated([5])
            ->emptyStateHeading('Todo en orden')
            ->emptyStateDescription('Ningún producto tiene stock bajo.')
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('stock')->badge()->color('danger'),
                TextColumn::make('precio')->money('MXN', locale: 'es_MX'),
            ]);
    }
}
