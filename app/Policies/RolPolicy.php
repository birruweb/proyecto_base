<?php

namespace App\Policies;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class RolPolicy extends ModuloPolicy
{
    protected function modulo(): Modulo
    {
        return Modulo::Roles;
    }

    public function update(User $user, Model $registro): bool|Response
    {
        if (! $user->puede(Modulo::Roles, Accion::Editar)) {
            return false;
        }

        if ($registro->es_superadmin) {
            return Response::deny('El rol de administrador siempre tiene acceso total.');
        }

        // Evita que alguien se dé más permisos a sí mismo.
        return $user->rol_id === $registro->getKey()
            ? Response::deny('No puedes cambiar los permisos de tu propio rol.')
            : true;
    }

    public function delete(User $user, Model $registro): bool|Response
    {
        if (! $user->puede(Modulo::Roles, Accion::Eliminar)) {
            return false;
        }

        if ($registro->es_superadmin) {
            return Response::deny('El rol de administrador no se puede eliminar.');
        }

        return ($registro->usuarios_count ?? $registro->usuarios()->count()) > 0
            ? Response::deny('Hay usuarios con este rol. Cámbialos de rol primero.')
            : true;
    }
}
