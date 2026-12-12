<?php

namespace App\Jobs;

use App\Enums\ScrapeStatus;
use App\Models\Scrape;
use App\Scraper\CatalogueClient;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Throwable;

class StartScrapeJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public array $backoff = [5, 30];

    public function __construct(public readonly string $scrapeId) {}

    public function handle(CatalogueClient $client): void
    {
        Context::add('scrape_id', $this->scrapeId);

        $scrape = Scrape::query()->find($this->scrapeId);

        if ($scrape === null || ! $scrape->status->isActive() || $scrape->batch_id !== null) {
            return;
        }

        $totalPages = $client->listingPage(1)->totalPages;

        $scrape->update([
            'status' => ScrapeStatus::Running,
            'total_pages' => $totalPages,
            'started_at' => now(),
        ]);

        Log::info('Scrape started', ['total_pages' => $totalPages]);

        $scrapeId = $this->scrapeId;

        $batch = Bus::batch(array_map(
            fn (int $page): ScrapeCataloguePageJob => new ScrapeCataloguePageJob($scrapeId, $page),
            range(1, $totalPages),
        ))
            ->name("scrape:{$scrapeId}")
            ->allowFailures()
            ->finally(static function (Batch $batch) use ($scrapeId): void {
                $failed = $batch->failedJobs;

                Scrape::query()->find($scrapeId)?->finish(
                    $failed === 0 ? ScrapeStatus::Completed : ScrapeStatus::Failed,
                    $failed === 0 ? null : "{$failed} catalogue page(s) could not be scraped.",
                    $failed,
                );
            })
            ->dispatch();

        Scrape::query()->whereKey($scrapeId)->update(['batch_id' => $batch->id]);
    }

    public function failed(?Throwable $exception): void
    {
        Scrape::query()->find($this->scrapeId)?->finish(
            ScrapeStatus::Failed,
            $exception?->getMessage(),
        );
    }
}
