<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientController extends Controller
{
    public function index()
    {
        return Client::orderBy('full_name')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['created_by'] = Auth::id();

        return Client::create($data);
    }

    public function update(Request $request, Client $client)
    {
        $client->update(
            $request->validate([
                'full_name' => ['sometimes', 'string', 'max:255'],
                'email' => ['nullable', 'email'],
                'phone' => ['nullable', 'string', 'max:50'],
                'address' => ['nullable', 'string'],
                'is_active' => ['sometimes', 'boolean'],
            ])
        );

        return $client;
    }

    public function destroy(Client $client)
    {
        if ($client->sales()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un client ayant des ventes'
            ], 422);
        }

        $client->delete();

        return response()->json(['message' => 'Client supprimé']);
    }
}
