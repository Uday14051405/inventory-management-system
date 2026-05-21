<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\StockHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStockTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected Category $category;
    protected Product $product;
    protected Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->category = Category::factory()->create();
        $this->product = Product::factory()->create([
            'category_id' => $this->category->id,
            'stock_quantity' => 10,
        ]);
        $this->supplier = Supplier::factory()->create();
    }

    /**
     * Test stock addition and reduction.
     */
    public function test_stock_add_and_reduce(): void
    {
        // 1. Stock Add
        $payload = [
            'product_id' => $this->product->id,
            'quantity' => 5,
            'remarks' => 'Restocking'
        ];

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/stock/add', $payload);
        $response->assertStatus(201);
        
        $this->product->refresh();
        $this->assertEquals(15, $this->product->stock_quantity);

        // Assert history entry exists
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->product->id,
            'quantity' => 5,
            'type' => 'IN',
            'remarks' => 'Restocking',
            'created_by' => $this->admin->id
        ]);

        // 2. Stock Reduce
        $payload = [
            'product_id' => $this->product->id,
            'quantity' => 3,
            'remarks' => 'Damaged'
        ];

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/stock/reduce', $payload);
        $response->assertStatus(201);
        
        $this->product->refresh();
        $this->assertEquals(12, $this->product->stock_quantity);

        // Assert history entry exists
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->product->id,
            'quantity' => 3,
            'type' => 'OUT',
            'remarks' => 'Damaged',
            'created_by' => $this->admin->id
        ]);

        // 3. Stock Reduce (Insufficient Stock)
        $payload = [
            'product_id' => $this->product->id,
            'quantity' => 100,
            'remarks' => 'Oversell'
        ];

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/stock/reduce', $payload);
        $response->assertStatus(400); // Fails due to insufficient stock exception
        
        $this->product->refresh();
        $this->assertEquals(12, $this->product->stock_quantity); // Stock remains unchanged
    }

    /**
     * Test stock add/reduce validation constraints.
     */
    public function test_stock_action_validation(): void
    {
        // Zero quantity addition
        $payload = [
            'product_id' => $this->product->id,
            'quantity' => 0,
        ];
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/stock/add', $payload);
        $response->assertStatus(422)->assertJsonValidationErrors(['quantity']);

        // Negative quantity reduction
        $payload = [
            'product_id' => $this->product->id,
            'quantity' => -5,
        ];
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/stock/reduce', $payload);
        $response->assertStatus(422)->assertJsonValidationErrors(['quantity']);
    }

    /**
     * Test Purchase Order lifecycle.
     */
    public function test_purchase_order_lifecycle(): void
    {
        // 1. Create Purchase Order (status: pending, stock not affected)
        $payload = [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => '2026-05-20',
            'notes' => 'Urgent replenishment',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 10,
                    'price' => 50.00
                ]
            ]
        ];

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/purchase-orders', $payload);
        $response->assertStatus(201);
        $orderId = $response->json('data.id');

        $this->product->refresh();
        $this->assertEquals(10, $this->product->stock_quantity); // Stock remains 10

        // 2. Read Purchase Order Details
        $response = $this->actingAs($this->admin, 'sanctum')->getJson("/api/v1/purchase-orders/{$orderId}");
        $response->assertStatus(200)
                 ->assertJsonPath('data.purchase_date', '2026-05-20')
                 ->assertJsonPath('data.items.0.price', '50.00');

        // 3. Update Purchase Order (Change quantity of items)
        $updatePayload = [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => '2026-05-21',
            'notes' => 'Updated replenishment notes',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 15,
                    'price' => 45.00
                ]
            ]
        ];
        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/purchase-orders/{$orderId}", $updatePayload);
        $response->assertStatus(200);

        // 4. Transition status to completed (stock should increase)
        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/purchase-orders/{$orderId}", [
            'status' => 'completed'
        ]);
        $response->assertStatus(200);

        $this->product->refresh();
        $this->assertEquals(25, $this->product->stock_quantity); // Stock increases by 15 (10 + 15 = 25)

        // Assert history logged
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->product->id,
            'quantity' => 15,
            'type' => 'IN',
            'created_by' => $this->admin->id
        ]);

        // 5. Try updating a completed purchase order (should fail)
        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/v1/purchase-orders/{$orderId}", [
            'notes' => 'Cannot change this'
        ]);
        $response->assertStatus(400);

        // 6. Try deleting a completed purchase order (should fail)
        $response = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/purchase-orders/{$orderId}");
        $response->assertStatus(400);
    }

    /**
     * Test Sales Order lifecycle.
     */
    public function test_sales_order_fulfillment(): void
    {
        // Reset stock to 10
        $this->product->update(['stock_quantity' => 10]);

        // 1. Create Sales Order pending (stock should not decrease)
        $payload = [
            'customer_name' => 'John Client',
            'customer_email' => 'john@client.com',
            'order_date' => '2026-05-20',
            'status' => 'pending',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 4,
                    'price' => 100.00
                ]
            ]
        ];

        $response = $this->actingAs($this->staff, 'sanctum')->postJson('/api/v1/sales-orders', $payload);
        $response->assertStatus(201);
        $orderId = $response->json('data.id');

        $this->product->refresh();
        $this->assertEquals(10, $this->product->stock_quantity); // Stock remains 10

        // 2. Read Sales Order Details
        $response = $this->actingAs($this->staff, 'sanctum')->getJson("/api/v1/sales-orders/{$orderId}");
        $response->assertStatus(200)
                 ->assertJsonPath('data.order_date', '2026-05-20')
                 ->assertJsonPath('data.items.0.price', '100.00');

        // 3. Update Sales Order
        $updatePayload = [
            'customer_name' => 'Jane Client',
            'order_date' => '2026-05-21',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 6,
                    'price' => 95.00
                ]
            ]
        ];
        $response = $this->actingAs($this->staff, 'sanctum')->putJson("/api/v1/sales-orders/{$orderId}", $updatePayload);
        $response->assertStatus(200);

        // 4. Try transitioning status to completed with insufficient stock (quantity 6 is fine, but let's lower product stock first to force failure)
        $this->product->update(['stock_quantity' => 2]);
        $response = $this->actingAs($this->staff, 'sanctum')->putJson("/api/v1/sales-orders/{$orderId}", [
            'status' => 'completed'
        ]);
        $response->assertStatus(400); // Insufficient stock

        // 5. Restore product stock and transition to completed successfully
        $this->product->update(['stock_quantity' => 10]);
        $response = $this->actingAs($this->staff, 'sanctum')->putJson("/api/v1/sales-orders/{$orderId}", [
            'status' => 'completed'
        ]);
        $response->assertStatus(200);

        $this->product->refresh();
        $this->assertEquals(4, $this->product->stock_quantity); // Stock decreased: 10 - 6 = 4

        // Assert history logged
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->product->id,
            'quantity' => 6,
            'type' => 'OUT',
            'created_by' => $this->staff->id
        ]);

        // 6. Try updating a completed sales order (should fail)
        $response = $this->actingAs($this->staff, 'sanctum')->putJson("/api/v1/sales-orders/{$orderId}", [
            'notes' => 'Cannot change this'
        ]);
        $response->assertStatus(400);

        // 7. Try deleting a completed sales order (should fail)
        $response = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/v1/sales-orders/{$orderId}");
        $response->assertStatus(400);
    }
}
