<?php

namespace App\Exceptions;

use App\Http\Resources\ScrapeResource;
use App\Models\Scrape;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class ScrapeAlreadyRunningException extends RuntimeException implements ShouldntReport
{
    public function __construct(public readonly Scrape $scrape)
    {
        parent::__construct('A scrape is already running.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'data' => ScrapeResource::make($this->scrape)->resolve(),
        ], 409);
    }
}
