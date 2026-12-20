<?php

namespace App\Services;

use App\Enums\TipoDescuento;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aumento/baja de precios masivo: toca el precio base y el precio de cada escala
 * (product_price_tiers) de los productos elegidos. NO toca precio de variantes,
 * add-ons ni combos — cada uno tiene su propio precio aparte.
 *
 * Puerto del servicio homónimo de Chisperío, adaptado a los nombres en inglés de
 * este proyecto (price en vez de precio; product_price_tiers con cantidad_minima/
 * precio_unitario, igual que allá).
 */
class AumentoPreciosService
{
    private const PRECIO_MAXIMO = 99999999.99;

    /** Mismo cálculo que usa el preview en JS (ver resources/js/utils/aumentoPrecios.js). */
    public static function nuevoPrecio(float $precio, TipoDescuento $tipo, float $valor, bool $bajar = false): float
    {
        $signo = $bajar ? -1 : 1;

        $nuevo = $tipo === TipoDescuento::Porcentaje
            ? $precio * (1 + $signo * $valor / 100)
            : $precio + $signo * $valor;

        return round($nuevo, 2);
    }

    /**
     * Aplica el aumento/baja a los productos indicados dentro de una transacción
     * "todo o nada": si algún precio resultante queda inválido (≤0 al bajar, o por
     * encima del máximo de la columna al aumentar) no se guarda nada y se informa
     * cuál producto lo provocó.
     *
     * @param  list<int>  $productIds
     * @return int  cantidad de productos actualizados
     */
    public function aplicar(array $productIds, TipoDescuento $tipo, float $valor, bool $bajar = false): int
    {
        return DB::transaction(function () use ($productIds, $tipo, $valor, $bajar) {
            $products = Product::with('priceTiers')
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get();

            foreach ($products as $product) {
                $nuevoBase = self::nuevoPrecio((float) $product->price, $tipo, $valor, $bajar);
                $this->validarPrecio($nuevoBase, $product, $bajar);
                $product->update(['price' => $nuevoBase]);

                foreach ($product->priceTiers as $tier) {
                    $nuevoTier = self::nuevoPrecio((float) $tier->precio_unitario, $tipo, $valor, $bajar);
                    $this->validarPrecio($nuevoTier, $product, $bajar);
                    $tier->update(['precio_unitario' => $nuevoTier]);
                }
            }

            return $products->count();
        });
    }

    private function validarPrecio(float $precio, Product $product, bool $bajar): void
    {
        if ($bajar && $precio <= 0) {
            throw ValidationException::withMessages([
                'valor' => "«{$product->title}» quedaría con un precio en \$0 o negativo con este valor. Ajustá el monto o el porcentaje de la baja.",
            ]);
        }

        if (! $bajar && $precio > self::PRECIO_MAXIMO) {
            throw ValidationException::withMessages([
                'valor' => "«{$product->title}» superaría el precio máximo permitido con este valor. Ajustá el monto o el porcentaje del aumento.",
            ]);
        }
    }
}
