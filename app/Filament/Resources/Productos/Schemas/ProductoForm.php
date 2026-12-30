<?php

namespace App\Filament\Resources\Productos\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nombre')
                    ->required()
                    ->maxLength(150)
                    ->columnSpanFull(),
                Textarea::make('descripcion')
                    ->label('Descripción')
                    ->maxLength(2000)
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('precio')
                    ->required()
                    ->numeric()
                    ->prefix('$')
                    ->minValue(0)
                    ->maxValue(99999999.99)
                    ->step(0.01)
                    ->rule('decimal:0,2'),
                TextInput::make('stock')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(1000000)
                    ->default(0),
                Toggle::make('activo')
                    ->default(true),
            ]);
    }
}
