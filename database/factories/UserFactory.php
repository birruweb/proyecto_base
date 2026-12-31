<?php

namespace Database\Factories;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'usuario' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'Password123',
            'rol_id' => fn () => Rol::create(['nombre' => Str::random(12)])->id,
            'activo' => true,
            'debe_cambiar_password' => false,
        ];
    }

    public function superadmin(): static
    {
        return $this->state(fn () => ['rol_id' => function () {
            $rol = Rol::firstWhere('es_superadmin', true)
                ?? (new Rol(['nombre' => 'Superadmin']))->forceFill(['es_superadmin' => true]);
            $rol->save();

            return $rol->id;
        }]);
    }

    /**
     * Ejemplo: User::factory()->con(['productos' => ['ver', 'editar']])->create()
     *
     * @param  array<string, array<string>>  $permisos
     */
    public function con(array $permisos): static
    {
        return $this->state(fn () => [
            'rol_id' => fn () => Rol::create(['nombre' => Str::random(12), 'permisos' => $permisos])->id,
        ]);
    }
}
