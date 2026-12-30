<?php

namespace App\Enums;

/**
 * Módulos del sistema que se controlan con permisos.
 * Al crear un módulo nuevo, agrega aquí su caso y aparece solo en la pantalla de Roles.
 */
enum Modulo: string
{
    case Productos = 'productos';
    case Usuarios = 'usuarios';
    case Roles = 'roles';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Productos => 'Productos',
            self::Usuarios => 'Usuarios',
            self::Roles => 'Roles y permisos',
        };
    }
}
