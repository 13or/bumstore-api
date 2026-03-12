<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        return User::with('pointOfSale')
            ->where('id','!=',1)
            ->orderBy('name')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required'],
            'username' => ['nullable','unique:users,username'],
            'email' => ['nullable','email','unique:users,email'],
            'phone' => ['nullable','unique:users,phone'],
            'password' => ['required','min:6'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
        ]);

        $data['password'] = Hash::make($data['password']);

        return User::create($data);
    }

    public function show(User $user)
    {
        return $user->load('pointOfSale');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['sometimes'],
            'username' => ['nullable','unique:users,username,'.$user->id],
            'email' => ['nullable','email','unique:users,email,'.$user->id],
            'phone' => ['nullable','unique:users,phone,'.$user->id],
            'password' => ['nullable','min:6'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'is_active' => ['sometimes','boolean'],
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        return $user;
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return response()->json([
                'message' => 'Impossible de supprimer votre propre compte'
            ], 422);
        }

        $user->delete();
        return response()->json(['message'=>'Utilisateur supprimé']);
    }
}
