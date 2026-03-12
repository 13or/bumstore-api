<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupplierController extends Controller
{
    public function index()
    {
        return Supplier::orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['created_by'] = Auth::id();

        return Supplier::create($data);
    }

    public function update(Request $request, Supplier $fournisseur)
    {
        $fournisseur->update(
            $request->validate([
                'name' => ['sometimes', 'string', 'max:255'],
                'email' => ['nullable', 'email'],
                'phone' => ['nullable', 'string', 'max:50'],
                'address' => ['nullable', 'string'],
                'is_active' => ['sometimes', 'boolean'],
            ])
        );

        return $fournisseur;
    }

    public function destroy(Supplier $fournisseur)
    {
        if ($fournisseur->sales()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un fournisseur ayant des ventes'
            ], 422);
        }

        $fournisseur->delete();

        return response()->json(['message' => 'Fournisseur supprimé']);
    }
}
