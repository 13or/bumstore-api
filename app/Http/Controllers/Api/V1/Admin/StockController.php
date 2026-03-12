<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockBalance;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        return StockBalance::with('product','unit','depot','pointOfSale')->get();
    }

    public function updateMinMax(Request $request, StockBalance $stockBalance)
    {
        $stockBalance = StockBalance::find($request->get('id'));
        $stockBalance->update($request->validate([
            'min_qty' => ['nullable','numeric'],
            'max_qty' => ['nullable','numeric'],
        ]));

        return $stockBalance;
    }
}
