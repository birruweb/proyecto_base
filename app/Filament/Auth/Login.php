<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as LoginFilament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Login de Filament, pero con nombre de usuario en vez de correo.
 */
class Login extends LoginFilament
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('usuario')
            ->label('Usuario')
            ->required()
            ->string()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'usuario' => $data['usuario'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.usuario' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
