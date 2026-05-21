<?php

namespace App\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;

interface StockHistoryRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Filter and paginate stock histories.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function filterAndPaginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
