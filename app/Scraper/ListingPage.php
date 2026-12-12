<?php

namespace App\Scraper;

final readonly class ListingPage
{
    public function __construct(
        public array $bookUrls,
        public int $totalPages,
    ) {}
}
