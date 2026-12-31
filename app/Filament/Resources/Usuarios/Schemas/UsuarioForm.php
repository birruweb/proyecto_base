<?php

namespace App\Filament\Resources\Usuarios\Schemas;

use App\Models\Rol;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UsuarioForm
{
    public static function configure(Schema $schema): Schema
    {
        // Nadie puede quitarse el acceso ni cambiarse el rol a sí mismo.
        $esMiCuenta = fn (?User $record): bool => $record !== null && $record->is(auth()->user());

        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(100),
                TextInput::make('usuario')
                    ->required()
                    // Letras, números, guiones y puntos intermedios: alan.birrueta
                    ->regex('/^[\pL\pM\pN_-]+(\.[\pL\pM\pN_-]+)*$/uD')
                    ->validationMessages([
                        'regex' => 'Usa solo letras, números, guiones y puntos, sin espacios. El punto no puede ir al inicio, al final ni repetido.',
                    ])
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->autocomplete(false),
                TextInput::make('email')
                    ->label('Correo')
                    ->email()
                    ->maxLength(150)
                    ->unique(ignoreRecord: true),
                Select::make('rol_id')
                    ->label('Rol')
                    ->required()
                    // Solo un superadmin puede nombrar a otro. Filament valida en el
                    // servidor que el valor esté en esta lista.
                    ->options(fn (): array => Rol::query()
                        ->when(! auth()->user()->esSuperadmin(), fn ($query) => $query->where('es_superadmin', false))
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->native(false)
                    ->disabled($esMiCuenta),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::default())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    // Al editar, vacío significa "déjala como está".
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => match (true) {
                        $operation === 'edit' => 'Déjala vacía para no cambiarla.',
                        (bool) config('base.cambiar_password_temporal') => 'Es temporal: al entrar se le pedirá que la cambie.',
                        default => null,
                    })
                    ->columnSpanFull(),
                Toggle::make('activo')
                    ->default(true)
                    ->helperText('Si lo desactivas, no podrá entrar al sistema.')
                    ->disabled($esMiCuenta)
                    ->columnSpanFull(),
            ]);
    }
}
