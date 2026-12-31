<?php

namespace Database\Seeders;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Se puede correr varias veces: solo crea lo que falta.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superadmin = Rol::firstWhere('es_superadmin', true)
            ?? tap(new Rol(['nombre' => 'Superadmin', 'descripcion' => 'Acceso total al sistema']))
                ->forceFill(['es_superadmin' => true]);
        $superadmin->save();

        // Todos los módulos, sin eliminar. Los roles solo los ve: si pudiera crearlos,
        // haría uno con más permisos que el suyo.
        Rol::firstOrCreate(
            ['nombre' => 'Administrador'],
            [
                'descripcion' => 'Todos los módulos, sin eliminar ni cambiar roles',
                'permisos' => collect(Modulo::cases())
                    ->mapWithKeys(fn (Modulo $modulo): array => [
                        $modulo->value => $modulo === Modulo::Roles
                            ? [Accion::Ver->value]
                            : [Accion::Ver->value, Accion::Crear->value, Accion::Editar->value],
                    ])
                    ->all(),
            ],
        );

        if (! $superadmin->usuarios()->exists()) {
            User::create([
                'name' => 'Superadmin',
                'usuario' => config('base.admin.usuario'),
                'password' => $this->passwordInicial(),
                'rol_id' => $superadmin->id,
            ]);
        }

        // ejemplo:inicio
        // Datos de ejemplo: solo fuera de producción.
        if (! app()->isProduction()) {
            Rol::firstOrCreate(
                ['nombre' => 'Consulta'],
                ['descripcion' => 'Solo puede ver productos', 'permisos' => ['productos' => ['ver']]],
            );

            foreach ([
                ['Teclado mecánico', 'Switches rojos, distribución en español', 1299.00, 15],
                ['Mouse inalámbrico', 'Receptor USB, 1600 DPI', 349.50, 40],
                ['Monitor 24"', 'Full HD, 75 Hz, HDMI y VGA', 2899.00, 6],
            ] as [$nombre, $descripcion, $precio, $stock]) {
                Producto::firstOrCreate(['nombre' => $nombre], compact('descripcion', 'precio', 'stock'));
            }
        }
        // ejemplo:fin
    }

    private function passwordInicial(): string
    {
        $password = (string) config('base.admin.password');

        if ($password === '' || (app()->isProduction() && $password === 'Admin123!')) {
            throw new RuntimeException('Define una ADMIN_PASSWORD propia en el .env antes de correr los seeders.');
        }

        return $password;
    }
}
