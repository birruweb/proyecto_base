<?php

namespace App\Filament\Resources\Usuarios\Tables;

use App\Filament\Actions\InfoRegistroAction;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsuariosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): ?string => $record->email),
                TextColumn::make('usuario')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rol.nombre')
                    ->label('Rol')
                    ->badge(),
                IconColumn::make('activo')
                    ->boolean(),
                TextColumn::make('ultimo_acceso')
                    ->label('Último acceso')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Nunca')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('rol')
                    ->relationship('rol', 'nombre'),
                TernaryFilter::make('activo'),
            ], layout: FiltersLayout::AboveContent)
            // Filtra al cambiar cada opción, sin botón de aplicar.
            ->deferFilters(false)
            ->recordActions([
                // authorizationTooltip: en vez de ocultar el botón, explica por qué no se puede.
                EditAction::make()->authorizationTooltip(),
                DeleteAction::make()->authorizationTooltip(),
                InfoRegistroAction::make(),
            ]);
    }
}
