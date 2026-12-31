<?php

namespace Tests;

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use ZipArchive;

abstract class TestCase extends BaseTestCase
{
    protected function entrar(User $usuario): User
    {
        $this->actingAs($usuario);

        return $usuario;
    }

    protected function enFila(string $accion, Model $registro): TestAction
    {
        return TestAction::make($accion)->table($registro);
    }

    /** Contenido de la primera hoja de un Excel descargado. */
    protected function hojaDeExcel(array $descarga): string
    {
        $archivo = tempnam(sys_get_temp_dir(), 'xlsx');

        file_put_contents($archivo, base64_decode($descarga['content']));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($archivo));
        $hoja = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($archivo);

        return $hoja;
    }
}
