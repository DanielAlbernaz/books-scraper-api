<?php

namespace App\Scraper;

final readonly class BookData
{
    public function __construct(
        public string $url,
        public string $upc,
        public string $title,
        public int $priceCents,
        public int $stock,
        public int $rating,
        public string $category,
    ) {}
}
