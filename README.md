# Proyecto Base con Filament

Base para sistemas administrativos: login con usuario, usuarios, roles con permisos por módulo y un CRUD de ejemplo.

**Usa:** Laravel 13 · Filament 5 · MariaDB · PHP 8.3 o superior. No necesitas Node ni npm.

## Instalación

Necesitas PHP 8.3+ con las extensiones `intl`, `zip`, `pdo_mysql` y `mbstring`, Composer y MariaDB.

1. Crea la base de datos:

   ```sql
   CREATE DATABASE base_filament CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. En la carpeta del proyecto:

   ```bash
   composer install
   php -r "copy('.env.example', '.env');"
   php artisan key:generate
   ```

3. Revisa `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env`. Ya viene con `root` sin contraseña.

4. Crea las tablas y arranca:

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

5. Abre http://localhost:8000 y entra con `admin` / `Admin123!`. Te pedirá cambiar la contraseña.

**XAMPP:** revisa tu versión con `php -v`; muchas instalaciones traen PHP 8.2 y no alcanza. Quita el `;` de `extension=intl` y `extension=zip` en `C:\xampp\php\php.ini`. Usa `php artisan serve`, no la carpeta `htdocs`.

**Herd:** pon el proyecto en su carpeta y ábrelo en `http://base-filament.test`. Cambia `APP_URL` en `.env` a esa dirección.

Guarda en Git el `composer.lock` que se crea al instalar, para que todos usen las mismas versiones.

## Empezar otro proyecto con esta base

Una sola vez: en GitHub, entra a **Settings** de este repositorio y marca **Template repository**.

Por cada proyecto nuevo:

