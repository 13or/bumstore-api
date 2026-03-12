<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{

    public function roles(User $user)
    {
        return [
            'roles' => $user->roles->pluck('name'),
            'all_roles' => \Spatie\Permission\Models\Role::pluck('name')
        ];
    }
    public function syncRoles(Request $request, User $user)
    {
        $data = $request->validate([
            'roles' => ['array']
        ]);

        $user->syncRoles($data['roles'] ?? []);

        return $user->load('roles','permissions');
    }

    public function updatePermissions(Request $request, User $user)
    {
        $data = $request->validate([
            'permissions' => ['array']
        ]);

        $user->syncPermissions($data['permissions'] ?? []);

        return $user->load('roles','permissions');
    }
}
