<?php

namespace Tests\Unit;

use App\Exceptions\ScrapingException;
use App\Scraper\CatalogueParser;
use PHPUnit\Framework\TestCase;

class CatalogueParserTest extends TestCase
{
    private const LISTING_URL = 'https://books.toscrape.com/catalogue/page-1.html';

    private const BOOK_URL = 'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html';

    public function test_it_reads_book_links_and_page_count_from_a_listing(): void
    {
        $listing = (new CatalogueParser)->parseListing($this->fixture('listing.html'), self::LISTING_URL);

        $this->assertCount(20, $listing->bookUrls);
        $this->assertSame(self::BOOK_URL, $listing->bookUrls[0]);
        $this->assertSame(50, $listing->totalPages);
    }

    public function test_it_reads_every_field_from_a_book_page(): void
    {
        $book = (new CatalogueParser)->parseBook($this->fixture('book.html'), self::BOOK_URL);

        $this->assertSame('A Light in the Attic', $book->title);
        $this->assertSame(5177, $book->priceCents);
        $this->assertSame(22, $book->stock);
        $this->assertSame(3, $book->rating);
        $this->assertSame('Poetry', $book->category);
        $this->assertSame('a897fe39b1053632', $book->upc);
        $this->assertSame(self::BOOK_URL, $book->url);
    }

    public function test_it_fails_loudly_when_the_page_layout_is_unexpected(): void
    {
        $this->expectException(ScrapingException::class);

        (new CatalogueParser)->parseBook('<html><body></body></html>', self::BOOK_URL);
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__."/../Fixtures/{$name}");
    }
}
