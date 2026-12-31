<?php

namespace App\Filament\Auth;

use Closure;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

/**
 * "Mi perfil": nombre, correo y contraseña. El correo es opcional porque se entra con usuario.
 * Si la contraseña es temporal, solo pide cambiarla (ver ExigirCambioDePassword).
 */
class EditarPerfil extends EditProfile
{
    protected bool $eraTemporal = false;

    // Sin menú mientras no la cambie: las demás pantallas lo regresarían aquí.
    public static function isSimple(): bool
    {
        return self::esTemporal() || parent::isSimple();
    }

    public function getTitle(): string|Htmlable
    {
        return self::esTemporal() ? 'Cambia tu contraseña' : parent::getTitle();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return self::esTemporal()
            ? 'La que usaste para entrar es temporal. Elige una que solo tú conozcas.'
            : parent::getSubheading();
    }

    protected function getNameFormComponent(): Component
    {
        return parent::getNameFormComponent()->hidden(self::esTemporal(...));
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()->required(false)->hidden(self::esTemporal(...));
    }

    protected function getPasswordFormComponent(): Component
    {
        $campo = parent::getPasswordFormComponent();

        return self::esTemporal()
            ? $campo->required()->rule(fn (): Closure => function (string $atributo, #[SensitiveParameter] mixed $valor, Closure $error): void {
                if (is_string($valor) && Hash::check($valor, $this->getUser()->getAuthPassword())) {
                    $error('La contraseña nueva debe ser distinta de la temporal.');
                }
            })
            : $campo;
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        $campo = parent::getPasswordConfirmationFormComponent();

        return self::esTemporal() ? $campo->visible() : $campo;
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        $campo = parent::getCurrentPasswordFormComponent();

        return self::esTemporal() ? $campo->label('Contraseña temporal')->belowContent(null)->visible() : $campo;
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->hidden(self::esTemporal(...));
    }

    protected function beforeSave(): void
    {
        $this->eraTemporal = self::esTemporal();
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->eraTemporal ? Filament::getUrl() : parent::getRedirectUrl();
    }

    private static function esTemporal(): bool
    {
        return (bool) auth()->user()?->debeCambiarPassword();
    }
}
