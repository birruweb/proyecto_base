<?php

namespace App\Enums;

/**
 * Módulos del sistema que se controlan con permisos.
 * Al crear un módulo nuevo, agrega aquí su caso y aparece solo en la pantalla de Roles.
 */
enum Modulo: string
{
    // ejemplo:inicio
    case Productos = 'productos';
    // ejemplo:fin
    case Usuarios = 'usuarios';
    case Roles = 'roles';

    public function etiqueta(): string
    {
        return match ($this) {
            // ejemplo:inicio
            self::Productos => 'Productos',
            // ejemplo:fin
            self::Usuarios => 'Usuarios',
            self::Roles => 'Roles y permisos',
        };
    }
}
