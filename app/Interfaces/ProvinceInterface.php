<?php

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ProvinceInterface
{
    /**
     * @param  array{search?: string, per_page?: int, page?: int}  $filters
     * @return Collection|LengthAwarePaginator
     */
    public function all(array $filters = []);

    public function find($id);
}
