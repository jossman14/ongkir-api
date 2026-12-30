<?php

namespace App\Repositories\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait FiltersList
{
    /**
     * Tanpa per_page/page seluruh data dikembalikan, seperti perilaku lama.
     */
    protected function listing(Builder $query, string $nameColumn, array $filters)
    {
        if (isset($filters['search'])) {
            // '!' dipakai sebagai karakter escape karena berlaku sama di SQLite, MySQL, dan PostgreSQL.
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['search']);
            $query->whereRaw("$nameColumn like ? escape '!'", ["%{$term}%"]);
        }

        $query->orderBy($query->getModel()->getKeyName());

        if (! isset($filters['per_page']) && ! isset($filters['page'])) {
            return $query->get();
        }

        return $query->paginate((int) ($filters['per_page'] ?? 25), ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    protected function isId($id): bool
    {
        return ctype_digit((string) $id);
    }
}
