<?php

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CityInterface
{
    /**
     * @param  array{search?: string, province_id?: int, per_page?: int, page?: int}  $filters
     * @return Collection|LengthAwarePaginator
     */
    public function all(array $filters = []);

    public function find($id);
}
