<?php

namespace App\Models;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\Concerns\RegistraAutor;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'usuario', 'email', 'password', 'rol_id', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, RegistraAutor;

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // se cifra sola al guardar
            'activo' => 'boolean',
            'debe_cambiar_password' => 'boolean',
            'ultimo_acceso' => 'datetime',
        ];
    }

    /**
     * La contraseña es temporal si la puso otra persona, y deja de serlo
     * cuando el propio usuario la cambia.
     */
    protected static function booted(): void
    {
        static::creating(function (self $usuario): void {
            $usuario->debe_cambiar_password ??= true;
        });

        static::updating(function (self $usuario): void {
            // Sin sesión no cuenta: al entrar, Laravel puede volver a cifrar la misma contraseña.
            if ($usuario->isDirty('password') && auth()->check()) {
                $usuario->debe_cambiar_password = ! $usuario->is(auth()->user());
            }
        });
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    /**
     * Filament lo revisa al iniciar sesión y en cada petición:
     * si desactivas a alguien, pierde el acceso de inmediato.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->activo;
    }

    public function esSuperadmin(): bool
    {
        return $this->rol->es_superadmin;
    }

    public function debeCambiarPassword(): bool
    {
        return config('base.cambiar_password_temporal') && $this->debe_cambiar_password;
    }

    public function puede(Modulo $modulo, Accion $accion): bool
    {
        return $this->rol->permite($modulo, $accion);
    }
}
