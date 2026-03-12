<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * REGISTER
     * ⚠️ À restreindre en prod si nécessaire
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'username' => ['nullable','string','unique:users,username'],
            'email' => ['nullable','email','unique:users,email'],
            'phone' => ['nullable','string','unique:users,phone'],
            'password' => ['required','confirmed','min:8'],
        ]);

        if (
            empty($data['email']) &&
            empty($data['phone']) &&
            empty($data['username'])
        ) {
            throw ValidationException::withMessages([
                'login' => 'Email, téléphone ou username requis',
            ]);
        }

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        // rôle par défaut
        $user->assignRole('SELLER');

        $token = $user->createToken('register')->plainTextToken;

        return response()->json([
            'user' => $user->load('roles'),
            'token' => $token,
        ], 201);
    }

    /**
     * LOGIN (email / phone / username)
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required','string'],
            'password' => ['required','string'],
            'remember' => ['sometimes','boolean'],
            'device_name' => ['sometimes','string','max:100'],
        ]);

        $user = User::query()
            ->where('email', $data['login'])
            ->orWhere('phone', $data['login'])
            ->orWhere('username', $data['login'])
            ->first();

        // message volontairement générique (sécurité)
        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Identifiants incorrects'],
            ]);
        }

        if (!$user->is_active) {
            abort(403, 'Compte désactivé');
        }

        // OPTION: limiter à 1 token par device
        // $user->tokens()->where('name', $data['device_name'] ?? 'api')->delete();

        $tokenName = $data['device_name']
            ?? (!empty($data['remember']) ? 'remember' : 'api');

        $token = $user->createToken($tokenName)->plainTextToken;
        $roles = $user->getRoleNames();
        $permissions = $user->getAllPermissions()->pluck('name');

        return response()->json([
            'data' => [
                'user' => $user->load('roles','permissions','pointOfSale'),
                'access_token' => $token,
                'token_type' => 'Bearer',
                'roles' => $roles,
                'permissions' => $permissions,
            ]
        ]);
    }

    /**
     * PROFIL CONNECTÉ
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user()->load('roles','permissions','pointOfSale'),
        ]);
    }

    /**
     * LOGOUT (token courant)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Déconnecté',
        ]);
    }

    /**
     * LOGOUT TOUS LES DEVICES (optionnel)
     */
    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Déconnecté sur tous les appareils',
        ]);
    }
}
