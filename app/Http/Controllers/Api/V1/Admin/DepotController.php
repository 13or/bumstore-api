<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Depot;
use Illuminate\Http\Request;

class DepotController extends Controller
{
    public function index()
    {
        return Depot::withCount('stockBalances')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required'],
            'code' => ['required','unique:depots,code'],
            'address' => ['nullable'],
        ]);

        return Depot::create($data);
    }

    public function show(Depot $depot)
    {
        return $depot->load('stockBalances.product','stockBalances.unit');
    }

    public function update(Request $request, Depot $depot)
    {
        $data = $request->validate([
            'name' => ['sometimes'],
            'code' => ['sometimes','unique:depots,code,'.$depot->id],
            'address' => ['nullable'],
            'is_active' => ['sometimes','boolean'],
        ]);

        $depot->update($data);
        return $depot;
    }

    public function destroy(Depot $depot)
    {
        if ($depot->stockBalances()->exists()) {
            return response()->json([
                'message'=>'Impossible de supprimer : stock existant'
            ],422);
        }

        $depot->delete();
        return response()->json(['message'=>'Dépôt supprimé']);
    }
}
