<?php

namespace Database\Factories;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    protected $model = PurchaseOrder::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'user_id' => User::factory(),
            'order_number' => 'PO-' . $this->faker->unique()->numerify('##########'),
            'purchase_date' => $this->faker->date(),
            'status' => $this->faker->randomElement(['pending', 'ordered', 'completed', 'cancelled']),
            'total_amount' => $this->faker->randomFloat(2, 100, 5000),
            'notes' => $this->faker->sentence(),
        ];
    }
}
