<?php

namespace App\Policies;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy base: traduce los permisos del rol a lo que pregunta Filament.
 * Cada módulo hereda de aquí y solo indica su nombre. Si necesita una regla
 * propia, sobrescribe el método (ver UserPolicy).
 */
abstract class ModuloPolicy
{
    abstract protected function modulo(): Modulo;

    public function viewAny(User $user): bool
    {
        return $user->puede($this->modulo(), Accion::Ver);
    }

    public function view(User $user, Model $registro): bool
    {
        return $user->puede($this->modulo(), Accion::Ver);
    }

    public function create(User $user): bool
    {
        return $user->puede($this->modulo(), Accion::Crear);
    }

    public function update(User $user, Model $registro): bool|Response
    {
        return $user->puede($this->modulo(), Accion::Editar);
    }

    public function delete(User $user, Model $registro): bool|Response
    {
        return $user->puede($this->modulo(), Accion::Eliminar);
    }

    public function deleteAny(User $user): bool
    {
        return $user->puede($this->modulo(), Accion::Eliminar);
    }
}
