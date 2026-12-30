<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\Accion;
use App\Enums\Modulo;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RolForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Datos del rol')
                    ->columns(2)
                    ->components([
                        TextInput::make('nombre')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        TextInput::make('descripcion')
                            ->label('Descripción')
                            ->maxLength(255),
                    ]),
                Section::make('Permisos')
                    ->description('Sin "Ver", el módulo no aparece en el menú aunque marques lo demás.')
                    ->components(self::permisos()),
            ]);
    }

    /**
     * Una fila de casillas por cada módulo del enum Modulo.
     *
     * @return array<CheckboxList>
     */
    private static function permisos(): array
    {
        $opciones = collect(Accion::cases())
            ->mapWithKeys(fn (Accion $accion): array => [$accion->value => $accion->getLabel()])
            ->all();

        return array_map(
            fn (Modulo $modulo): CheckboxList => CheckboxList::make("permisos.{$modulo->value}")
                ->label($modulo->etiqueta())
                ->options($opciones)
                ->columns(['default' => 2, 'sm' => 4])
                ->bulkToggleable(),
            Modulo::cases(),
        );
    }
}
