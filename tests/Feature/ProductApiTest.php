<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manager;
    protected User $staff;
    protected Category $category;
    protected Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->category = Category::factory()->create();
        $this->supplier = Supplier::factory()->create();
    }

    /**
     * Test Admin can perform CRUD actions.
     */
    public function test_admin_can_perform_all_crud_actions(): void
    {
        // 1. Create
        $payload = [
            'category_id' => $this->category->id,
            'supplier_id' => $this->supplier->id,
            'product_name' => 'Admin Laptop',
            'sku' => 'SKU-ADMIN',
            'purchase_price' => 450.00,
            'selling_price' => 599.99,
            'stock_quantity' => 10,
            'minimum_stock' => 2,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/products', $payload);
        $response->assertStatus(201);
        $productId = $response->json('data.id');

        // 2. Read
        $response = $this->actingAs($this->admin, 'sanctum')->getJson("/api/v1/products/{$productId}");
        $response->assertStatus(200)->assertJsonPath('data.product_name', 'Admin Laptop');

        // 3. Update
        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/products/{$productId}", [
            'product_name' => 'Updated Laptop',
        ]);
        $response->assertStatus(200)->assertJsonPath('data.product_name', 'Updated Laptop');

        // 4. Delete (Soft delete)
        $response = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/products/{$productId}");
        $response->assertStatus(200);

        // Should still exist in database but soft deleted (deleted_at is not null)
        $this->assertDatabaseHas('products', [
            'id' => $productId,
        ]);
        $this->assertNotNull(Product::withTrashed()->find($productId)->deleted_at);

        // 5. Restore
        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/products/{$productId}/restore");
        $response->assertStatus(200);
        $this->assertNull(Product::find($productId)->deleted_at);
    }

    /**
     * Test Manager can create/update but not delete.
     */
    public function test_manager_permissions(): void
    {
        // 1. Create
        $payload = [
            'category_id' => $this->category->id,
            'supplier_id' => $this->supplier->id,
            'product_name' => 'Manager Monitor',
            'sku' => 'SKU-MGR',
            'purchase_price' => 150.00,
            'selling_price' => 199.99,
            'stock_quantity' => 5,
            'minimum_stock' => 1,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->manager, 'sanctum')->postJson('/api/v1/products', $payload);
        $response->assertStatus(201);
        $productId = $response->json('data.id');

        // 2. Update
        $response = $this->actingAs($this->manager, 'sanctum')->putJson("/api/v1/products/{$productId}", [
            'product_name' => 'Updated Monitor',
        ]);
        $response->assertStatus(200);

        // 3. Delete (Should fail - 403)
        $response = $this->actingAs($this->manager, 'sanctum')->deleteJson("/api/v1/products/{$productId}");
        $response->assertStatus(403);
    }

    /**
     * Test Staff can read but not write.
     */
    public function test_staff_permissions(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'supplier_id' => $this->supplier->id,
        ]);

        // 1. View List (Should succeed)
        $response = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/products');
        $response->assertStatus(200);

        // 2. View Single (Should succeed)
        $response = $this->actingAs($this->staff, 'sanctum')->getJson("/api/v1/products/{$product->id}");
        $response->assertStatus(200);

        // 3. Create (Should fail - 403)
        $payload = [
            'category_id' => $this->category->id,
            'supplier_id' => $this->supplier->id,
            'product_name' => 'Staff Product',
            'sku' => 'SKU-STAFF',
            'purchase_price' => 5.00,
            'selling_price' => 10.00,
            'status' => 'active',
        ];
        $response = $this->actingAs($this->staff, 'sanctum')->postJson('/api/v1/products', $payload);
        $response->assertStatus(403);

        // 4. Update (Should fail - 403)
        $response = $this->actingAs($this->staff, 'sanctum')->putJson("/api/v1/products/{$product->id}", [
            'product_name' => 'Staff Edit',
        ]);
        $response->assertStatus(403);

        // 5. Delete (Should fail - 403)
        $response = $this->actingAs($this->staff, 'sanctum')->deleteJson("/api/v1/products/{$product->id}");
        $response->assertStatus(403);
    }

    /**
     * Test product filtering and searching.
     */
    public function test_product_filtering_searching_sorting(): void
    {
        $cat1 = Category::factory()->create();
        $cat2 = Category::factory()->create();

        $sup1 = Supplier::factory()->create();
        $sup2 = Supplier::factory()->create();

        // 1. Regular Product
        Product::factory()->create([
            'category_id' => $cat1->id,
            'supplier_id' => $sup1->id,
            'product_name' => 'Alpha Gadget',
            'sku' => 'SKU-ALPHA',
            'stock_quantity' => 50,
            'minimum_stock' => 10,
        ]);

        // 2. Low stock Product
        Product::factory()->create([
            'category_id' => $cat2->id,
            'supplier_id' => $sup2->id,
            'product_name' => 'Beta Widgets',
            'sku' => 'SKU-BETA',
            'stock_quantity' => 3,
            'minimum_stock' => 5,
        ]);

        // Filter by category
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/products?category_id={$cat1->id}");
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product_name', 'Alpha Gadget');

        // Filter by supplier
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/products?supplier_id={$sup2->id}");
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product_name', 'Beta Widgets');

        // Filter by low stock
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/products?low_stock=true");
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product_name', 'Beta Widgets');

        // Search by keyword
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/products?search=alpha");
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product_name', 'Alpha Gadget');
    }
}
