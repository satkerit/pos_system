<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Outlet;
use App\Models\Category;
use App\Models\Product;
use App\Models\OutletProduct;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles & Permissions
        $ownerRole = Role::create(['name' => 'Owner']);
        $managerRole = Role::create(['name' => 'Manager']);
        $cashierRole = Role::create(['name' => 'Cashier']);

        // 2. Outlets
        $outlet1 = Outlet::create([
            'owner_id' => 1, // Will be assigned to owner user
            'name' => 'Moka Central Jakarta',
            'slug' => 'moka-central-jakarta',
            'address' => 'Jl. Sudirman No. 123, Jakarta Pusat',
            'phone' => '021-123456',
        ]);

        $outlet2 = Outlet::create([
            'owner_id' => 1,
            'name' => 'Moka South Jakarta',
            'slug' => 'moka-south-jakarta',
            'address' => 'Jl. Senopati No. 45, Jakarta Selatan',
            'phone' => '021-654321',
        ]);

        // 3. Users
        $owner = User::create([
            'name' => 'Budi Owner',
            'email' => 'owner@moka.com',
            'password' => bcrypt('password'),
            'outlet_id' => null, // Owner can see all
        ]);
        $owner->assignRole($ownerRole);

        // Assign owner_id to outlets
        $outlet1->update(['owner_id' => $owner->id]);
        $outlet2->update(['owner_id' => $owner->id]);

        $manager = User::create([
            'name' => 'Siti Manager',
            'email' => 'manager@moka.com',
            'password' => bcrypt('password'),
            'outlet_id' => $outlet1->id,
        ]);
        $manager->assignRole($managerRole);

        $cashier = User::create([
            'name' => 'Andi Cashier',
            'email' => 'cashier@moka.com',
            'password' => bcrypt('password'),
            'outlet_id' => $outlet1->id,
        ]);
        $cashier->assignRole($cashierRole);

        // 4. Categories
        $coffee = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $pastry = Category::create(['name' => 'Pastry', 'slug' => 'pastry']);
        $nonCoffee = Category::create(['name' => 'Non-Coffee', 'slug' => 'non-coffee']);

        // 5. Products
        $products = [
            [
                'category_id' => $coffee->id,
                'name' => 'Kopi Susu Gula Aren',
                'sku' => 'COF-001',
                'barcode' => '899123456701',
                'price' => 20000,
                'cost' => 8000
            ],
            [
                'category_id' => $coffee->id,
                'name' => 'Iced Americano',
                'sku' => 'COF-002',
                'barcode' => '899123456702',
                'price' => 18000,
                'cost' => 5000
            ],
            [
                'category_id' => $pastry->id,
                'name' => 'Croissant Chocolate',
                'sku' => 'PAS-001',
                'barcode' => '899123456703',
                'price' => 25000,
                'cost' => 12000
            ],
            [
                'category_id' => $nonCoffee->id,
                'name' => 'Matcha Latte',
                'sku' => 'NON-001',
                'barcode' => '899123456704',
                'price' => 22000,
                'cost' => 10000
            ],
        ];

        foreach ($products as $pData) {
            $product = Product::create([
                'category_id' => $pData['category_id'],
                'name' => $pData['name'],
                'sku' => $pData['sku'],
                'barcode' => $pData['barcode'],
                'is_active' => true,
            ]);

            // Assign to Outlet 1
            OutletProduct::create([
                'outlet_id' => $outlet1->id,
                'product_id' => $product->id,
                'stock' => 50,
                'cost_price' => $pData['cost'],
                'selling_price' => $pData['price'],
                'low_stock_threshold' => 5,
            ]);

            // Assign to Outlet 2 (with different price/stock)
            OutletProduct::create([
                'outlet_id' => $outlet2->id,
                'product_id' => $product->id,
                'stock' => 30,
                'cost_price' => $pData['cost'],
                'selling_price' => $pData['price'] + 2000, // Slightly more expensive in south jakarta
                'low_stock_threshold' => 5,
            ]);
        }
    }
}
