<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manager;
    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create(['role' => 'staff']);
    }

    /**
     * Test Admin can perform all CRUD and restore actions on Suppliers.
     */
    public function test_admin_can_perform_all_crud_and_restore(): void
    {
        // 1. Create Supplier
        $payload = [
            'supplier_name' => 'Acme Distributing',
            'email' => 'contact@acme.com',
            'phone' => '123-456-7890',
            'address' => '123 Acme Way, Las Vegas, NV',
            'gst_number' => '29AAAAA1111A1Z1',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/suppliers', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.supplier_name', 'Acme Distributing')
            ->assertJsonPath('data.gst_number', '29AAAAA1111A1Z1');

        $supplierId = $response->json('data.id');

        // 2. Read Single Supplier (includes products empty list by default)
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/suppliers/{$supplierId}");

        $response->assertStatus(200)
            ->assertJsonPath('data.supplier_name', 'Acme Distributing')
            ->assertJsonStructure(['data' => ['id', 'supplier_name', 'products']]);

        // 3. Update Supplier
        $updatePayload = [
            'supplier_name' => 'Acme Distributing Corp',
            'email' => 'contact@acme.com', // same email should be allowed for update
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/suppliers/{$supplierId}", $updatePayload);

        $response->assertStatus(200)
            ->assertJsonPath('data.supplier_name', 'Acme Distributing Corp');

        // 4. Delete Supplier (Soft delete)
        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/suppliers/{$supplierId}");

        $response->assertStatus(200);

        // Verify supplier is soft-deleted
        $this->assertSoftDeleted('suppliers', ['id' => $supplierId]);

        // 5. Restore Supplier
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/suppliers/{$supplierId}/restore");

        $response->assertStatus(200)
            ->assertJsonPath('data.supplier_name', 'Acme Distributing Corp');

        $this->assertDatabaseHas('suppliers', ['id' => $supplierId, 'deleted_at' => null]);
    }

    /**
     * Test Manager can create and update but not delete.
     */
    public function test_manager_permissions(): void
    {
        $supplier = Supplier::factory()->create();

        // Manager Create
        $payload = [
            'supplier_name' => 'Tech Supply',
            'email' => 'tech@supply.com',
            'gst_number' => '29BBBBB2222B2Z2',
        ];

        $response = $this->actingAs($this->manager, 'sanctum')
            ->postJson('/api/v1/suppliers', $payload);
        $response->assertStatus(201);

        // Manager Update
        $response = $this->actingAs($this->manager, 'sanctum')
            ->putJson("/api/v1/suppliers/{$supplier->id}", ['supplier_name' => 'New Name']);
        $response->assertStatus(200);

        // Manager Delete (Should fail)
        $response = $this->actingAs($this->manager, 'sanctum')
            ->deleteJson("/api/v1/suppliers/{$supplier->id}");
        $response->assertStatus(403);
    }

    /**
     * Test Staff can read but cannot write.
     */
    public function test_staff_permissions(): void
    {
        $supplier = Supplier::factory()->create();

        // Staff View List (Succeeds)
        $response = $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/v1/suppliers');
        $response->assertStatus(200);

        // Staff View Single (Succeeds)
        $response = $this->actingAs($this->staff, 'sanctum')
            ->getJson("/api/v1/suppliers/{$supplier->id}");
        $response->assertStatus(200);

        // Staff Create (Fails)
        $response = $this->actingAs($this->staff, 'sanctum')
            ->postJson('/api/v1/suppliers', [
                'supplier_name' => 'Unauthorized Supply',
                'email' => 'unauth@supply.com',
            ]);
        $response->assertStatus(403);

        // Staff Update (Fails)
        $response = $this->actingAs($this->staff, 'sanctum')
            ->putJson("/api/v1/suppliers/{$supplier->id}", ['supplier_name' => 'New Name']);
        $response->assertStatus(403);

        // Staff Delete (Fails)
        $response = $this->actingAs($this->staff, 'sanctum')
            ->deleteJson("/api/v1/suppliers/{$supplier->id}");
        $response->assertStatus(403);
    }

    /**
     * Test email and GST validations.
     */
    public function test_validations(): void
    {
        $existingSupplier = Supplier::factory()->create([
            'email' => 'duplicate@email.com',
            'gst_number' => '29AAAAA1111A1Z1',
        ]);

        // Duplicate Email validation
        $payload = [
            'supplier_name' => 'Unique Company',
            'email' => 'duplicate@email.com',
            'gst_number' => '29BBBBB2222B2Z2',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/suppliers', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');

        // Invalid GST Number format validation
        $payload = [
            'supplier_name' => 'Another Company',
            'email' => 'another@company.com',
            'gst_number' => 'INVALID-GST-1234',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/suppliers', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors('gst_number');
    }

    /**
     * Test searching and sorting.
     */
    public function test_searching_and_sorting(): void
    {
        Supplier::factory()->create([
            'supplier_name' => 'Alpha Suppliers',
            'email' => 'alpha@suppliers.com',
            'gst_number' => '29AAAAA1111A1Z1',
        ]);

        Supplier::factory()->create([
            'supplier_name' => 'Beta Logistics',
            'email' => 'beta@logistics.com',
            'gst_number' => '29BBBBB2222B2Z2',
        ]);

        // 1. Search by Name
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/suppliers?search=Alpha');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.supplier_name', 'Alpha Suppliers');

        // 2. Search by GST
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/suppliers?search=29BBBBB');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.supplier_name', 'Beta Logistics');

        // 3. Sort by Name Desc
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/suppliers?sort_by=supplier_name&sort_order=desc');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.supplier_name', 'Beta Logistics')
            ->assertJsonPath('data.1.supplier_name', 'Alpha Suppliers');
    }

    /**
     * Test that soft deleting a Supplier nulls out supplier_id on associated products.
     */
    public function test_soft_deletes_nullify_product_supplier_id(): void
    {
        $supplier = Supplier::factory()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'supplier_id' => $supplier->id,
            'category_id' => $category->id,
        ]);

        $this->assertEquals($supplier->id, $product->supplier_id);

        // Delete Supplier
        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/suppliers/{$supplier->id}");

        $response->assertStatus(200);

        // Assert Product supplier_id is set to null
        $product->refresh();
        $this->assertNull($product->supplier_id);
    }
}
