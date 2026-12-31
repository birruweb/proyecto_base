<?php

namespace Tests\Feature;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Filament\Actions\ExportarExcelAction;
use App\Filament\Actions\FormatoExcel;
use App\Filament\Actions\InfoRegistroAction;
use App\Filament\Auth\EditarPerfil;
use App\Filament\Auth\Login;
use App\Filament\Resources\Productos\Pages\ListProductos;
use App\Filament\Resources\Roles\Pages\CreateRol;
use App\Filament\Resources\Roles\Pages\EditRol;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;
use ZipArchive;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private function entrar(User $usuario): User
    {
        $this->actingAs($usuario);

        return $usuario;
    }

    private function enFila(string $accion, $registro): TestAction
    {
        return TestAction::make($accion)->table($registro);
    }

    /** Contenido de la primera hoja de un Excel descargado. */
    private function hojaDeExcel(array $descarga): string
    {
        $archivo = tempnam(sys_get_temp_dir(), 'xlsx');

        file_put_contents($archivo, base64_decode($descarga['content']));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($archivo));
        $hoja = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($archivo);

        return $hoja;
    }

    // ---------- Acceso ----------

    public function test_sin_sesion_manda_al_login(): void
    {
        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Usuario');
    }

    public function test_el_admin_del_seeder_puede_entrar(): void
    {
        config(['base.admin' => ['usuario' => 'admin', 'password' => 'Admin123!']]);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // dos veces: no debe duplicar

        Livewire::test(Login::class)
            ->fillForm(['usuario' => 'admin', 'password' => 'Admin123!'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticated();
        $this->assertNotNull(User::sole()->ultimo_acceso);
        $this->assertSame(3, Producto::count());

        // La contraseña de ejemplo es temporal: primero hay que cambiarla.
        $this->get('/admin')->assertRedirect('/admin/profile');
        auth()->user()->update(['password' => 'Propia2026']);
        session()->flush(); // la sesión de prueba guarda la contraseña anterior
        $this->entrar(User::sole());

        foreach (['', '/productos', '/usuarios', '/roles', '/roles/crear', '/profile'] as $ruta) {
            $this->get('/admin'.$ruta)->assertOk();
        }
    }

    public function test_rechaza_password_incorrecta_y_usuario_inactivo(): void
    {
        User::factory()->create(['usuario' => 'ana']);
        User::factory()->create(['usuario' => 'beto', 'activo' => false]);

        Livewire::test(Login::class)
            ->fillForm(['usuario' => 'ana', 'password' => 'incorrecta'])
            ->call('authenticate')->assertHasFormErrors(['usuario']);
        Livewire::test(Login::class)
            ->fillForm(['usuario' => 'beto', 'password' => 'Password123'])
            ->call('authenticate')->assertHasFormErrors(['usuario']);

        $this->assertGuest();
    }

    public function test_desactivar_a_alguien_le_quita_el_acceso_de_inmediato(): void
    {
        $usuario = $this->entrar(User::factory()->create());
        $this->get('/admin')->assertOk();

        $usuario->update(['activo' => false]);
        $this->get('/admin')->assertForbidden();
    }

    // ---------- Permisos ----------

    public function test_cada_rol_ve_solo_sus_modulos(): void
    {
        $this->entrar(User::factory()->con(['productos' => ['ver']])->create());

        $this->get('/admin')->assertOk()->assertSee('Productos')->assertDontSee('Roles y permisos');
        $this->get('/admin/productos')->assertOk();
        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_solo_ver_no_deja_crear_editar_ni_eliminar(): void
    {
        $producto = Producto::create(['nombre' => 'Cable', 'precio' => 10, 'stock' => 5]);
        $this->entrar(User::factory()->con(['productos' => ['ver']])->create());

        Livewire::test(ListProductos::class)
            ->assertCanSeeTableRecords([$producto])
            ->assertActionHidden(CreateAction::class)
            ->assertActionHidden($this->enFila(EditAction::getDefaultName(), $producto))
            ->assertActionHidden($this->enFila(DeleteAction::getDefaultName(), $producto));
    }

    public function test_sin_ver_los_demas_permisos_no_sirven(): void
    {
        $this->entrar(User::factory()->con(['productos' => ['crear', 'editar']])->create());

        $this->get('/admin/productos')->assertForbidden();
    }

    // ---------- Productos ----------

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

    public function test_los_filtros_van_arriba_y_al_instante_salvo_excepcion(): void
    {
        $this->entrar(User::factory()->superadmin()->create());

        foreach ([ListProductos::class, ListUsuarios::class] as $pagina) {
            $tabla = Livewire::test($pagina)->instance()->getTable();
            $this->assertSame(FiltersLayout::AboveContent, $tabla->getFiltersLayout());
            $this->assertFalse($tabla->hasDeferredFilters());
        }

        // Lo que indique una tabla le gana a la configuración general.
        $excepcion = new class extends ListProductos
        {
            public function table(Table $table): Table
            {
                return parent::table($table)->filtersLayout(FiltersLayout::Dropdown)->deferFilters();
            }
        };
        $tabla = Livewire::test($excepcion::class)->instance()->getTable();
        $this->assertSame(FiltersLayout::Dropdown, $tabla->getFiltersLayout());
        $this->assertTrue($tabla->hasDeferredFilters());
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

    public function test_el_boton_de_excel_se_adapta_a_cada_modulo(): void
    {
        $admin = $this->entrar(User::factory()->superadmin()->create());

        // Otro módulo, con una relación, una función y otro nombre de archivo.
        $usuarios = new class extends ListUsuarios
        {
            protected function getHeaderActions(): array
            {
                return [
                    ExportarExcelAction::make()
                        ->label('Descargar lista')
                        ->archivo('personal')
                        ->columnas([
                            'Rol' => 'rol.nombre',
                            'Saludo' => fn (User $usuario): string => "Hola {$usuario->usuario}",
                        ]),
                    ExportarExcelAction::make('reporte')->formato(ReporteDePrueba::class),
                ];
            }
        };

        $pagina = Livewire::test($usuarios::class)->assertSee('Descargar lista');

        $hoja = $this->hojaDeExcel($pagina->callAction('exportar')
            ->assertFileDownloaded('personal-'.now()->format('Y-m-d').'.xlsx')->effects['download']);
        $this->assertStringContainsString('<t>Superadmin</t>', $hoja);
        $this->assertStringContainsString("<t>Hola {$admin->usuario}</t>", $hoja);

        // Formato propio: la clase escribe todo el contenido.
        $hoja = $this->hojaDeExcel($pagina->callAction('reporte')
            ->assertFileDownloaded('usuarios-'.now()->format('Y-m-d').'.xlsx')->effects['download']);
        $this->assertStringContainsString('<t>Total de registros</t>', $hoja);
        $this->assertStringContainsString('<v>1</v>', $hoja);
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

    // ---------- Usuarios ----------

    public function test_crear_usuario_cifra_la_password_y_editar_sin_password_la_conserva(): void
    {
        $this->entrar(User::factory()->superadmin()->create());
        $rol = Rol::create(['nombre' => 'Ventas']);

        Livewire::test(ListUsuarios::class)
            ->callAction(CreateAction::class, ['name' => 'Ana', 'usuario' => 'ana', 'rol_id' => $rol->id, 'password' => 'corta'])
            ->assertHasFormErrors(['password']);
        Livewire::test(ListUsuarios::class)
            ->callAction(CreateAction::class, ['name' => 'Ana', 'usuario' => 'ana', 'rol_id' => $rol->id, 'password' => 'Segura2026'])
            ->assertHasNoFormErrors();

        $ana = User::firstWhere('usuario', 'ana');
        $this->assertTrue(Hash::check('Segura2026', $ana->password));

        Livewire::test(ListUsuarios::class)
            ->callAction($this->enFila('edit', $ana), ['name' => 'Ana López', 'password' => ''])
            ->assertHasNoFormErrors();
        $this->assertSame('Ana López', $ana->refresh()->name);
        $this->assertTrue(Hash::check('Segura2026', $ana->password));
    }

    public function test_el_usuario_puede_llevar_puntos(): void
    {
        $this->entrar(User::factory()->superadmin()->create());
        $datos = ['name' => 'Alan', 'rol_id' => Rol::create(['nombre' => 'Ventas'])->id, 'password' => 'Segura2026'];

        foreach (['alan birrueta', '.alan', 'alan.', 'alan..birrueta', 'alan@birrueta'] as $invalido) {
            Livewire::test(ListUsuarios::class)
                ->callAction(CreateAction::class, [...$datos, 'usuario' => $invalido])
                ->assertHasFormErrors(['usuario' => 'regex']);
        }

        Livewire::test(ListUsuarios::class)
            ->callAction(CreateAction::class, [...$datos, 'usuario' => 'alan.birrueta'])
            ->assertHasNoFormErrors();

        auth()->logout();
        Livewire::test(Login::class)
            ->fillForm(['usuario' => 'alan.birrueta', 'password' => 'Segura2026'])
            ->call('authenticate')->assertHasNoFormErrors();
        $this->assertSame('alan.birrueta', auth()->user()->usuario);
    }

    public function test_nadie_puede_eliminarse_desactivarse_ni_cambiarse_el_rol(): void
    {
        $admin = $this->entrar(User::factory()->superadmin()->create());
        $otro = Rol::create(['nombre' => 'Ventas']);

        $this->assertTrue($admin->cannot('delete', $admin));

        Livewire::test(ListUsuarios::class)
            ->callAction($this->enFila('edit', $admin), ['activo' => false, 'rol_id' => $otro->id]);

        $admin->refresh();
        $this->assertTrue($admin->activo);
        $this->assertNotSame($otro->id, $admin->rol_id);
    }

    public function test_quien_no_es_admin_no_puede_tocar_ni_nombrar_admins(): void
    {
        $admin = User::factory()->superadmin()->create();
        $todo = ['ver', 'crear', 'editar', 'eliminar'];
        $jefe = $this->entrar(User::factory()->con(['usuarios' => $todo, 'roles' => $todo])->create());

        $this->assertTrue($jefe->cannot('update', $admin));
        $this->assertTrue($jefe->cannot('delete', $admin));

        Livewire::test(ListUsuarios::class)
            ->callAction(CreateAction::class, [
                'name' => 'Infiltrado', 'usuario' => 'infiltrado', 'password' => 'Segura2026', 'rol_id' => $admin->rol_id,
            ])
            ->assertHasFormErrors(['rol_id']);
        $this->assertDatabaseMissing('users', ['usuario' => 'infiltrado']);
    }

    // ---------- Roles ----------

    public function test_crear_y_editar_rol_guarda_los_permisos(): void
    {
        $this->entrar(User::factory()->superadmin()->create());

        Livewire::test(CreateRol::class)
            ->fillForm(['nombre' => 'Almacén', 'permisos' => ['productos' => ['ver', 'editar']]])
            ->call('create')->assertHasNoFormErrors();

        $rol = Rol::firstWhere('nombre', 'Almacén');
        $this->assertSame(['ver', 'editar'], $rol->permisos['productos']);

        Livewire::test(EditRol::class, ['record' => $rol->id])
            ->assertFormSet(['permisos.productos' => ['ver', 'editar']])
            ->fillForm(['permisos' => ['productos' => ['ver']]])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['ver'], $rol->refresh()->permisos['productos']);

        // Un permiso inventado no pasa la validación.
        Livewire::test(EditRol::class, ['record' => $rol->id])
            ->fillForm(['permisos' => ['productos' => ['hackear']]])
            ->call('save')->assertHasFormErrors();
    }

    public function test_el_seeder_crea_superadmin_y_administrador_sin_eliminar(): void
    {
        config(['base.admin' => ['usuario' => 'admin', 'password' => 'Admin123!']]);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('Superadmin', User::sole()->rol->nombre);

        $rol = Rol::firstWhere('nombre', 'Administrador');
        $this->assertFalse($rol->es_superadmin);

        foreach (Modulo::cases() as $modulo) {
            $this->assertTrue($rol->permite($modulo, Accion::Ver));
            // Los roles solo los ve; así no puede crear uno con más permisos.
            $this->assertSame($modulo !== Modulo::Roles, $rol->permite($modulo, Accion::Crear));
            $this->assertSame($modulo !== Modulo::Roles, $rol->permite($modulo, Accion::Editar));
            $this->assertFalse($rol->permite($modulo, Accion::Eliminar));
        }
    }

    public function test_roles_protegidos(): void
    {
        $admin = $this->entrar(User::factory()->superadmin()->create());
        $conUsuarios = User::factory()->create()->rol;
        $libre = Rol::create(['nombre' => 'Libre']);

        $this->assertTrue($admin->cannot('update', $admin->rol));
        $this->assertTrue($admin->cannot('delete', $admin->rol));
        $this->assertTrue($admin->cannot('delete', $conUsuarios));
        $this->assertTrue($admin->can('delete', $libre));
        $this->get("/admin/roles/{$admin->rol_id}/editar")->assertForbidden();

        Livewire::test(ListRoles::class)->callAction($this->enFila('delete', $libre));
        $this->assertModelMissing($libre);

        $jefe = User::factory()->con(['roles' => ['ver', 'editar']])->create();
        $this->assertTrue($jefe->cannot('update', $jefe->rol));
    }

    public function test_info_en_usuarios_y_roles(): void
    {
        $admin = $this->entrar(User::factory()->superadmin()->create(['name' => 'Ana Admin']));
        $rol = Rol::create(['nombre' => 'Ventas']);
        $beto = User::factory()->create(['rol_id' => $rol->id]);

        foreach ([[ListRoles::class, $rol], [ListUsuarios::class, $beto]] as [$pagina, $registro]) {
            Livewire::test($pagina)
                ->mountAction($this->enFila(InfoRegistroAction::getDefaultName(), $registro))
                ->assertMountedActionModalSee(['Ana Admin', 'Sin cambios']);

            $this->travel(1)->hours();
            $registro->update(['nombre' => 'Ventas 2', 'name' => 'Beto']);
            $this->assertSame($admin->id, $registro->refresh()->modificado_por);

            Livewire::test($pagina)
                ->mountAction($this->enFila(InfoRegistroAction::getDefaultName(), $registro))
                ->assertMountedActionModalDontSee('Sin cambios');
        }
    }

    public function test_entrar_y_salir_no_cuenta_como_modificar_la_cuenta(): void
    {
        $usuario = User::factory()->create(['usuario' => 'ana']);
        $antes = $usuario->refresh()->updated_at;
        $this->travel(1)->hours();

        Livewire::test(Login::class)
            ->fillForm(['usuario' => 'ana', 'password' => 'Password123', 'remember' => true])
            ->call('authenticate')->assertHasNoFormErrors();
        $this->assertNotNull($usuario->refresh()->remember_token);
        auth()->logout();

        $usuario->refresh();
        $this->assertNotNull($usuario->ultimo_acceso);
        $this->assertNull($usuario->modificado_por);
        $this->assertTrue($antes->equalTo($usuario->updated_at));
    }

    // ---------- Perfil ----------

    public function test_una_password_puesta_por_otro_se_cambia_al_entrar(): void
    {
        $jefe = $this->entrar(User::factory()->superadmin()->create());
        $datos = ['name' => 'Ana', 'usuario' => 'ana', 'rol_id' => $jefe->rol_id, 'password' => 'Temporal123'];
        Livewire::test(ListUsuarios::class)->callAction(CreateAction::class, $datos)->assertHasNoFormErrors();
        $ana = User::firstWhere('usuario', 'ana');
        $this->assertTrue($ana->debe_cambiar_password);

        $this->entrar($ana);
        foreach (['', '/productos', '/usuarios', '/roles'] as $ruta) {
            $this->get('/admin'.$ruta)->assertRedirect('/admin/profile');
        }
        $this->get('/admin/profile')->assertOk()->assertSee('Cambia tu contraseña');

        $perfil = Livewire::test(EditarPerfil::class);
        $perfil->call('save')->assertHasFormErrors(['password', 'passwordConfirmation', 'currentPassword']);
        $perfil->fillForm(['password' => 'Temporal123', 'passwordConfirmation' => 'Temporal123', 'currentPassword' => 'Temporal123'])
            ->call('save')->assertHasFormErrors(['password']);
        $this->assertTrue($ana->refresh()->debe_cambiar_password);
        $perfil->fillForm(['password' => 'Mia2026xx', 'passwordConfirmation' => 'Mia2026xx', 'currentPassword' => 'Temporal123'])
            ->call('save')->assertHasNoFormErrors()->assertRedirect('/admin');

        $this->assertFalse($ana->refresh()->debe_cambiar_password);
        $this->assertSame('Ana', $ana->name);
        session()->flush(); // la sesión de prueba guarda la contraseña anterior
        $this->entrar($ana);
        $this->get('/admin/productos')->assertOk();

        // Editar otros datos no la vuelve temporal; ponerle otra contraseña sí.
        $this->entrar($jefe);
        Livewire::test(ListUsuarios::class)->callAction($this->enFila('edit', $ana), ['name' => 'Ana López']);
        $this->assertFalse($ana->refresh()->debe_cambiar_password);
        Livewire::test(ListUsuarios::class)->callAction($this->enFila('edit', $ana), ['password' => 'Otra12345']);
        $this->assertTrue($ana->refresh()->debe_cambiar_password);

        // Se puede apagar desde el .env.
        config(['base.cambiar_password_temporal' => false]);
        session()->flush();
        $this->entrar($ana);
        $this->get('/admin/productos')->assertOk();
    }

    public function test_cambiar_mi_password_pide_la_actual(): void
    {
        $usuario = $this->entrar(User::factory()->create(['email' => null]));
        $nueva = ['password' => 'Nueva2026', 'passwordConfirmation' => 'Nueva2026'];

        Livewire::test(EditarPerfil::class)
            ->fillForm([...$nueva, 'currentPassword' => 'mal'])
            ->call('save')->assertHasFormErrors(['currentPassword']);
        Livewire::test(EditarPerfil::class)
            ->fillForm([...$nueva, 'currentPassword' => 'Password123'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('Nueva2026', $usuario->refresh()->password));
    }
}

class ReporteDePrueba implements FormatoExcel
{
    public function escribir(Writer $excel, Builder $query): void
    {
        $excel->addRow(Row::fromValues(['Total de registros', $query->count()]));
    }
}
