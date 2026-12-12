<?php

return [
    'base_url' => env('SCRAPER_BASE_URL', 'https://books.toscrape.com'),
    'concurrency' => (int) env('SCRAPER_CONCURRENCY', 5),
    'timeout' => (int) env('SCRAPER_TIMEOUT', 15),
    'retries' => (int) env('SCRAPER_RETRIES', 3),
    'retry_delay_ms' => (int) env('SCRAPER_RETRY_DELAY_MS', 500),
    'stale_after_minutes' => (int) env('SCRAPER_STALE_AFTER_MINUTES', 15),
    'user_agent' => env('SCRAPER_USER_AGENT', 'BooksScraper/1.0'),
];
