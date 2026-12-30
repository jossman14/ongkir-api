<?php

namespace App\Http\Controllers;

use App\Interfaces\ProvinceInterface;
use Illuminate\Http\Request;

class ProvinceController extends Controller
{
    public function __construct(protected ProvinceInterface $province) {}

    public function index(Request $request)
    {
        return $this->listResponse($request, fn (array $filters) => $this->province->all($filters));
    }

    public function show($id)
    {
        $province = $this->province->find($id);

        if (! $province) {
            return response()->json(['message' => 'Province not found'], 404);
        }

        return response()->json($province->toApi());
    }
}
