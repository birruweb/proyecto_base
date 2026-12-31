<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Filament\Actions\InfoRegistroAction;
use App\Models\Rol;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->columns([
                TextColumn::make('nombre')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Rol $record): ?string => $record->descripcion),
                TextColumn::make('usuarios_count')
                    ->label('Usuarios')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()->authorizationTooltip(),
                DeleteAction::make()->authorizationTooltip(),
                InfoRegistroAction::make(),
            ]);
    }
}
