<?php

namespace App\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;

interface SalesOrderRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Filter and paginate sales orders.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function filterAndPaginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
