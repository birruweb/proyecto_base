<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Lo que se puede hacer en cada módulo.
 */
enum Accion: string implements HasLabel
{
    case Ver = 'ver';
    case Crear = 'crear';
    case Editar = 'editar';
    case Eliminar = 'eliminar';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
