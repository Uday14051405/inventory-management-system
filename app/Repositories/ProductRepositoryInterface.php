<?php

namespace App\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Search, filter, sort, and paginate products.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function searchAndPaginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
