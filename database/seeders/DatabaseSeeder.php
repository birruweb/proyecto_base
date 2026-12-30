<?php

namespace Database\Seeders;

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
        $admin = Rol::firstWhere('es_superadmin', true)
            ?? tap(new Rol(['nombre' => 'Administrador', 'descripcion' => 'Acceso total al sistema']))
                ->forceFill(['es_superadmin' => true]);
        $admin->save();

        if (! $admin->usuarios()->exists()) {
            User::create([
                'name' => 'Administrador',
                'usuario' => config('base.admin.usuario'),
                'password' => $this->passwordInicial(),
                'rol_id' => $admin->id,
            ]);
        }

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
