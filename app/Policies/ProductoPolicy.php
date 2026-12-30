<?php

namespace App\Policies;

use App\Enums\Modulo;

class ProductoPolicy extends ModuloPolicy
{
    protected function modulo(): Modulo
    {
        return Modulo::Productos;
    }
}
