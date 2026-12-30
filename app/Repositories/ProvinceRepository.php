<?php

namespace App\Repositories;

use App\Interfaces\ProvinceInterface;
use App\Models\Province;
use App\Repositories\Concerns\FiltersList;

class ProvinceRepository implements ProvinceInterface
{
    use FiltersList;

    public function all(array $filters = [])
    {
        return $this->listing(Province::query(), 'province', $filters);
    }

    public function find($id)
    {
        return $this->isId($id) ? Province::find($id) : null;
    }
}
