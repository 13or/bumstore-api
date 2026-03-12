<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRate;
use Illuminate\Http\Request;

class ExchangeRateController extends Controller
{
    public function index()
    {
        return ExchangeRate::with(['fromCurrency', 'toCurrency'])
            ->orderByDesc('rate_date')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_currency_id' => ['required', 'exists:currencies,id'],
            'to_currency_id'   => ['required', 'exists:currencies,id', 'different:from_currency_id'],
            'rate'             => ['required', 'numeric', 'gt:0'],
            'rate_date'        => ['required', 'date'],
        ]);

        return ExchangeRate::create($data);
    }

    public function update(Request $request, ExchangeRate $exchangeRate)
    {
        $data = $request->validate([
            'rate'      => ['sometimes', 'numeric', 'gt:0'],
            'rate_date' => ['sometimes', 'date'],
        ]);

        $exchangeRate->update($data);
        return $exchangeRate;
    }

    public function destroy(ExchangeRate $exchangeRate)
    {
        $exchangeRate->delete();
        return response()->json(['message' => 'Taux supprimé']);
    }
}
