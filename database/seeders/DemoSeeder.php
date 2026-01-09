<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Seed demo data for testing.
     * 
     * Creates 2 tenants with users and products for easy API testing.
     */
    public function run(): void
    {
        // Tenant 1: Coffee Shop
        $tenant1 = \App\Models\Tenant::create([
            'name' => 'Coffee Shop Demo',
            'slug' => 'coffee-shop',
            'is_active' => true,
        ]);

        $owner1 = \App\Models\User::create([
            'tenant_id' => $tenant1->id,
            'name' => 'Coffee Owner',
            'email' => 'owner@coffeeshop.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        $staff1 = \App\Models\User::create([
            'tenant_id' => $tenant1->id,
            'name' => 'Coffee Staff',
            'email' => 'staff@coffeeshop.com',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);

        \App\Models\Product::create([
            'tenant_id' => $tenant1->id,
            'name' => 'Espresso',
            'sku' => 'COFFEE-001',
            'price' => 3.50,
            'stock_quantity' => 100,
            'low_stock_threshold' => 20,
        ]);

        \App\Models\Product::create([
            'tenant_id' => $tenant1->id,
            'name' => 'Cappuccino',
            'sku' => 'COFFEE-002',
            'price' => 4.50,
            'stock_quantity' => 80,
            'low_stock_threshold' => 15,
        ]);

        \App\Models\Product::create([
            'tenant_id' => $tenant1->id,
            'name' => 'Croissant',
            'sku' => 'FOOD-001',
            'price' => 2.50,
            'stock_quantity' => 50,
            'low_stock_threshold' => 10,
        ]);

        // Tenant 2: Electronics Store
        $tenant2 = \App\Models\Tenant::create([
            'name' => 'Tech Store Demo',
            'slug' => 'tech-store',
            'is_active' => true,
        ]);

        $owner2 = \App\Models\User::create([
            'tenant_id' => $tenant2->id,
            'name' => 'Tech Owner',
            'email' => 'owner@techstore.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        \App\Models\Product::create([
            'tenant_id' => $tenant2->id,
            'name' => 'Laptop',
            'sku' => 'TECH-001',
            'price' => 999.99,
            'stock_quantity' => 25,
            'low_stock_threshold' => 5,
        ]);

        \App\Models\Product::create([
            'tenant_id' => $tenant2->id,
            'name' => 'Wireless Mouse',
            'sku' => 'TECH-002',
            'price' => 29.99,
            'stock_quantity' => 150,
            'low_stock_threshold' => 30,
        ]);

        $this->command->info('Demo data created successfully!');
        $this->command->info('');
        $this->command->info('Tenant 1 (ID: ' . $tenant1->id . '): Coffee Shop');
        $this->command->info('  Owner: owner@coffeeshop.com / password');
        $this->command->info('  Staff: staff@coffeeshop.com / password');
        $this->command->info('');
        $this->command->info('Tenant 2 (ID: ' . $tenant2->id . '): Tech Store');
        $this->command->info('  Owner: owner@techstore.com / password');
    }
}
