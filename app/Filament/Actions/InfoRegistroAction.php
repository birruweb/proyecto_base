<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Botón "!" que muestra quién creó y modificó un registro, y cuándo.
 * El modelo debe usar el trait RegistraAutor.
 */
class InfoRegistroAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'info';
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Se consulta al abrir la ventana, no por cada fila de la tabla.
        $this
            // Sin tooltip(): al cerrar la ventana el foco vuelve al botón y se quedaba visible.
            // La etiqueta ya aparece al pasar el mouse.
            ->label('Información del registro')
            ->icon(Heroicon::OutlinedExclamationCircle)
            ->iconButton()
            ->color('gray')
            ->modalWidth(Width::Large)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar')
            ->schema([
                Section::make('Creación')
                    ->columns(2)
                    ->components([
                        TextEntry::make('creado_por')
                            ->label('Usuario')
                            ->state(fn (Model $record): ?string => $record->creador()->value('name'))
                            ->placeholder('Sin registro'),
                        TextEntry::make('created_at')
                            ->label('Fecha y hora')
                            ->dateTime('d/m/Y H:i:s')
                            ->placeholder('Sin registro'),
                    ]),
                Section::make('Última modificación')
                    ->columns(2)
                    ->components([
                        TextEntry::make('modificado_por')
                            ->label('Usuario')
                            ->state(fn (Model $record): ?string => $record->modificador()->value('name'))
                            ->placeholder(fn (Model $record): string => self::fueModificado($record) ? 'Sin registro' : 'Sin cambios'),
                        TextEntry::make('updated_at')
                            ->label('Fecha y hora')
                            ->state(fn (Model $record) => self::fueModificado($record) ? $record->updated_at : null)
                            ->dateTime('d/m/Y H:i:s')
                            ->placeholder('Sin cambios'),
                    ]),
            ]);
    }

    private static function fueModificado(Model $registro): bool
    {
        return $registro->modificado_por !== null
            || $registro->updated_at?->notEqualTo($registro->created_at);
    }
}
