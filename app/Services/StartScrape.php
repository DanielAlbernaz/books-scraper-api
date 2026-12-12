<?php

namespace App\Services;

use App\Enums\ScrapeStatus;
use App\Exceptions\ScrapeAlreadyRunningException;
use App\Jobs\StartScrapeJob;
use App\Models\Scrape;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

class StartScrape
{
    public function handle(): Scrape
    {
        $this->releaseStaleScrape();

        try {
            $scrape = Scrape::create([
                'status' => ScrapeStatus::Pending,
                'active_lock' => 1,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $running = Scrape::active()->first();

            throw $running ? new ScrapeAlreadyRunningException($running) : $exception;
        }

        $this->enqueue($scrape);

        return $scrape;
    }

    private function enqueue(Scrape $scrape): void
    {
        try {
            StartScrapeJob::dispatch($scrape->id);
        } catch (Throwable $exception) {
            $scrape->refresh()->finish(ScrapeStatus::Failed, 'Scrape could not be queued.');

            throw $exception;
        }
    }

    private function releaseStaleScrape(): void
    {
        Scrape::active()
            ->where('updated_at', '<', now()->subMinutes(config('scraper.stale_after_minutes')))
            ->first()
            ?->finish(ScrapeStatus::Failed, 'Scrape abandoned: no progress within the expected time.');
    }
}
