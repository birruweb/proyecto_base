<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Guarda solo quién creó y quién modificó cada registro.
 * La tabla necesita las columnas creado_por y modificado_por.
 */
trait RegistraAutor
{
    // Laravel lo ejecuta solo, por llamarse boot + nombre del trait.
    protected static function bootRegistraAutor(): void
    {
        static::creating(function (self $registro): void {
            $registro->creado_por = auth()->id();
        });

        static::updating(function (self $registro): void {
            // Laravel guarda al usuario al entrar y salir ("recordarme") sin tocar
            // las fechas. Eso no cuenta como modificación.
            if ($registro->usesTimestamps()) {
                $registro->modificado_por = auth()->id();
            }
        });
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function modificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modificado_por');
    }
}
