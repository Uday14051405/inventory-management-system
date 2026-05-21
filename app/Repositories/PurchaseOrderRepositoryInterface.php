<?php

namespace App\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;

interface PurchaseOrderRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Filter and paginate purchase orders.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function filterAndPaginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
