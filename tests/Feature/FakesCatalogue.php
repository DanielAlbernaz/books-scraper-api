<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

trait FakesCatalogue
{
    private array $catalogue = [];

    private function fakeCatalogue(): void
    {
        $this->catalogue = [
            'first' => ['price' => '10.00', 'stock' => 3, 'rating' => 'Two', 'category' => 'Poetry', 'status' => 200],
            'second' => ['price' => '25.50', 'stock' => 7, 'rating' => 'Five', 'category' => 'Travel', 'status' => 200],
        ];

        Http::preventStrayRequests();

        Http::fake(function (Request $request) {
            if (preg_match('#/catalogue/page-(\d+)\.html$#', $request->url(), $matches)) {
                return Http::response($this->listingHtml((int) $matches[1]));
            }

            $slug = basename(dirname($request->url()));
            $book = $this->catalogue[$slug];

            return Http::response($this->bookHtml($slug, $book), $book['status']);
        });
    }

    private function listingHtml(int $page): string
    {
        $pages = array_map(fn (array $book): int => $book['page'] ?? 1, $this->catalogue);
        $totalPages = max($pages);

        $items = implode('', array_map(
            fn (string $slug): string => "<article class=\"product_pod\"><h3><a href=\"{$slug}/index.html\">{$slug}</a></h3></article>",
            array_keys($pages, $page, true),
        ));

        return "<html><body>{$items}<ul class=\"pager\"><li class=\"current\">Page {$page} of {$totalPages}</li></ul></body></html>";
    }

    private function bookHtml(string $slug, array $book): string
    {
        return <<<HTML
            <html><body>
                <ul class="breadcrumb"><li><a>Home</a></li><li><a>Books</a></li><li><a>{$book['category']}</a></li></ul>
                <div class="product_main">
                    <h1>{$slug}</h1>
                    <p class="price_color">£{$book['price']}</p>
                    <p class="availability">In stock ({$book['stock']} available)</p>
                    <p class="star-rating {$book['rating']}"></p>
                </div>
                <table class="table-striped"><tr><th>UPC</th><td>upc-{$slug}</td></tr></table>
            </body></html>
            HTML;
    }
}
