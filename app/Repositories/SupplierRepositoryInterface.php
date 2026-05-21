<?php

namespace App\Repositories;

interface SupplierRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Search, sort, and paginate suppliers.
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function searchAndPaginate(array $filters, int $perPage);
}
