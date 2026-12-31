<?php

namespace App\Filament\Resources\Productos\Tables;

use App\Filament\Actions\InfoRegistroAction;
use App\Models\Producto;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->columns([
                TextColumn::make('nombre')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Producto $record): string => str($record->descripcion)->limit(60)),
                TextColumn::make('precio')
                    ->money('MXN', locale: 'es_MX')
                    ->sortable(),
                TextColumn::make('stock')
                    ->numeric()
                    ->badge()
                    ->color(fn (int $state): string => $state <= Producto::STOCK_BAJO ? 'danger' : 'success')
                    ->sortable(),
                IconColumn::make('activo')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('activo'),
                Filter::make('stock_bajo')
                    ->label('Stock bajo')
                    ->query(fn (Builder $query): Builder => $query->stockBajo()),
            ], layout: FiltersLayout::AboveContent)
            // Filtra al cambiar cada opción, sin botón de aplicar.
            ->deferFilters(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                InfoRegistroAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
