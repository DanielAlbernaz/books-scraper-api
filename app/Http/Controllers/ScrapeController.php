<?php

namespace App\Http\Controllers;

use App\Http\Resources\ScrapeResource;
use App\Models\Scrape;
use App\Services\StartScrape;
use Illuminate\Http\JsonResponse;

class ScrapeController extends Controller
{
    public function store(StartScrape $startScrape): JsonResponse
    {
        $scrape = $startScrape->handle();

        return ScrapeResource::make($scrape)
            ->response()
            ->setStatusCode(202)
            ->header('Location', route('scrape.show', $scrape));
    }

    public function show(Scrape $scrape): ScrapeResource
    {
        return ScrapeResource::make($scrape);
    }
}
