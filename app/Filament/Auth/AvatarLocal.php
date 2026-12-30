<?php

namespace App\Filament\Auth;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Dibuja las iniciales aquí mismo. El de Filament las pide a un sitio externo,
 * y eso no funciona en una red sin internet.
 */
class AvatarLocal implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $iniciales = str(Filament::getNameForDefaultAvatar($record))
            ->squish()
            ->explode(' ')
            ->take(2)
            ->map(fn (string $palabra): string => mb_strtoupper(mb_substr($palabra, 0, 1)))
            ->join('');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#1f2937"/>'
            .'<text x="32" y="33" fill="#fff" font-family="sans-serif" font-size="26" text-anchor="middle" dominant-baseline="central">'
            .e($iniciales).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
