# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Base para sistemas administrativos: Laravel 13, Filament 5, PHP 8.3+, MariaDB. Se copia como punto de partida de otros proyectos.

<!-- ejemplo:inicio -->
Productos es el CRUD de ejemplo a imitar. `php artisan base:quitar-productos` lo borra en los proyectos nuevos: elimina sus archivos y todo lo que esté entre `ejemplo:inicio` y `ejemplo:fin`. No menciones Producto en el código fuera de esos bloques.
<!-- ejemplo:fin -->

## Comandos

```bash
composer setup                                # instala, crea .env, genera la clave, migra y siembra (la BD base_filament debe existir)
php artisan serve                             # http://localhost:8000, entra con admin / Admin123!
php artisan test                              # SQLite en memoria (requiere pdo_sqlite); no toca MariaDB
php artisan test --filter=test_roles_protegidos
php vendor/bin/pint                           # formato (preset de Laravel); --test solo revisa
```

- No hace falta Node: el panel usa los assets ya compilados de Filament y ninguna vista carga Vite. `composer dev` sí necesita Node; usa `php artisan serve`.

## Convenciones

- Dominio, tablas, textos, comentarios y nombres de pruebas en español. Excepción: `User` / `users.name`, que conserva los nombres de Laravel.
- Los modelos se configuran con atributos (`#[Fillable]`, `#[Table]`, `#[Scope]`), no con propiedades.
- Laravel pluraliza en inglés. Si el plural sale mal, usa `#[Table('...')]` en el modelo y `$slug` / `$pluralModelLabel` en el Resource (ver `Rol` y `RolResource`).
- Cada Resource delega en `Schemas/XForm` y `Tables/XTable`. Por defecto se crea y edita en un modal (`ManageRecords`); Roles usa páginas completas porque su formulario es largo.
- `env()` solo dentro de `config/`; los valores propios van en `config/base.php`.

## Permisos

Es un sistema propio, sin paquete de roles. La cadena es:

`Policy` → `User::puede(Modulo, Accion)` → `Rol::permite()` → JSON `roles.permisos` (`{"usuarios": ["ver", "crear"]}`)

- Cada usuario tiene un solo rol. `es_superadmin` ignora los permisos y no es fillable a propósito: se asigna con `forceFill`. Solo lo tiene el rol Superadmin; Administrador es un rol normal (todo menos eliminar; Roles solo ver) y ambos los crea `DatabaseSeeder`.
- Sin `ver`, las demás acciones del módulo no cuentan.
- `ModuloPolicy` traduce las acciones a métodos de Policy; cada módulo hereda e indica su `Modulo`. `UserPolicy` y `RolPolicy` añaden las reglas contra la escalada de privilegios. Devuelven `Response::deny('motivo')`, que la tabla muestra con `->authorizationTooltip()`.
- Parte de esas reglas vive en `UsuarioForm`, no en la Policy: no cambiarse el rol ni desactivarse a uno mismo, y no asignar el rol Superadmin sin serlo.
- El formulario de Roles se genera a partir de `Modulo::cases()` y `Accion::cases()`.
- Los widgets no heredan permisos: compruébalos con `can('viewAny', Modelo::class)`, como en `Resumen`.

**Módulo nuevo:** modelo y migración, caso y etiqueta en `Modulo`, Policy que herede de `ModuloPolicy`, y Resource (`php artisan make:filament-resource X --generate`). El README trae el ejemplo completo.

## Cuidado con

- `strictAuthorization()` está activo: si falta la Policy o el método que Filament consulta, lanza una excepción. `ModuloPolicy` no define `restore`, `forceDelete` ni `reorder`; agrégalos si usas esas funciones.
- `DeleteBulkAction` solo consulta `deleteAny`, no `delete` por registro. Por eso Usuarios y Roles no tienen borrado masivo: se saltaría sus reglas. Si lo agregas, usa `->authorizeIndividualRecords('delete')`.
- Fuera de producción, la carga diferida (lazy loading) lanza un error. Precarga las relaciones en `getEloquentQuery()`, como hacen `UsuarioResource` y `RolResource`.
- `users.debe_cambiar_password` se marca solo en `User::booted()` cuando otra persona pone la contraseña; `ExigirCambioDePassword` manda a `EditarPerfil` hasta que se cambie. La factory lo deja en `false`.
- El login usa `usuario`, no correo; `email` puede ser nulo.
- `DatabaseSeeder` debe poder ejecutarse varias veces sin duplicar (hay una prueba). En producción omite los datos de ejemplo y se detiene si `ADMIN_PASSWORD` está vacía o es la de ejemplo.

## Pruebas

Lo general está en `tests/Feature/PanelTest.php`; cada módulo lleva su propio archivo. Prueban las páginas de Filament con `Livewire::test()`. Para crear usuarios con permisos: `User::factory()->con(['usuarios' => ['ver']])` o `->superadmin()`. Para acciones de fila, usa el helper `enFila('edit', $registro)` de `tests/TestCase.php`.
