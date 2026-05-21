<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\StockHistory;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Users with Roles
        $admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@inventory.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);

        $manager = User::create([
            'name' => 'Inventory Manager',
            'email' => 'manager@inventory.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);

        $staff = User::create([
            'name' => 'Floor Staff',
            'email' => 'staff@inventory.com',
            'password' => Hash::make('password'),
            'role' => 'staff',
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);

        // 2. Seed Categories
        $electronics = Category::create([
            'category_name' => 'Electronics',
            'description' => 'Gadgets, devices, and accessories.',
            'status' => 'active',
        ]);

        $furniture = Category::create([
            'category_name' => 'Furniture',
            'description' => 'Office and home furniture.',
            'status' => 'active',
        ]);

        $apparel = Category::create([
            'category_name' => 'Apparel',
            'description' => 'Clothing, footwear, and accessories.',
            'status' => 'active',
        ]);

        // 3. Seed Suppliers
        $supplier1 = Supplier::create([
            'supplier_name' => 'TechDistributors Inc.',
            'email' => 'alice@techdist.com',
            'phone' => '555-0199',
            'address' => '123 Silicon Valley Road, San Jose, CA',
            'gst_number' => '29AAAAA1111A1Z1',
        ]);

        $supplier2 = Supplier::create([
            'supplier_name' => 'ComfortFurniture Corp',
            'email' => 'bob@comfortfurn.com',
            'phone' => '555-0245',
            'address' => '456 Oakwood Ave, Grand Rapids, MI',
            'gst_number' => '29BBBBB2222B2Z2',
        ]);

        // 4. Seed Products
        $laptop = Product::create([
            'category_id' => $electronics->id,
            'supplier_id' => $supplier1->id,
            'product_name' => 'Enterprise Laptop',
            'sku' => 'EL-LPT01',
            'description' => 'High performance office laptop.',
            'selling_price' => 899.99,
            'purchase_price' => 650.00,
            'stock_quantity' => 25,
            'minimum_stock' => 5,
            'status' => 'active',
        ]);

        $monitor = Product::create([
            'category_id' => $electronics->id,
            'supplier_id' => $supplier1->id,
            'product_name' => '27-inch IPS Monitor',
            'sku' => 'EL-MON02',
            'description' => '4K office desktop display.',
            'selling_price' => 299.99,
            'purchase_price' => 190.00,
            'stock_quantity' => 15,
            'minimum_stock' => 3,
            'status' => 'active',
        ]);

        $chair = Product::create([
            'category_id' => $furniture->id,
            'supplier_id' => $supplier2->id,
            'product_name' => 'Ergonomic Office Chair',
            'sku' => 'FN-CHR10',
            'description' => 'Adjustable lumbar support mesh chair.',
            'selling_price' => 199.99,
            'purchase_price' => 120.00,
            'stock_quantity' => 8, // Low stock since alert is 10
            'minimum_stock' => 10,
            'status' => 'active',
        ]);

        // 5. Seed Stock Transactions (now Stock Histories)
        StockHistory::create([
            'product_id' => $laptop->id,
            'created_by' => $admin->id,
            'type' => 'IN',
            'quantity' => 25,
            'remarks' => 'Initial stock seeding',
        ]);

        StockHistory::create([
            'product_id' => $monitor->id,
            'created_by' => $manager->id,
            'type' => 'IN',
            'quantity' => 15,
            'remarks' => 'Initial stock seeding',
        ]);

        StockHistory::create([
            'product_id' => $chair->id,
            'created_by' => $staff->id,
            'type' => 'IN',
            'quantity' => 8,
            'remarks' => 'Initial stock seeding',
        ]);

        // 6. Seed Purchase Orders
        $po = PurchaseOrder::create([
            'supplier_id' => $supplier1->id,
            'user_id' => $admin->id,
            'order_number' => 'PO-20260520-001',
            'purchase_date' => '2026-05-20',
            'status' => 'completed',
            'total_amount' => 6500.00,
            'notes' => 'Seeded completed purchase order',
        ]);

        $po->items()->create([
            'product_id' => $laptop->id,
            'quantity' => 10,
            'price' => 650.00,
        ]);

        // 7. Seed Sales Orders
        $so = SalesOrder::create([
            'user_id' => $staff->id,
            'order_number' => 'SO-20260520-001',
            'order_date' => '2026-05-20',
            'customer_name' => 'Jane Smith',
            'customer_email' => 'jane.smith@example.com',
            'status' => 'completed',
            'total_amount' => 1799.98,
            'notes' => 'Seeded completed sales order',
        ]);

        $so->items()->create([
            'product_id' => $laptop->id,
            'quantity' => 2,
            'price' => 899.99,
        ]);

        // 8. Seed Large-Scale Randomized Mock Dataset via Factories
        // Generate additional categories & suppliers
        $randomCategories = Category::factory()->count(5)->create();
        $randomSuppliers = Supplier::factory()->count(5)->create();
        $allUsers = User::all();

        // Generate additional products
        Product::factory()->count(15)->create()->each(function ($product) use ($randomCategories, $randomSuppliers, $allUsers) {
            $product->update([
                'category_id' => $randomCategories->random()->id,
                'supplier_id' => $randomSuppliers->random()->id,
            ]);

            // Add some initial stock histories
            StockHistory::create([
                'product_id' => $product->id,
                'created_by' => $allUsers->random()->id,
                'type' => 'IN',
                'quantity' => $product->stock_quantity,
                'remarks' => 'Initial batch import',
            ]);
        });

        // Seed realistic Purchase Orders
        PurchaseOrder::factory()->count(10)->create()->each(function ($po) use ($allUsers, $randomSuppliers) {
            $po->update([
                'user_id' => $allUsers->random()->id,
                'supplier_id' => $randomSuppliers->random()->id,
            ]);

            // Create items
            $products = Product::inRandomOrder()->take(rand(1, 3))->get();
            $totalAmount = 0.00;
            foreach ($products as $product) {
                $qty = rand(5, 20);
                $price = $product->purchase_price;
                $po->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $price,
                ]);
                $totalAmount += $qty * $price;
            }
            $po->update(['total_amount' => $totalAmount]);
        });

        // Seed realistic Sales Orders
        SalesOrder::factory()->count(10)->create()->each(function ($so) use ($allUsers) {
            $so->update([
                'user_id' => $allUsers->random()->id,
            ]);

            // Create items
            $products = Product::inRandomOrder()->take(rand(1, 3))->get();
            $totalAmount = 0.00;
            foreach ($products as $product) {
                $qty = rand(1, 4);
                $price = $product->selling_price;
                $so->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $price,
                ]);
                $totalAmount += $qty * $price;
            }
            $so->update(['total_amount' => $totalAmount]);
        });
    }
}
