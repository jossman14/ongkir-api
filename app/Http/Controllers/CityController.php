<?php

namespace App\Http\Controllers;

use App\Interfaces\CityInterface;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function __construct(protected CityInterface $city) {}

    public function index(Request $request)
    {
        return $this->listResponse(
            $request,
            fn (array $filters) => $this->city->all($filters),
            ['province_id' => 'sometimes|integer|min:1'],
        );
    }

    public function show($id)
    {
        $city = $this->city->find($id);

        if (! $city) {
            return response()->json(['message' => 'City not found'], 404);
        }

        return response()->json($city->toApi());
    }
}
