<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Carbon\Carbon;

class CurrencyConverter
{
    /**
     * Convertit un montant de from -> to pour une date (rate_date).
     * Fallback : dernier taux disponible <= date.
     */
    public function convert(float $amount, int $fromCurrencyId, int $toCurrencyId, ?string $date = null): float
    {
        if ($fromCurrencyId === $toCurrencyId) return round($amount, 2);

        $d = $date ? Carbon::parse($date)->toDateString() : Carbon::now()->toDateString();

        $rate = ExchangeRate::where('from_currency_id', $fromCurrencyId)
            ->where('to_currency_id', $toCurrencyId)
            ->where('rate_date', '<=', $d)
            ->orderByDesc('rate_date')
            ->value('rate');

        if (!$rate) {
            // fallback 2: essayer le taux inverse (to -> from)
            $inverse = ExchangeRate::where('from_currency_id', $toCurrencyId)
                ->where('to_currency_id', $fromCurrencyId)
                ->where('rate_date', '<=', $d)
                ->orderByDesc('rate_date')
                ->value('rate');

            if ($inverse) {
                $rate = 1 / (float)$inverse;
            }
        }

        if (!$rate) {
            abort(422, 'Taux de change introuvable pour la date ' . $d);
        }

        return round($amount * (float)$rate, 2);
    }
}
