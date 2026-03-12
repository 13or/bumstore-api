<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    public function index()
    {
        return Currency::orderBy('code')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required','unique:currencies,code'],
            'name' => ['required'],
            'symbol' => ['nullable'],
            'is_default' => ['sometimes','boolean'],
        ]);

        if (!empty($data['is_default'])) {
            Currency::where('is_default', true)->update(['is_default'=>false]);
        }

        return Currency::create($data);
    }

    public function update(Request $request, Currency $currency)
    {
        $data = $request->validate([
            'name' => ['sometimes'],
            'symbol' => ['nullable'],
            'is_default' => ['sometimes','boolean'],
            'is_active' => ['sometimes','boolean'],
        ]);

        if (!empty($data['is_default'])) {
            Currency::where('is_default', true)
                ->where('id','!=',$currency->id)
                ->update(['is_default'=>false]);
        }

        $currency->update($data);
        return $currency;
    }

    public function destroy(Currency $currency)
    {
        return response()->json([
            'message'=>'Suppression non autorisée (historique)'
        ], 422);
    }
}
