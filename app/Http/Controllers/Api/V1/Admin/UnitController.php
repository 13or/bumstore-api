<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index()
    {
        return Unit::orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required'],
            'symbol' => ['required'],
        ]);

        Unit::create($data);
        return Unit::orderBy('name')->get();
    }

    public function update(Request $request, Unit $unit)
    {
        $unit->update($request->validate([
            'name' => ['sometimes'],
            'symbol' => ['sometimes'],
            'is_active' => ['sometimes','boolean'],
        ]));

        return Unit::orderBy('name')->get();
    }

    public function destroy(Unit $unit)
    {
        if ($unit->productPrices()->exists()) {
            return response()->json([
                'message'=>'Unité utilisée'
            ],422);
        }

        $unit->delete();
        return response()->json(['message'=>'Unité supprimée']);
    }
}
