<?php

namespace App\Services;

use App\Repositories\PurchaseOrderRepositoryInterface;
use App\Repositories\ProductRepositoryInterface;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class PurchaseOrderService
{
    protected PurchaseOrderRepositoryInterface $purchaseOrderRepo;
    protected ProductRepositoryInterface $productRepo;
    protected StockService $stockService;

    public function __construct(
        PurchaseOrderRepositoryInterface $purchaseOrderRepo,
        ProductRepositoryInterface $productRepo,
        StockService $stockService
    ) {
        $this->purchaseOrderRepo = $purchaseOrderRepo;
        $this->productRepo = $productRepo;
        $this->stockService = $stockService;
    }

    /**
     * Create a purchase order.
     *
     * @param int $userId
     * @param array $data
     * @return \App\Models\PurchaseOrder
     * @throws Exception
     */
    public function createPurchaseOrder(int $userId, array $data)
    {
        return DB::transaction(function () use ($userId, $data) {
            $status = $data['status'] ?? 'pending';

            // Generate unique order number: PO-YYYYMMDD-TIME
            $orderNumber = 'PO-' . date('Ymd') . '-' . time() . rand(10, 99);

            $purchaseOrder = $this->purchaseOrderRepo->create([
                'supplier_id' => $data['supplier_id'],
                'user_id' => $userId,
                'order_number' => $orderNumber,
                'purchase_date' => $data['purchase_date'],
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'total_amount' => 0.00, // Will calculate below
            ]);

            $totalAmount = 0.00;

            foreach ($data['items'] as $item) {
                // Ensure product exists
                $this->productRepo->findOrFail($item['product_id']);
                
                $itemTotal = $item['quantity'] * $item['price'];
                $totalAmount += $itemTotal;

                $purchaseOrder->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }

            $purchaseOrder->update(['total_amount' => $totalAmount]);

            Log::info("Purchase order created successfully.", [
                'purchase_order_id' => $purchaseOrder->id,
                'order_number' => $purchaseOrder->order_number,
                'status' => $status,
                'total_amount' => $totalAmount,
                'user_id' => $userId
            ]);

            // If created as completed, increase stock immediately
            if ($status === 'completed') {
                foreach ($purchaseOrder->items as $item) {
                    $this->stockService->addStock(
                        $item->product_id,
                        $item->quantity,
                        $userId,
                        "Received items from Purchase Order: {$purchaseOrder->order_number}"
                    );
                }
                Log::info("Stock automatically adjusted for completed purchase order.", [
                    'order_number' => $purchaseOrder->order_number,
                    'user_id' => $userId
                ]);
            }

            return $purchaseOrder->load(['supplier', 'user', 'items.product']);
        });
    }

    /**
     * Update a purchase order.
     *
     * @param int $id
     * @param int $userId
     * @param array $data
     * @return \App\Models\PurchaseOrder
     * @throws Exception
     */
    public function updatePurchaseOrder(int $id, int $userId, array $data)
    {
        return DB::transaction(function () use ($id, $userId, $data) {
            $purchaseOrder = $this->purchaseOrderRepo->findOrFail($id);
            $oldStatus = $purchaseOrder->status;

            // Prevent modifications if status is already final
            if (in_array($oldStatus, ['completed', 'cancelled'])) {
                Log::warning("Attempted to modify final purchase order.", [
                    'purchase_order_id' => $id,
                    'order_number' => $purchaseOrder->order_number,
                    'status' => $oldStatus,
                    'user_id' => $userId
                ]);
                throw new Exception("Cannot modify a {$oldStatus} purchase order.");
            }

            // Prepare update array
            $updateData = [];
            if (isset($data['supplier_id'])) $updateData['supplier_id'] = $data['supplier_id'];
            if (isset($data['purchase_date'])) $updateData['purchase_date'] = $data['purchase_date'];
            if (isset($data['notes'])) $updateData['notes'] = $data['notes'];
            if (isset($data['status'])) $updateData['status'] = $data['status'];

            $purchaseOrder->update($updateData);

            // Re-calculate and rebuild items if provided
            if (isset($data['items'])) {
                // Delete old items
                $purchaseOrder->items()->delete();

                $totalAmount = 0.00;
                foreach ($data['items'] as $item) {
                    $this->productRepo->findOrFail($item['product_id']);
                    
                    $itemTotal = $item['quantity'] * $item['price'];
                    $totalAmount += $itemTotal;

                    $purchaseOrder->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
                $purchaseOrder->update(['total_amount' => $totalAmount]);
            }

            $purchaseOrder->refresh();
            $newStatus = $purchaseOrder->status;

            Log::info("Purchase order updated successfully.", [
                'purchase_order_id' => $purchaseOrder->id,
                'order_number' => $purchaseOrder->order_number,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'total_amount' => $purchaseOrder->total_amount,
                'user_id' => $userId
            ]);

            // Trigger stock increase if transitioning to completed
            if ($oldStatus !== 'completed' && $newStatus === 'completed') {
                foreach ($purchaseOrder->items as $item) {
                    $this->stockService->addStock(
                        $item->product_id,
                        $item->quantity,
                        $userId,
                        "Received items from Purchase Order: {$purchaseOrder->order_number}"
                    );
                }
                Log::info("Stock automatically adjusted for transitioned purchase order.", [
                    'order_number' => $purchaseOrder->order_number,
                    'user_id' => $userId
                ]);
            }

            return $purchaseOrder->load(['supplier', 'user', 'items.product']);
        });
    }
}
