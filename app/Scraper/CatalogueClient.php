<?php

namespace App\Scraper;

use App\Exceptions\ScrapingException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class CatalogueClient
{
    public function __construct(private readonly CatalogueParser $parser) {}

    public function listingPage(int $page): ListingPage
    {
        $url = rtrim(config('scraper.base_url'), '/')."/catalogue/page-{$page}.html";

        $response = $this->configure(Http::createPendingRequest())->get($url);

        return $this->parser->parseListing($response->throw()->body(), $url);
    }

    public function books(array $urls): array
    {
        $responses = Http::pool(
            fn (Pool $pool): array => array_map(
                fn (string $url) => $this->configure($pool->as($url))->get($url),
                $urls,
            ),
            config('scraper.concurrency'),
        );

        return array_map(function (string $url) use ($responses): BookData {
            $response = $responses[$url] ?? null;

            if (! $response instanceof Response || ! $response->successful()) {
                throw new ScrapingException("Could not fetch [{$url}].");
            }

            return $this->parser->parseBook($response->body(), $url);
        }, $urls);
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request
            ->withUserAgent(config('scraper.user_agent'))
            ->timeout(config('scraper.timeout'))
            ->retry(config('scraper.retries'), config('scraper.retry_delay_ms'));
    }
}
