<?php

namespace App\Repositories;

use App\Interfaces\CityInterface;
use App\Models\City;
use App\Repositories\Concerns\FiltersList;

class CityRepository implements CityInterface
{
    use FiltersList;

    public function all(array $filters = [])
    {
        $query = City::query();

        if (isset($filters['province_id'])) {
            $query->where('province_id', $filters['province_id']);
        }

        return $this->listing($query, 'city_name', $filters);
    }

    public function find($id)
    {
        return $this->isId($id) ? City::find($id) : null;
    }
}
