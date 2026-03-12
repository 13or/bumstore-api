<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductPrice;
use Illuminate\Http\Request;

class ProductPriceController extends Controller
{
    public function index(Request $request)
    {
        return ProductPrice::with(['product','currency','unit','pointOfSale','depot'])
            ->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required','exists:products,id'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'depot_id' => ['nullable','exists:depots,id'],
            'currency_id' => ['required','exists:currencies,id'],
            'unit_id' => ['required','exists:units,id'],
            'price' => ['required','numeric','min:0'],
            'is_active' => ['sometimes','boolean'],
        ]);

        // Option: empêcher pos_id ET depot_id null
        if (empty($data['point_of_sale_id']) && empty($data['depot_id'])) {
            return response()->json(['message'=>'point_of_sale_id ou depot_id requis.'], 422);
        }

        $pp = ProductPrice::create($data);

        return response()->json($pp->load(['product','currency','unit','pointOfSale','depot']), 201);
    }

    public function show(ProductPrice $productPrice)
    {
        return $productPrice->load(['product','currency','unit','pointOfSale','depot']);
    }

    public function update(Request $request, ProductPrice $productPrice)
    {
        $data = $request->validate([
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'depot_id' => ['nullable','exists:depots,id'],
            'currency_id' => ['sometimes','exists:currencies,id'],
            'unit_id' => ['sometimes','exists:units,id'],
            'price' => ['sometimes','numeric','min:0'],
            'is_active' => ['sometimes','boolean'],
        ]);

        $productPrice->update($data);

        return $productPrice->fresh()->load(['product','currency','unit','pointOfSale','depot']);
    }

    public function destroy(ProductPrice $productPrice)
    {
        $productPrice->delete();
        return response()->json(['message'=>'Supprimé.']);
    }
}
