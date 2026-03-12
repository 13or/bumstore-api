<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\ProductPrice;

class PriceResolver
{
    public function __construct(private AdvancedCurrencyConverter $converter) {}

    /**
     * Retourne unit_price dans requestedCurrencyId.
     */
    public function resolvePosPrice(
        int $productId,
        int $unitId,
        int $pointOfSaleId,
        int $requestedCurrencyId,
        ?string $date = null
    ): array {
        // 1) prix exact
        $exact = ProductPrice::where('product_id', $productId)
            ->where('unit_id', $unitId)
            ->where('point_of_sale_id', $pointOfSaleId)
            ->where('currency_id', $requestedCurrencyId)
            ->where('is_active', true)
            ->first();

        if ($exact) {
            return [
                'unit_price' => (float)$exact->price,
                'price_currency_id' => $requestedCurrencyId,
                'source' => 'EXACT',
            ];
        }

        // 2) fallback sur devise default
        $defaultCurrencyId = Currency::where('is_default', true)->value('id');
        if (!$defaultCurrencyId) {
            abort(422, 'Aucune devise par défaut définie');
        }

        $base = ProductPrice::where('product_id', $productId)
            ->where('unit_id', $unitId)
            ->where('point_of_sale_id', $pointOfSaleId)
            ->where('currency_id', $defaultCurrencyId)
            ->where('is_active', true)
            ->first();

        if (!$base) {
            abort(422, "Prix introuvable (même en devise défaut) pour product_id={$productId}");
        }

        $converted = $this->converter->convert((float)$base->price, $defaultCurrencyId, $requestedCurrencyId, $date);

        return [
            'unit_price' => $converted,
            'price_currency_id' => $requestedCurrencyId,
            'source' => 'CONVERTED_FROM_DEFAULT',
            'base_price' => (float)$base->price,
            'base_currency_id' => $defaultCurrencyId,
        ];
    }
}
