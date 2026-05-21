<?php

namespace App\Repositories;

use App\Models\PurchaseOrder;
use Illuminate\Pagination\LengthAwarePaginator;

class PurchaseOrderRepository extends BaseRepository implements PurchaseOrderRepositoryInterface
{
    /**
     * PurchaseOrderRepository constructor.
     *
     * @param PurchaseOrder $model
     */
    public function __construct(PurchaseOrder $model)
    {
        parent::__construct($model);
    }

    /**
     * Filter and paginate purchase orders.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function filterAndPaginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with(['supplier', 'user', 'items.product']);

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['order_number'])) {
            $query->where('order_number', 'like', "%{$filters['order_number']}%");
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
