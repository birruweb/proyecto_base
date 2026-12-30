<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Components\Component;

/**
 * "Mi perfil": nombre, correo y contraseña. El correo es opcional porque se entra con usuario.
 */
class EditarPerfil extends EditProfile
{
    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()->required(false);
    }
}
