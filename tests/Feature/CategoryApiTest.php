<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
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
     * Test search, sorting, and pagination.
     */
    public function test_user_can_list_categories_with_search_sort_and_pagination(): void
    {
        Category::factory()->create(['category_name' => 'Aardvark Supplies', 'status' => 'active']);
        Category::factory()->create(['category_name' => 'Zebra Equipment', 'status' => 'inactive']);
        Category::factory()->create(['category_name' => 'Blue Widgets', 'status' => 'active']);

        // 1. Search filter
        $response = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/categories?search=Zebra');
        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.category_name', 'Zebra Equipment');

        // 2. Status filter
        $response = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/categories?status=active');
        $response->assertStatus(200)
                 ->assertJsonCount(2, 'data');

        // 3. Sorting ascending
        $response = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/categories?sort_by=category_name&sort_order=asc');
        $response->assertStatus(200)
                 ->assertJsonPath('data.0.category_name', 'Aardvark Supplies');

        // 4. Sorting descending
        $response = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/categories?sort_by=category_name&sort_order=desc');
        $response->assertStatus(200)
                 ->assertJsonPath('data.0.category_name', 'Zebra Equipment');
    }

    /**
     * Test role-based category creation.
     */
    public function test_category_creation_permissions_and_validation(): void
    {
        $payload = [
            'category_name' => 'Test Category',
            'description' => 'A sample category description',
            'status' => 'active',
        ];

        // 1. Staff cannot create (403)
        $response = $this->actingAs($this->staff, 'sanctum')->postJson('/api/v1/categories', $payload);
        $response->assertStatus(403);

        // 2. Manager can create (201)
        $response = $this->actingAs($this->manager, 'sanctum')->postJson('/api/v1/categories', $payload);
        $response->assertStatus(201)
                 ->assertJsonPath('data.category_name', 'Test Category');

        // 3. Validation - duplicate category name
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/categories', $payload);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['category_name']);
    }

    /**
     * Test category updates.
     */
    public function test_category_update_permissions(): void
    {
        $category = Category::factory()->create(['category_name' => 'Old Name']);

        // 1. Staff cannot update (403)
        $response = $this->actingAs($this->staff, 'sanctum')->putJson("/api/v1/categories/{$category->id}", [
            'category_name' => 'Staff New Name'
        ]);
        $response->assertStatus(403);

        // 2. Admin can update (200)
        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/categories/{$category->id}", [
            'category_name' => 'Admin New Name'
        ]);
        $response->assertStatus(200)
                 ->assertJsonPath('data.category_name', 'Admin New Name');
    }

    /**
     * Test category soft delete.
     */
    public function test_category_deletion_and_soft_delete(): void
    {
        $category = Category::factory()->create();

        // 1. Manager cannot delete (403)
        $response = $this->actingAs($this->manager, 'sanctum')->deleteJson("/api/v1/categories/{$category->id}");
        $response->assertStatus(403);

        // 2. Admin can delete (200)
        $response = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/categories/{$category->id}");
        $response->assertStatus(200);

        // Verify soft deletion
        $this->assertSoftDeleted('categories', [
            'id' => $category->id,
        ]);
    }
}
