<?php

namespace App\Providers;

use App\Models\User;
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

        Event::listen(function (Login $evento): void {
            if ($evento->user instanceof User) {
                // Sin tocar updated_at: entrar al sistema no es modificar la cuenta.
                User::withoutTimestamps(fn () => $evento->user->forceFill(['ultimo_acceso' => now()])->saveQuietly());
            }
        });
    }
}
