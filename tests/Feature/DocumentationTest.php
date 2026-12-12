<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DocumentationTest extends TestCase
{
    public function test_every_api_route_is_documented(): void
    {
        $spec = json_decode((string) file_get_contents(public_path('openapi.json')), true, flags: JSON_THROW_ON_ERROR);

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => str_starts_with($route->getActionName(), 'App\\Http\\Controllers'));

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $method = strtolower($route->methods()[0]);

            $this->assertArrayHasKey($method, $spec['paths']["/{$route->uri()}"] ?? [], "{$method} /{$route->uri()}");
        }
    }
}
