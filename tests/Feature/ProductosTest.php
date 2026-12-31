<?php

namespace Tests\Feature;

use App\Filament\Actions\InfoRegistroAction;
use App\Filament\Resources\Productos\Pages\ListProductos;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\CreateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pruebas del módulo de ejemplo. "php artisan base:quitar-productos" las borra junto con él.
 */
class ProductosTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seeder_crea_productos_de_ejemplo_sin_duplicar(): void
    {
        config(['base.admin' => ['usuario' => 'admin', 'password' => 'Admin123!']]);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(3, Producto::count());

        // El rol Consulta solo ve productos.
        $this->entrar(User::factory()->create(['rol_id' => Rol::firstWhere('nombre', 'Consulta')->id]));
        $this->get('/admin')->assertOk()->assertSee('Productos')->assertDontSee('Usuarios');
        $this->get('/admin/productos')->assertOk();
        $this->get('/admin/usuarios')->assertForbidden();
    }

    public function test_crud_de_productos(): void
    {
        $this->entrar(User::factory()->con(['productos' => ['ver', 'crear', 'editar', 'eliminar']])->create());

        Livewire::test(ListProductos::class)
            ->callAction(CreateAction::class, ['nombre' => '', 'precio' => -1, 'stock' => 1.5])
            ->assertHasFormErrors(['nombre' => 'required', 'precio' => 'min', 'stock' => 'integer']);

        Livewire::test(ListProductos::class)
            ->callAction(CreateAction::class, ['nombre' => 'Cable HDMI', 'precio' => 120.5, 'stock' => 8])
            ->assertHasNoFormErrors();

        $producto = Producto::sole();
        $this->assertSame('120.50', $producto->precio);
        $this->assertTrue($producto->activo);

        Livewire::test(ListProductos::class)
            ->callAction($this->enFila('edit', $producto), ['stock' => 50])
            ->assertHasNoFormErrors();
        $this->assertSame(50, $producto->refresh()->stock);

        Livewire::test(ListProductos::class)->callAction($this->enFila('delete', $producto));
        $this->assertModelMissing($producto);
    }

    public function test_exportar_productos_a_excel_respeta_los_filtros(): void
    {
        Producto::create(['nombre' => '=1+1', 'precio' => 120.5, 'stock' => 5]);
        Producto::create(['nombre' => 'Monitor', 'precio' => 10, 'stock' => 500]);
        $this->entrar(User::factory()->con(['productos' => ['ver']])->create());

        $descarga = Livewire::test(ListProductos::class)
            ->filterTable('stock_bajo')
            ->callAction('exportar')
            ->assertFileDownloaded('productos-'.now()->format('Y-m-d').'.xlsx')
            ->effects['download'];

        $hoja = $this->hojaDeExcel($descarga);

        $this->assertStringContainsString('Descripción', $hoja);
        $this->assertStringContainsString('<v>120.5</v>', $hoja);
        $this->assertStringNotContainsString('Monitor', $hoja);

        // Un texto con "=" se guarda como texto, no como fórmula.
        $this->assertStringContainsString('<t>=1+1</t>', $hoja);
        $this->assertStringNotContainsString('<f>', $hoja);
    }

    public function test_info_muestra_quien_creo_y_modifico_el_producto(): void
    {
        $permisos = ['productos' => ['ver', 'crear', 'editar']];
        $this->entrar(User::factory()->con($permisos)->create(['name' => 'Ana Creadora']));
        $producto = Producto::create(['nombre' => 'Cable', 'precio' => 10, 'stock' => 5]);

        Livewire::test(ListProductos::class)
            ->mountAction($this->enFila(InfoRegistroAction::getDefaultName(), $producto))
            ->assertMountedActionModalSee(['Ana Creadora', $producto->created_at->format('d/m/Y H:i:s'), 'Sin cambios']);

        $this->travel(1)->hours();
        $this->entrar(User::factory()->con($permisos)->create(['name' => 'Beto Editor']));
        Livewire::test(ListProductos::class)
            ->callAction($this->enFila('edit', $producto), ['stock' => 50])
            ->assertHasNoFormErrors();

        // Con varias filas también debe abrir, sin error de carga diferida.
        Producto::create(['nombre' => 'Mouse', 'precio' => 10, 'stock' => 5]);

        Livewire::test(ListProductos::class)
            ->mountAction($this->enFila(InfoRegistroAction::getDefaultName(), $producto))
            ->assertMountedActionModalSee(['Ana Creadora', 'Beto Editor', $producto->refresh()->updated_at->format('d/m/Y H:i:s')])
            ->assertMountedActionModalDontSee('Sin cambios');
    }
}
