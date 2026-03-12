<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PointOfSale;
use Illuminate\Http\Request;

class PointOfSaleController extends Controller
{
    public function index()
    {
        return PointOfSale::withCount('users')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required'],
            'code' => ['required','unique:point_of_sales,code'],
            'address' => ['nullable'],
        ]);

        return PointOfSale::create($data);
    }

    public function show(PointOfSale $pointOfSale)
    {
        return $pointOfSale->load('users','stockBalances','cashRegisters');
    }

    public function update(Request $request, PointOfSale $pointOfSale)
    {
        $data = $request->validate([
            'name' => ['sometimes'],
            'code' => ['sometimes','unique:point_of_sales,code,'.$pointOfSale->id],
            'address' => ['nullable'],
            'is_active' => ['sometimes','boolean'],
        ]);

        $pointOfSale->update($data);
        return $pointOfSale;
    }

    public function destroy(PointOfSale $pointOfSale)
    {
        if ($pointOfSale->sales()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un POS ayant des ventes'
            ], 422);
        }

        $pointOfSale->delete();
        return response()->json(['message'=>'POS supprimé']);
    }
}
