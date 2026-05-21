<?php

namespace App\Repositories;

use App\Models\StockHistory;
use Illuminate\Pagination\LengthAwarePaginator;

class StockHistoryRepository extends BaseRepository implements StockHistoryRepositoryInterface
{
    /**
     * StockHistoryRepository constructor.
     *
     * @param StockHistory $model
     */
    public function __construct(StockHistory $model)
    {
        parent::__construct($model);
    }

    /**
     * Filter and paginate stock histories.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function filterAndPaginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with(['product', 'creator']);

        if (!empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['created_by'])) {
            $query->where('created_by', $filters['created_by']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
