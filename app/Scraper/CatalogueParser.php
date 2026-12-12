<?php

namespace App\Scraper;

use App\Exceptions\ScrapingException;
use Symfony\Component\DomCrawler\Crawler;

class CatalogueParser
{
    private const RATINGS = ['One' => 1, 'Two' => 2, 'Three' => 3, 'Four' => 4, 'Five' => 5];

    public function parseListing(string $html, string $url): ListingPage
    {
        $page = $this->crawler($html, $url);

        $links = $page->filter('article.product_pod h3 a');

        if ($links->count() === 0) {
            throw new ScrapingException("No books found on listing page [{$url}].");
        }

        $pager = $page->filter('ul.pager li.current');
        $totalPages = $pager->count() > 0 && preg_match('/of\s+(\d+)/', $pager->text(), $matches)
            ? (int) $matches[1]
            : 1;

        return new ListingPage(
            bookUrls: $links->each(fn (Crawler $link): string => $link->link()->getUri()),
            totalPages: $totalPages,
        );
    }

    public function parseBook(string $html, string $url): BookData
    {
        $page = $this->crawler($html, $url);

        return new BookData(
            url: $url,
            upc: $this->text($page, 'table.table-striped tr:first-child td', $url),
            title: $this->text($page, '.product_main h1', $url),
            priceCents: $this->priceInCents($this->text($page, '.product_main p.price_color', $url), $url),
            stock: $this->stock($this->text($page, '.product_main p.availability', $url)),
            rating: $this->rating($page, $url),
            category: $this->text($page, 'ul.breadcrumb li:nth-child(3) a', $url),
        );
    }

    private function crawler(string $html, string $url): Crawler
    {
        $crawler = new Crawler(null, $url);
        $crawler->addHtmlContent($html, 'UTF-8');

        return $crawler;
    }

    private function text(Crawler $page, string $selector, string $url): string
    {
        $node = $page->filter($selector);

        if ($node->count() === 0 || $node->text() === '') {
            throw new ScrapingException("Element [{$selector}] not found on [{$url}].");
        }

        return $node->text();
    }

    private function priceInCents(string $price, string $url): int
    {
        if (! preg_match('/(\d+)\.(\d{2})/', $price, $matches)) {
            throw new ScrapingException("Unexpected price [{$price}] on [{$url}].");
        }

        return (int) $matches[1] * 100 + (int) $matches[2];
    }

    private function stock(string $availability): int
    {
        return preg_match('/\((\d+) available\)/', $availability, $matches) ? (int) $matches[1] : 0;
    }

    private function rating(Crawler $page, string $url): int
    {
        $node = $page->filter('.product_main p.star-rating');
        $classes = $node->count() > 0 ? explode(' ', (string) $node->attr('class')) : [];

        foreach ($classes as $class) {
            if (isset(self::RATINGS[$class])) {
                return self::RATINGS[$class];
            }
        }

        throw new ScrapingException("Rating not found on [{$url}].");
    }
}
