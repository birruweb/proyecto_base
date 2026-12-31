<?php

namespace App\Filament\Actions;

use BackedEnum;
use Closure;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Botón que descarga en Excel lo que se ve en la tabla: respeta búsqueda, filtros y orden.
 * Va en getHeaderActions() de la página de lista. Usa OpenSpout, que ya viene con
 * Filament, así no hace falta tener corriendo un proceso de colas.
 */
class ExportarExcelAction extends Action
{
    /** @var array<string, string|Closure> */
    protected array $columnas = [];

    /** @var array<string, int> */
    protected array $anchos = [];

    /** @var array<string> */
    protected array $moneda = [];

    protected ?string $archivo = null;

    /** @var class-string<FormatoExcel>|null */
    protected ?string $formato = null;

    public static function getDefaultName(): ?string
    {
        return 'exportar';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Exportar a Excel')
            ->icon(asset('img/excel.svg'))
            ->color('gray')
            ->action(fn (HasTable $livewire): StreamedResponse => $this->descargar($livewire));
    }

    /**
     * Título => campo ('nombre', 'rol.nombre') o una función que recibe el registro.
     *
     * @param  array<string, string|Closure>  $columnas
     */
    public function columnas(array $columnas): static
    {
        $this->columnas = $columnas;

        return $this;
    }

    /**
     * Ancho de cada columna, por título. Las que no se indiquen miden 20.
     *
     * @param  array<string, int>  $anchos
     */
    public function anchos(array $anchos): static
    {
        $this->anchos = $anchos;

        return $this;
    }

    /**
     * Títulos de las columnas que van como dinero: $1,299.00
     *
     * @param  array<string>  $titulos
     */
    public function moneda(array $titulos): static
    {
        $this->moneda = $titulos;

        return $this;
    }

    /**
     * Nombre del archivo, sin fecha ni extensión. Por defecto, el del módulo.
     */
    public function archivo(string $nombre): static
    {
        $this->archivo = $nombre;

        return $this;
    }

    /**
     * Usa una clase propia en lugar de las columnas.
     *
     * @param  class-string<FormatoExcel>  $clase
     */
    public function formato(string $clase): static
    {
        $this->formato = $clase;

        return $this;
    }

    private function descargar(HasTable $livewire): StreamedResponse
    {
        if ($this->formato === null && $this->columnas === []) {
            throw new LogicException('Indica qué exportar con ->columnas([...]) o ->formato(...).');
        }

        $query = $livewire->getTableQueryForExport();
        $nombre = $this->archivo ?? Str::slug($livewire->getTable()->getPluralModelLabel());

        return response()->streamDownload(
            function () use ($query): void {
                $excel = new Writer;
                $excel->openToFile('php://output');

                $this->formato === null
                    ? $this->escribirColumnas($excel, $query)
                    : app($this->formato)->escribir($excel, $query);

                $excel->close();
            },
            $nombre.'-'.now()->format('Y-m-d').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function escribirColumnas(Writer $excel, Builder $query): void
    {
        $titulos = array_keys($this->columnas);

        foreach ($titulos as $i => $titulo) {
            $excel->getOptions()->setColumnWidth($this->anchos[$titulo] ?? 20, $i + 1);
        }

        $excel->addRow(Row::fromValues($titulos, (new Style)->setFontBold()));

        $moneda = (new Style)->setFormat('$#,##0.00');

        // lazy() lee por partes, sin cargar toda la tabla en memoria.
        foreach ($query->lazy(500) as $registro) {
            $celdas = [];

            foreach ($this->columnas as $titulo => $campo) {
                $valor = $this->valor($registro, $campo);

                $celdas[] = in_array($titulo, $this->moneda, true) && is_numeric($valor)
                    ? new NumericCell((float) $valor, $moneda)
                    : $this->celda($valor);
            }

            $excel->addRow(new Row($celdas));
        }
    }

    private function valor(Model $registro, string|Closure $campo): mixed
    {
        return $campo instanceof Closure ? $campo($registro) : data_get($registro, $campo);
    }

    private function celda(mixed $valor): Cell
    {
        // StringCell a propósito: Row::fromValues convierte en fórmula
        // cualquier texto que empiece con "=".
        return match (true) {
            is_int($valor), is_float($valor) => new NumericCell($valor, null),
            is_bool($valor) => new StringCell($valor ? 'Sí' : 'No', null),
            $valor instanceof DateTimeInterface => new StringCell($valor->format('d/m/Y H:i'), null),
            $valor instanceof BackedEnum => new StringCell((string) $valor->value, null),
            default => new StringCell((string) $valor, null),
        };
    }
}
