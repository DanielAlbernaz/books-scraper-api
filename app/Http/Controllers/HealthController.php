<?php

namespace App\Http\Controllers;

use App\Services\HealthCheck;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function __invoke(HealthCheck $health): JsonResponse
    {
        $services = $health->services();

        $status = match (true) {
            ! $services['database'], ! $services['redis'] => 'down',
            ! $services['worker'] => 'degraded',
            default => 'up',
        };

        return response()->json([
            'status' => $status,
            'services' => array_map(fn (bool $isUp): string => $isUp ? 'up' : 'down', $services),
        ], $status === 'down' ? 503 : 200);
    }
}
