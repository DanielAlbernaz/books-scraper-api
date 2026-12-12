<?php

namespace App\Jobs;

use App\Models\Scrape;
use App\Scraper\CatalogueClient;
use App\Services\CatalogueSynchronizer;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;

class ScrapeCataloguePageJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public array $backoff = [5, 30];

    public function __construct(
        public readonly string $scrapeId,
        public readonly int $page,
    ) {}

    public function handle(CatalogueClient $client, CatalogueSynchronizer $synchronizer): void
    {
        Context::add(['scrape_id' => $this->scrapeId, 'page' => $this->page]);

        $scrape = Scrape::query()->find($this->scrapeId);

        if ($scrape === null || ! $scrape->status->isActive()) {
            return;
        }

        $books = $client->books($client->listingPage($this->page)->bookUrls);

        $synchronizer->sync($scrape, $books);

        Log::info('Catalogue page scraped', ['books' => count($books)]);
    }
}
