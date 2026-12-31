<?php

namespace App\Http\Middleware;

use App\Filament\Auth\EditarPerfil;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quien tiene una contraseña temporal solo puede cambiarla o cerrar sesión.
 */
class ExigirCambioDePassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $permitidas = [EditarPerfil::getRouteName(), Filament::getCurrentOrDefaultPanel()->generateRouteName('auth.logout')];

        return $request->user()?->debeCambiarPassword() && ! $request->routeIs(...$permitidas)
            ? redirect()->to(Filament::getProfileUrl())
            : $next($request);
    }
}
