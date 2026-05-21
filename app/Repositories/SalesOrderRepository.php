<?php

namespace App\Repositories;

use App\Models\SalesOrder;
use Illuminate\Pagination\LengthAwarePaginator;

class SalesOrderRepository extends BaseRepository implements SalesOrderRepositoryInterface
{
    /**
     * SalesOrderRepository constructor.
     *
     * @param SalesOrder $model
     */
    public function __construct(SalesOrder $model)
    {
        parent::__construct($model);
    }

    /**
     * Filter and paginate sales orders.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function filterAndPaginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with(['user', 'items.product']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['order_number'])) {
            $query->where('order_number', 'like', "%{$filters['order_number']}%");
        }

        if (!empty($filters['customer_name'])) {
            $query->where('customer_name', 'like', "%{$filters['customer_name']}%");
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
