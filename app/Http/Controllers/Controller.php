<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Validator;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Daftar tetap berupa array JSON polos; info halaman dikirim lewat header
     * supaya klien lama tidak rusak.
     */
    protected function listResponse(Request $request, callable $fetch, array $extraRules = []): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'search' => 'sometimes|string|max:100',
            'per_page' => 'sometimes|integer|between:1,100',
            'page' => 'sometimes|integer|between:1,100000',
        ] + $extraRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $result = $fetch($validator->validated());
        $headers = [];

        if ($result instanceof LengthAwarePaginator) {
            $headers = [
                'X-Total-Count' => $result->total(),
                'X-Per-Page' => $result->perPage(),
                'X-Current-Page' => $result->currentPage(),
                'X-Last-Page' => $result->lastPage(),
            ];
            $result = collect($result->items());
        }

        return response()->json($result->map->toApi()->values(), 200, $headers);
    }
}
