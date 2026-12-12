<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createBook('Cheap', 'Poetry', 1000, 2);
        $this->createBook('Middle', 'Science Fiction', 2500, 4);
        $this->createBook('Expensive', 'Poetry', 5000, 5);
    }

    public function test_it_lists_books_with_pagination(): void
    {
        $this->getJson('/api/books?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_it_filters_by_category_name_or_slug(): void
    {
        $this->getJson('/api/books?category=Science Fiction')->assertJsonPath('data.0.title', 'Middle');
        $this->getJson('/api/books?category=science-fiction')->assertJsonPath('meta.total', 1);
    }

    public function test_it_combines_price_and_rating_filters(): void
    {
        $this->getJson('/api/books?min_price=10&max_price=50&min_rating=4')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.title', 'Middle')
            ->assertJsonPath('data.1.title', 'Expensive');

        $this->getJson('/api/books?max_price=10')->assertJsonPath('meta.total', 1);
    }

    public function test_it_validates_filters(): void
    {
        $this->getJson('/api/books?min_price=30&max_price=10&min_rating=9&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_price', 'min_rating', 'per_page']);
    }

    public function test_it_shows_a_single_book(): void
    {
        $book = Book::query()->where('title', 'Cheap')->firstOrFail();

        $this->getJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Cheap')
            ->assertJsonPath('data.price', 10)
            ->assertJsonPath('data.category', 'Poetry');
    }

    public function test_it_returns_not_found_for_an_unknown_book(): void
    {
        $this->getJson('/api/books/999')->assertNotFound();
        $this->getJson('/api/books/abc')->assertNotFound();
    }

    private function createBook(string $title, string $category, int $priceCents, int $rating): void
    {
        Category::query()
            ->firstOrCreate(['slug' => str($category)->slug()->toString()], ['name' => $category])
            ->books()
            ->create([
                'url' => "https://example.test/{$title}",
                'upc' => $title,
                'title' => $title,
                'price_cents' => $priceCents,
                'stock' => 1,
                'rating' => $rating,
            ]);
    }
}
