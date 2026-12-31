<?php

namespace App\Filament\Widgets;

use App\Models\Producto;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

class Resumen extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $usuario = auth()->user();
        $tarjetas = [];

        // Cada quien ve solo las tarjetas de los módulos que puede ver.
        // ejemplo:inicio
        if ($usuario->can('viewAny', Producto::class)) {
            $bajos = Producto::stockBajo()->count();
            $valor = (float) Producto::where('activo', true)->sum(DB::raw('precio * stock'));

            $tarjetas[] = Stat::make('Productos activos', Producto::where('activo', true)->count())
                ->icon(Heroicon::OutlinedCube);
            $tarjetas[] = Stat::make('Valor del inventario', Number::currency($valor, 'MXN', 'es_MX'))
                ->icon(Heroicon::OutlinedBanknotes);
            $tarjetas[] = Stat::make('Con stock bajo', $bajos)
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->description(Producto::STOCK_BAJO.' piezas o menos')
                ->color($bajos > 0 ? 'danger' : 'success');
        }
        // ejemplo:fin

        if ($usuario->can('viewAny', User::class)) {
            $tarjetas[] = Stat::make('Usuarios activos', User::where('activo', true)->count())
                ->icon(Heroicon::OutlinedUsers);
        }

        return $tarjetas;
    }
}
