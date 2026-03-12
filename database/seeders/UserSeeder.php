<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        $sysadmin = User::create([
            'name' => 'Tresor M.',
            'username' => 'tremu',
            'phone' => '+243821755717',
            'email' => 'tremu.13or@gmail.com',
            'password' => Hash::make('p@ssword'),
            'is_active' => true,
        ]);
        $sysadmin->assignRole('ROLE_SYSADMIN');

        $admin = User::create([
            'name' => 'Tonton',
            'username' => 'admin',
            'phone' => '+243815615399',
            'email' => 'admin@bumstore.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('ROLE_ADMIN');

        $seller1 = User::create([
            'name' => 'Vendeur POS',
            'username' => 'vendeur1',
            'phone' => '+2438',
            'email' => 'seller1@bumstore.test',
            'password' => Hash::make('123456'),
            'is_active' => true,
            'point_of_sale_id' => 1,
        ]);
        $seller1->assignRole('ROLE_SELLER');

        $seller2 = User::create([
            'name' => 'Vendeur POS',
            'username' => 'vendeur2',
            'phone' => '+2439',
            'email' => 'seller@bumstore.test',
            'password' => Hash::make('123456'),
            'is_active' => true,
            'point_of_sale_id' => 2,
        ]);
        $seller2->assignRole('ROLE_SELLER');

        $stock = User::create([
            'name' => 'Gestionnaire Stock',
            'username' => 'gestionnaire',
            'phone' => '+2437',
            'email' => 'stock@bumstore.test',
            'password' => Hash::make('123456'),
            'is_active' => true,
        ]);
        $stock->assignRole('ROLE_STOCK_MANAGER');
    }
}
