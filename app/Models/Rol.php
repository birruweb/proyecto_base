<?php

namespace App\Models;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\Concerns\RegistraAutor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// es_superadmin no es "fillable" a propósito: solo se asigna desde el seeder.
#[Table('roles')]
#[Fillable(['nombre', 'descripcion', 'permisos'])]
class Rol extends Model
{
    use RegistraAutor;

    protected $attributes = [
        'es_superadmin' => false,
        'permisos' => '{}',
    ];

    protected function casts(): array
    {
        return [
            'es_superadmin' => 'boolean',
            'permisos' => 'array', // {"productos": ["ver", "crear"], ...}
        ];
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permite(Modulo $modulo, Accion $accion): bool
    {
        if ($this->es_superadmin) {
            return true;
        }

        $acciones = $this->permisos[$modulo->value] ?? [];

        // Sin "ver" no hay acceso al módulo, aunque tenga marcadas otras acciones.
        return in_array(Accion::Ver->value, $acciones, true)
            && in_array($accion->value, $acciones, true);
    }
}
