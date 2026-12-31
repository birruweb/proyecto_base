<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Finder\Finder;

/**
 * Se usa una sola vez en cada proyecto nuevo: borra Productos y también este comando.
 */
#[Signature('base:quitar-productos')]
#[Description('Borra por completo el módulo de ejemplo Productos')]
class QuitarProductos extends Command
{
    /** Se borran completos. */
    private const ARCHIVOS = [
        'app/Models/Producto.php',
        'app/Policies/ProductoPolicy.php',
        'app/Filament/Resources/Productos',
        'app/Filament/Widgets/ProductosPorAgotarse.php',
        'database/migrations/2026_01_01_000000_create_productos_table.php',
        'database/migrations/2026_12_30_000000_add_autor_to_productos_table.php',
        'tests/Feature/ProductosTest.php',
        'app/Console/Commands/QuitarProductos.php',
    ];

    /** Solo pierden lo que está entre "ejemplo:inicio" y "ejemplo:fin". */
    private const EDITADOS = [
        'app/Enums/Modulo.php',
        'app/Filament/Widgets/Resumen.php',
        'database/seeders/DatabaseSeeder.php',
        'README.md',
        'CLAUDE.md',
    ];

    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('Este comando no se usa en producción.');

            return self::FAILURE;
        }

        // Con todo en un commit, cualquier error se puede deshacer.
        $git = Process::path(base_path())->run(['git', 'status', '--porcelain']);

        if ($git->failed() || trim($git->output()) !== '') {
            $this->error('Primero guarda tus cambios en un commit de Git, para poder deshacer esto si hace falta.');

            return self::FAILURE;
        }

        if ($usos = $this->otrosUsos()) {
            $this->error('Estos archivos también usan Productos. Cámbialos primero:');
            $this->components->bulletList($usos);

            return self::FAILURE;
        }

        $this->line('Se borrará:');
        $this->components->bulletList(self::ARCHIVOS);
        $this->line('Y se quitará el ejemplo de: '.implode(', ', self::EDITADOS));

        if (! $this->confirm('¿Borrar el módulo Productos?')) {
            return self::SUCCESS;
        }

        // Antes de borrar: lo guardado en caché apunta a clases que ya no existirán.
        foreach (['config:clear', 'route:clear', 'event:clear', 'view:clear', 'filament:optimize-clear'] as $comando) {
            $this->callSilently($comando);
        }

        foreach (self::EDITADOS as $archivo) {
            File::put(base_path($archivo), $this->sinEjemplo(File::get(base_path($archivo))));
        }

        foreach (self::ARCHIVOS as $archivo) {
            $ruta = base_path($archivo);
            File::isDirectory($ruta) ? File::deleteDirectory($ruta) : File::delete($ruta);
        }

        // Pint quita los "use" que quedaron sin usar.
        Process::path(base_path())->run([PHP_BINARY, 'vendor/bin/pint', ...array_filter(self::EDITADOS, fn (string $archivo): bool => str_ends_with($archivo, '.php'))]);

        $this->info('Listo, el módulo Productos ya no está.');

        $this->recrearBase();

        $this->line('Revisa con "php artisan test" y guarda el cambio en un commit.');

        return self::SUCCESS;
    }

    /**
     * Archivos propios del proyecto que dejarían de funcionar sin Productos.
     *
     * @return array<string>
     */
    private function otrosUsos(): array
    {
        $usos = [];

        foreach (Finder::create()->files()->name('*.php')->in(array_map(base_path(...), ['app', 'config', 'database', 'resources', 'routes', 'tests'])) as $archivo) {
            $ruta = str_replace('\\', '/', substr($archivo->getPathname(), strlen(base_path()) + 1));

            foreach (self::ARCHIVOS as $borrado) {
                if ($ruta === $borrado || str_starts_with($ruta, $borrado.'/')) {
                    continue 2;
                }
            }

            $codigo = $this->sinEjemplo($archivo->getContents());

            if (in_array($ruta, self::EDITADOS, true)) {
                // Su "use" sobrante lo quita Pint.
                $codigo = str_replace('use App\Models\Producto;', '', $codigo);
            }

            if (preg_match('/\bProducto\b|\bProductos\b|[\'"]productos[\'"]/', $codigo)) {
                $usos[] = $ruta;
            }
        }

        return $usos;
    }

    private function sinEjemplo(string $texto): string
    {
        // La marca debe estar sola en su línea: "// ejemplo:inicio" o "<!-- ejemplo:inicio -->".
        $texto = preg_replace('/^\h*(?:\/\/|<!--) ejemplo:inicio(?: -->)?\r?\n.*?^\h*(?:\/\/|<!--) ejemplo:fin(?: -->)?(?:\r?\n|\z)/ms', '', $texto);

        return preg_replace('/(\r?\n){3,}/', '$1$1', $texto);
    }

    private function recrearBase(): void
    {
        $base = DB::connection()->getDatabaseName();

        $this->newLine();
        $this->warn("Para quitar la tabla productos hay que recrear la base \"{$base}\". Eso BORRA TODOS SUS DATOS.");

        if (! $this->confirm("¿Recrear \"{$base}\" ahora?")) {
            $this->line('Cuando quieras: php artisan migrate:fresh --seed');

            return;
        }

        // En otro proceso, porque este todavía tiene cargado el código anterior.
        $resultado = Process::path(base_path())->forever()->run([PHP_BINARY, 'artisan', 'migrate:fresh', '--seed', '--force']);

        $resultado->successful()
            ? $this->info('Base de datos recreada.')
            : $this->error("No se pudo recrear la base:\n".$resultado->output().$resultado->errorOutput());
    }
}
