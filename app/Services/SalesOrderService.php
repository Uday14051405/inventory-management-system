<?php

namespace App\Services;

use App\Repositories\SalesOrderRepositoryInterface;
use App\Repositories\ProductRepositoryInterface;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class SalesOrderService
{
    protected SalesOrderRepositoryInterface $salesOrderRepo;
    protected ProductRepositoryInterface $productRepo;
    protected StockService $stockService;

    public function __construct(
        SalesOrderRepositoryInterface $salesOrderRepo,
        ProductRepositoryInterface $productRepo,
        StockService $stockService
    ) {
        $this->salesOrderRepo = $salesOrderRepo;
        $this->productRepo = $productRepo;
        $this->stockService = $stockService;
    }

    /**
     * Create a sales order.
     *
     * @param int $userId
     * @param array $data
     * @return \App\Models\SalesOrder
     * @throws Exception
     */
    public function createSalesOrder(int $userId, array $data)
    {
        return DB::transaction(function () use ($userId, $data) {
            $status = $data['status'] ?? 'pending';

            // 1. Verify stock availability first if creating as 'completed'
            if ($status === 'completed') {
                foreach ($data['items'] as $item) {
                    $product = $this->productRepo->findOrFail($item['product_id']);
                    if ($product->stock_quantity < $item['quantity']) {
                        Log::warning("Insufficient stock during Sales Order creation.", [
                            'product_id' => $item['product_id'],
                            'requested' => $item['quantity'],
                            'available' => $product->stock_quantity,
                            'user_id' => $userId
                        ]);
                        throw new Exception("Insufficient stock for product '{$product->product_name}'. Available: {$product->stock_quantity}, Requested: {$item['quantity']}");
                    }
                }
            }

            // 2. Generate unique order number: SO-YYYYMMDD-TIME
            $orderNumber = 'SO-' . date('Ymd') . '-' . time() . rand(10, 99);

            $salesOrder = $this->salesOrderRepo->create([
                'user_id' => $userId,
                'order_number' => $orderNumber,
                'order_date' => $data['order_date'],
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'total_amount' => 0.00, // Will calculate below
            ]);

            $totalAmount = 0.00;

            foreach ($data['items'] as $item) {
                $product = $this->productRepo->findOrFail($item['product_id']);
                
                $itemTotal = $item['quantity'] * $item['price'];
                $totalAmount += $itemTotal;

                $salesOrder->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);

                // 3. Deduct stock if creating as 'completed'
                if ($status === 'completed') {
                    $this->stockService->reduceStock(
                        $item['product_id'],
                        $item['quantity'],
                        $userId,
                        "Fulfillment of Sales Order: {$orderNumber}"
                    );
                }
            }

            $salesOrder->update(['total_amount' => $totalAmount]);

            Log::info("Sales order created successfully.", [
                'sales_order_id' => $salesOrder->id,
                'order_number' => $salesOrder->order_number,
                'status' => $status,
                'total_amount' => $totalAmount,
                'user_id' => $userId
            ]);

            return $salesOrder->load(['user', 'items.product']);
        });
    }

    /**
     * Update a sales order.
     *
     * @param int $id
     * @param int $userId
     * @param array $data
     * @return \App\Models\SalesOrder
     * @throws Exception
     */
    public function updateSalesOrder(int $id, int $userId, array $data)
    {
        return DB::transaction(function () use ($id, $userId, $data) {
            $salesOrder = $this->salesOrderRepo->findOrFail($id);
            $oldStatus = $salesOrder->status;

            // Prevent modifications if status is already final
            if (in_array($oldStatus, ['completed', 'cancelled'])) {
                Log::warning("Attempted to modify a finalized sales order.", [
                    'sales_order_id' => $id,
                    'order_number' => $salesOrder->order_number,
                    'status' => $oldStatus,
                    'user_id' => $userId
                ]);
                throw new Exception("Cannot modify a {$oldStatus} sales order.");
            }

            // Prepare update array
            $updateData = [];
            if (isset($data['customer_name'])) $updateData['customer_name'] = $data['customer_name'];
            if (isset($data['customer_email'])) $updateData['customer_email'] = $data['customer_email'];
            if (isset($data['order_date'])) $updateData['order_date'] = $data['order_date'];
            if (isset($data['notes'])) $updateData['notes'] = $data['notes'];
            if (isset($data['status'])) $updateData['status'] = $data['status'];

            $salesOrder->update($updateData);

            // Re-calculate and rebuild items if provided
            if (isset($data['items'])) {
                // Delete old items
                $salesOrder->items()->delete();

                $totalAmount = 0.00;
                foreach ($data['items'] as $item) {
                    $this->productRepo->findOrFail($item['product_id']);
                    
                    $itemTotal = $item['quantity'] * $item['price'];
                    $totalAmount += $itemTotal;

                    $salesOrder->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
                $salesOrder->update(['total_amount' => $totalAmount]);
            }

            $salesOrder->refresh();
            $newStatus = $salesOrder->status;

            Log::info("Sales order updated successfully.", [
                'sales_order_id' => $salesOrder->id,
                'order_number' => $salesOrder->order_number,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'total_amount' => $salesOrder->total_amount,
                'user_id' => $userId
            ]);

            // Trigger stock reduction if transitioning to completed
            if ($oldStatus !== 'completed' && $newStatus === 'completed') {
                // Verify stock availability first
                foreach ($salesOrder->items as $item) {
                    $product = $this->productRepo->findOrFail($item->product_id);
                    if ($product->stock_quantity < $item->quantity) {
                        Log::warning("Insufficient stock during Sales Order transition to completed.", [
                            'order_number' => $salesOrder->order_number,
                            'product_id' => $item->product_id,
                            'requested' => $item->quantity,
                            'available' => $product->stock_quantity,
                            'user_id' => $userId
                        ]);
                        throw new Exception("Insufficient stock for product '{$product->product_name}'. Available: {$product->stock_quantity}, Requested: {$item->quantity}");
                    }
                }

                // Actually reduce stock
                foreach ($salesOrder->items as $item) {
                    $this->stockService->reduceStock(
                        $item->product_id,
                        $item->quantity,
                        $userId,
                        "Fulfillment of Sales Order: {$salesOrder->order_number}"
                    );
                }

                Log::info("Stock automatically adjusted for completed sales order.", [
                    'order_number' => $salesOrder->order_number,
                    'user_id' => $userId
                ]);
            }

            return $salesOrder->load(['user', 'items.product']);
        });
    }
}
