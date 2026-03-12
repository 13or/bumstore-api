<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\ExchangeRate;

class AdvancedCurrencyConverter
{
    public function convert(
        float $amount,
        int $fromCurrencyId,
        int $toCurrencyId,
        ?string $date = null
    ): float {
        if ($fromCurrencyId === $toCurrencyId) {
            return round($amount, 2);
        }

        $rate = ExchangeRate::where('from_currency_id', $fromCurrencyId)
            ->where('to_currency_id', $toCurrencyId)
            ->orderByDesc('rate_date')
            ->value('rate');

        if (!$rate) {
            abort(422, 'Taux de change introuvable');
        }

        $toCurrency = Currency::findOrFail($toCurrencyId);

        $converted = $amount * $rate;

        // 1️⃣ frais
        if ($toCurrency->conversion_fee_percent > 0) {
            $converted += $converted * ($toCurrency->conversion_fee_percent / 100);
        }

        // 2️⃣ arrondi
        return round($converted, $toCurrency->rounding_precision);
    }
}
