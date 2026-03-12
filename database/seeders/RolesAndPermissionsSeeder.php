<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'sale.view',
            'sale.create',
            'sale.update',
            'cash.manage',
            'stock.manage',
            'creditnote.manage',
            'journal.view',
            'journal.export',
            'user.manage',
            'product.manage',
        ];


        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $sysadmin = Role::firstOrCreate(['name' => 'ROLE_SYSADMIN','guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'ROLE_ADMIN','guard_name' => 'web']);
        $seller = Role::firstOrCreate(['name' => 'ROLE_SELLER','guard_name' => 'web']);
        $stock = Role::firstOrCreate(['name' => 'ROLE_STOCK_MANAGER','guard_name' => 'web']);

        $sysadmin->givePermissionTo(Permission::all());
        $admin->givePermissionTo(Permission::all());
        $seller->givePermissionTo(['sale.create','sale.view']);
        $stock->givePermissionTo(['stock.manage']);
    }
}
