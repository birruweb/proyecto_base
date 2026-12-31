<?php

namespace App\Providers;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // En desarrollo, avisa con un error si una lista hace una consulta por fila (N+1).
        Model::preventLazyLoading(! $this->app->isProduction());

        // Regla de contraseñas para todo el sistema.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Filtros arriba de la tabla y sin botón de aplicar. Lo que indique cada tabla le gana a esto.
        Table::configureUsing(fn (Table $table) => $table
            ->filtersLayout(FiltersLayout::AboveContent)
            ->deferFilters(false));

        // En todas las tablas, los botones de cada fila van solo con icono y su nombre en el tooltip.
        // Cada acción de fila necesita un icono; Editar y Borrar ya lo traen.
        Table::configureUsing(fn (Table $table) => $table->modifyUngroupedRecordActionsUsing(
            fn (Action $action) => $action
                ->iconButton()
                ->tooltip(fn (Action $action) => $action->getLabel())
                // Solo con el mouse: al cerrar una ventana el foco vuelve al botón y el tooltip se quedaba visible.
                ->extraAttributes(['data-tippy-trigger' => 'mouseenter'], merge: true),
        ));

        Event::listen(function (Login $evento): void {
            if ($evento->user instanceof User) {
                // Sin tocar updated_at: entrar al sistema no es modificar la cuenta.
                User::withoutTimestamps(fn () => $evento->user->forceFill(['ultimo_acceso' => now()])->saveQuietly());
            }
        });
    }
}
