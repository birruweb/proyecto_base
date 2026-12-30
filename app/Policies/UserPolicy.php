<?php

namespace App\Policies;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends ModuloPolicy
{
    protected function modulo(): Modulo
    {
        return Modulo::Usuarios;
    }

    public function update(User $user, Model $registro): bool|Response
    {
        if (! $user->puede(Modulo::Usuarios, Accion::Editar)) {
            return false;
        }

        // Solo un administrador puede tocar a otro administrador.
        return $registro->esSuperadmin() && ! $user->esSuperadmin()
            ? Response::deny('Solo un administrador puede editar esta cuenta.')
            : true;
    }

    public function delete(User $user, Model $registro): bool|Response
    {
        if (! $user->puede(Modulo::Usuarios, Accion::Eliminar)) {
            return false;
        }

        if ($user->is($registro)) {
            return Response::deny('No puedes eliminar tu propia cuenta.');
        }

        return $registro->esSuperadmin() && ! $user->esSuperadmin()
            ? Response::deny('Solo un administrador puede eliminar esta cuenta.')
            : true;
    }
}
