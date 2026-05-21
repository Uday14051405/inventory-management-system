<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cost = $this->faker->randomFloat(2, 5, 200);
        $price = $cost * $this->faker->randomFloat(2, 1.2, 2.0); // Price is cost markup

        return [
            'category_id' => Category::factory(),
            'supplier_id' => Supplier::factory(),
            'product_name' => ucwords($this->faker->words(3, true)),
            'sku' => strtoupper($this->faker->unique()->lexify('???-????')),
            'description' => $this->faker->paragraph(),
            'purchase_price' => round($cost, 2),
            'selling_price' => round($price, 2),
            'stock_quantity' => $this->faker->numberBetween(10, 150),
            'minimum_stock' => 15,
            'status' => 'active',
        ];
    }
}