1. En GitHub, pulsa **Use this template → Create a new repository** y clona el repositorio nuevo.
2. Crea su base de datos, con un nombre distinto:

   ```sql
   CREATE DATABASE mi_proyecto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Cambia `APP_NAME` y `DB_DATABASE` en `.env.example`. Hazlo **antes** de instalar; si no, usará la base de datos de este proyecto.
4. Instala y arranca:

   ```bash
   composer setup
   php artisan serve
   ```

<!-- ejemplo:inicio -->
5. Cuando ya no necesites Productos como ejemplo, haz commit de tus cambios y bórralo por completo:

   ```bash
   php artisan base:quitar-productos
   ```

   Al final pregunta si quieres recrear la base de datos, porque eso borra todos sus datos.
<!-- ejemplo:fin -->

Cada copia es independiente: los cambios que hagas después en esta base no le llegan. Para tener dos proyectos abiertos a la vez, inicia el segundo con `php artisan serve --port=8001`.

**Que vaya más rápido en local:** activa OPcache quitando el `;` de `zend_extension=opcache` en el `php.ini` que muestra `php --ini`, y reinicia el servidor.

## Dónde está cada cosa

| Carpeta | Qué hay |
|---|---|
| `app/Models` | Tablas y relaciones |
| `app/Enums/Modulo.php` | Lista de módulos con permisos |
| `app/Policies` | Quién puede hacer qué |
| `app/Filament/Resources` | Pantallas: formulario, tabla y páginas de cada módulo |
| `app/Filament/Actions` | Botones reutilizables: información del registro y Excel |
| `app/Filament/Widgets` | Tarjetas y tablas del escritorio |
| `app/Filament/Auth` | Login con usuario, perfil y avatar |
| `app/Providers/Filament/AdminPanelProvider.php` | Color, nombre y ajustes del panel |
| `database/migrations` | Estructura de la base de datos |

## Crear un módulo (ejemplo: Clientes)

**1. Modelo y migración**

```bash
php artisan make:model Cliente -m
```

En la migración:

```php
Schema::create('clientes', function (Blueprint $table) {
    $table->id();
    $table->string('nombre', 150);
    $table->string('rfc', 13)->nullable();
    $table->string('telefono', 20)->nullable();
    $table->boolean('activo')->default(true);
    $table->timestamps();
});
```

En `app/Models/Cliente.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nombre', 'rfc', 'telefono', 'activo'])]
class Cliente extends Model
{
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
```

```bash
php artisan migrate
```

**2. Permisos.** En `app/Enums/Modulo.php` agrega el caso y su etiqueta:

```php
case Clientes = 'clientes';

// dentro de etiqueta():
self::Clientes => 'Clientes',
```

Y crea `app/Policies/ClientePolicy.php`:

```php
<?php

namespace App\Policies;

use App\Enums\Modulo;

class ClientePolicy extends ModuloPolicy
{
    protected function modulo(): Modulo
    {
        return Modulo::Clientes;
    }
}
```

Si olvidas la Policy, el panel da error a propósito, para que ningún módulo quede abierto.

**3. Pantallas**

```bash
php artisan make:filament-resource Cliente --generate
```

`--generate` lee la tabla y arma el formulario y las columnas. Después ajusta etiquetas y validaciones. Con `--simple --generate` crea y edita en un modal.

<!-- ejemplo:inicio -->
Usa Productos como ejemplo.
<!-- ejemplo:fin -->

**4.** Entra como superadmin y marca los permisos en **Roles y permisos**.

**5. Exportar a Excel (opcional).** En la página de lista del módulo (`Pages/ListClientes.php`), agrega el botón junto al de crear:

```php
use App\Filament\Actions\ExportarExcelAction;

protected function getHeaderActions(): array
{
    return [
        ExportarExcelAction::make()
            ->columnas([
                'Nombre' => 'nombre',
                'Teléfono' => 'telefono',
            ]),
        CreateAction::make(),
    ];
}
```

Descarga lo que se ve en la tabla, con sus filtros. Lo demás es opcional:

| Para | Agrega |
|---|---|
| Cambiar el nombre del botón | `->label('Descargar lista')` |
| Cambiar el nombre del archivo | `->archivo('lista-de-clientes')` |
| Mostrar dinero | `->moneda(['Saldo'])` |
| Ajustar anchos | `->anchos(['Nombre' => 35])` |
| Calcular una columna | `'Total' => fn ($registro) => $registro->precio * $registro->stock` |
| Un formato muy distinto | `->formato(MiReporteExcel::class)`, una clase que implemente `FormatoExcel` |

Para poner dos botones, dale un nombre interno al segundo: `ExportarExcelAction::make('reporte')`. Si una columna usa una relación (`'rol.nombre'`), precárgala en `getEloquentQuery()`, como en `UsuarioResource`.

**6. Filtros.** Todas las tablas los muestran arriba y los aplican al instante; está en `AppServiceProvider`. Para que un módulo sea distinto, indícalo en su tabla:

| Para | Escribe |
|---|---|
| Usar el botón "Aplicar filtros" | `->deferFilters()` |
| Esconderlos en el botón de embudo | `->filters([...], layout: FiltersLayout::Dropdown)` |
| Dejarlos arriba, pero plegables | `->filters([...], layout: FiltersLayout::AboveContentCollapsible)` |

Laravel saca el plural en inglés. `Cliente` da `clientes`, pero `Proveedor` da `proveedors`. En esos casos ponle el nombre al modelo con `#[Table('proveedores')]`, como en `Rol.php`, y define `$slug` y `$pluralModelLabel` en el Resource, como en `RolResource.php`.

## Roles que ya trae

- **Superadmin:** acceso total. No se puede editar ni eliminar.
- **Administrador:** ver, crear y editar en todos los módulos, sin eliminar. En **Roles y permisos** solo puede ver. Se puede ajustar en **Roles y permisos**. Si agregas un módulo después de correr los seeders, márcale ahí los permisos.
<!-- ejemplo:inicio -->
- **Consulta:** solo ve productos. Es de ejemplo y no se crea en producción.
<!-- ejemplo:fin -->

## Reglas que ya trae

- Nadie puede eliminarse, desactivarse ni cambiarse el rol a sí mismo.
- Solo un superadmin puede editar, eliminar o nombrar a otro.
- Nadie puede cambiar los permisos de su propio rol.
- No se puede eliminar un rol que tenga usuarios.
- Desactivar a alguien le corta el acceso de inmediato.
- El login limita los intentos seguidos.
- La contraseña que pone otra persona es temporal: al entrar, el usuario debe cambiarla. Se apaga con `CAMBIAR_PASSWORD_TEMPORAL=false` en `.env`.

Dar permisos de **Usuarios** y **Roles** juntos equivale casi a ser superadmin, porque esa persona puede crear un rol con todo y asignarlo a otra cuenta. Por eso el rol Administrador que viene incluido solo puede ver los roles.

## Pruebas

```bash
php artisan test
```

Usan SQLite en memoria (extensión `pdo_sqlite`), así que no tocan tu base de datos.

## Producción

En `.env`: `APP_ENV=production`, `APP_DEBUG=false`, tu dominio con `https` en `APP_URL`, un usuario de base de datos que no sea root y una `ADMIN_PASSWORD` propia. Con la contraseña de ejemplo, el seeder se detiene.

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate      # solo la primera vez
php artisan migrate --force
php artisan db:seed --force   # solo la primera vez
php artisan optimize
```

El servidor debe apuntar a la carpeta `public/`, y PHP necesita escribir en `storage/` y `bootstrap/cache/`. Los datos de ejemplo no se crean en producción. Configura también respaldos automáticos de la base de datos: esta base no los incluye.
