<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OpenApiTest extends TestCase
{
    public function test_every_api_route_is_documented_and_nothing_else(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => '/'.$route->uri())
            ->filter(fn ($uri) => str_starts_with($uri, '/api/'))
            ->unique()->sort()->values()->all();

        preg_match_all('#^  (/api/\S+):$#m', file_get_contents(base_path('docs/openapi.yaml')), $matches);
        $documented = $matches[1];
        sort($documented);

        $this->assertSame($routes, $documented);
    }
}
