<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitingAndVersioningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
    }

    /**
     * Test versioned routes prefix is accessible.
     */
    public function test_api_versioning_and_route_groups(): void
    {
        Category::factory()->create(['category_name' => 'Widget Category', 'status' => 'active']);

        // Versioned access
        $responseVersioned = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/categories');
        $responseVersioned->assertStatus(200)
                          ->assertJsonPath('success', true)
                          ->assertJsonStructure([
                              'success',
                              'message',
                              'data' => [
                                  '*' => [
                                      'id',
                                      'category_name',
                                      'description',
                                      'status'
                                  ]
                              ],
                              'errors'
                          ]);
    }

    /**
     * Test global API exceptions return clean, structured JSON structures.
     */
    public function test_global_exception_handler_json_format(): void
    {
        // 1. Validation exception structure (422)
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/categories', [
            'category_name' => '', // missing required fields
        ]);
        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'message' => 'The given data was invalid.',
                     'data' => null,
                 ])
                 ->assertJsonStructure(['success', 'message', 'data', 'errors' => ['category_name']]);

        // 2. ModelNotFoundException structure (404)
        $response = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/categories/9999');
        $response->assertStatus(404)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Endpoint or resource not found.',
                     'data' => null,
                     'errors' => null,
                 ]);

        // 3. Endpoint or RouteNotFound (404)
        $response = $this->actingAs($this->staff, 'sanctum')->getJson('/api/v1/nonexistent-route-path');
        $response->assertStatus(404)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Endpoint or resource not found.',
                     'data' => null,
                     'errors' => null,
                 ]);

        // 4. Authorization Policy Exception (403)
        $response = $this->actingAs($this->staff, 'sanctum')->postJson('/api/v1/categories', [
            'category_name' => 'Forbidden Category',
            'status' => 'active'
        ]);
        $response->assertStatus(403)
                 ->assertJson([
                     'success' => false,
                     'message' => 'This action is unauthorized.',
                     'data' => null,
                     'errors' => null,
                 ]);
    }
}
