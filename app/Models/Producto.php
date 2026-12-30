<?php

namespace App\Models;

use App\Models\Concerns\RegistraAutor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nombre', 'descripcion', 'precio', 'stock', 'activo'])]
class Producto extends Model
{
    use RegistraAutor;

    /** Con esta cantidad o menos, el producto se marca con stock bajo. */
    public const STOCK_BAJO = 10;

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'integer',
            'activo' => 'boolean',
        ];
    }

    // Uso: Producto::stockBajo()->get()
    #[Scope]
    protected function stockBajo(Builder $query): void
    {
        $query->where('activo', true)->where('stock', '<=', self::STOCK_BAJO);
    }
}
