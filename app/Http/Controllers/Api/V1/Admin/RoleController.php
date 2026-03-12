<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        return Role::with('permissions')->where('name','!=','ROLE_SYSADMIN')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','unique:roles,name'],
            'permissions' => ['array']
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);

        if (!empty($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return $role->load('permissions');
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => ['sometimes','unique:roles,name,'.$role->id],
            'permissions' => ['array']
        ]);

        $role->update($data);

        if (isset($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return $role->load('permissions');
    }

    public function destroy(Role $role)
    {
        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un rôle assigné'
            ], 422);
        }

        $role->delete();
        return response()->json(['message'=>'Rôle supprimé']);
    }
}
