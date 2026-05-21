<?php

namespace App\Services;

use App\Repositories\ProductRepositoryInterface;
use App\Repositories\StockHistoryRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class StockService
{
    protected ProductRepositoryInterface $productRepo;
    protected StockHistoryRepositoryInterface $historyRepo;

    public function __construct(
        ProductRepositoryInterface $productRepo,
        StockHistoryRepositoryInterface $historyRepo
    ) {
        $this->productRepo = $productRepo;
        $this->historyRepo = $historyRepo;
    }

    /**
     * Add stock to a product and record a stock history entry.
     *
     * @param int $productId
     * @param int $quantity
     * @param int $userId
     * @param string|null $remarks
     * @return \App\Models\StockHistory
     * @throws Exception
     */
    public function addStock(int $productId, int $quantity, int $userId, ?string $remarks = null)
    {
        if ($quantity <= 0) {
            throw new Exception("Quantity must be greater than zero.");
        }

        return DB::transaction(function () use ($productId, $quantity, $userId, $remarks) {
            $product = $this->productRepo->findOrFail($productId);

            $product->stock_quantity += $quantity;
            $product->save();

            Log::info("Stock added successfully.", [
                'product_id' => $productId,
                'product_name' => $product->product_name,
                'quantity' => $quantity,
                'new_stock' => $product->stock_quantity,
                'user_id' => $userId,
                'remarks' => $remarks
            ]);

            return $this->historyRepo->create([
                'product_id' => $productId,
                'quantity' => $quantity,
                'type' => 'IN',
                'remarks' => $remarks ?? 'Stock added',
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Reduce stock of a product and record a stock history entry.
     *
     * @param int $productId
     * @param int $quantity
     * @param int $userId
     * @param string|null $remarks
     * @return \App\Models\StockHistory
     * @throws Exception
     */
    public function reduceStock(int $productId, int $quantity, int $userId, ?string $remarks = null)
    {
        if ($quantity <= 0) {
            throw new Exception("Quantity must be greater than zero.");
        }

        return DB::transaction(function () use ($productId, $quantity, $userId, $remarks) {
            $product = $this->productRepo->findOrFail($productId);

            if ($product->stock_quantity < $quantity) {
                Log::warning("Failed to reduce stock: Insufficient availability.", [
                    'product_id' => $productId,
                    'product_name' => $product->product_name,
                    'requested_quantity' => $quantity,
                    'available_stock' => $product->stock_quantity,
                    'user_id' => $userId
                ]);
                throw new Exception("Insufficient stock for product: {$product->product_name}. Available: {$product->stock_quantity}, Requested: {$quantity}");
            }

            $product->stock_quantity -= $quantity;
            $product->save();

            Log::info("Stock reduced successfully.", [
                'product_id' => $productId,
                'product_name' => $product->product_name,
                'quantity' => $quantity,
                'new_stock' => $product->stock_quantity,
                'user_id' => $userId,
                'remarks' => $remarks
            ]);

            return $this->historyRepo->create([
                'product_id' => $productId,
                'quantity' => $quantity,
                'type' => 'OUT',
                'remarks' => $remarks ?? 'Stock reduced',
                'created_by' => $userId,
            ]);
        });
    }
}
