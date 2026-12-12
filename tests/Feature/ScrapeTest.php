<?php

namespace Tests\Feature;

use App\Enums\ScrapeStatus;
use App\Jobs\StartScrapeJob;
use App\Models\Book;
use App\Models\PriceHistory;
use App\Models\Scrape;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class ScrapeTest extends TestCase
{
    use DatabaseMigrations, FakesCatalogue;

    public function test_it_queues_the_scrape_and_exposes_its_status(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/scrape')
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'pending');

        Queue::assertPushed(StartScrapeJob::class);

        $this->getJson($response->headers->get('Location'))
            ->assertOk()
            ->assertJsonPath('data.id', $response->json('data.id'));
    }

    public function test_it_rejects_a_second_scrape_while_one_is_active(): void
    {
        Queue::fake();

        $first = $this->postJson('/api/scrape')->json('data.id');

        $this->postJson('/api/scrape')
            ->assertConflict()
            ->assertJsonPath('data.id', $first);

        Queue::assertPushed(StartScrapeJob::class, 1);
    }

    public function test_it_releases_a_scrape_that_stopped_making_progress(): void
    {
        Queue::fake();

        $first = $this->postJson('/api/scrape')->json('data.id');

        $this->travel(1)->hours();

        $this->postJson('/api/scrape')->assertStatus(202);
        $this->getJson("/api/scrape/{$first}")->assertJsonPath('data.status', 'failed');
    }

    public function test_a_scrape_that_cannot_be_queued_does_not_block_the_next_one(): void
    {
        $this->mock(Dispatcher::class)
            ->shouldReceive('dispatch')
            ->andThrow(new RuntimeException('queue unavailable'));

        $this->postJson('/api/scrape')->assertServerError();
        $this->postJson('/api/scrape')->assertServerError();

        $this->assertSame(2, Scrape::query()->where('status', ScrapeStatus::Failed)->count());
        $this->assertFalse(Scrape::active()->exists());
    }

    public function test_running_twice_does_not_duplicate_books(): void
    {
        $this->fakeCatalogue();

        $this->assertScrape(['created' => 2, 'updated' => 0, 'unchanged' => 0]);
        $this->assertScrape(['created' => 0, 'updated' => 0, 'unchanged' => 2]);

        $this->assertSame(2, Book::query()->count());
        $this->assertSame(2, PriceHistory::query()->count());
    }

    public function test_a_price_change_updates_the_book_and_keeps_history(): void
    {
        $this->fakeCatalogue();
        $this->assertScrape(['created' => 2, 'updated' => 0, 'unchanged' => 0]);

        $this->travel(1)->minutes();
        $this->catalogue['first']['price'] = '12.34';
        $this->assertScrape(['created' => 0, 'updated' => 1, 'unchanged' => 1]);

        $book = Book::query()->where('upc', 'upc-first')->firstOrFail();

        $this->getJson("/api/books/{$book->id}/price-history")
            ->assertOk()
            ->assertJsonPath('data.0.price', 12.34)
            ->assertJsonPath('data.1.price', 10)
            ->assertJsonCount(2, 'data');
    }

    public function test_it_marks_the_scrape_as_failed_when_a_page_cannot_be_read(): void
    {
        $this->fakeCatalogue();
        $this->catalogue['second']['status'] = 500;

        rescue(fn () => $this->postJson('/api/scrape'), report: false);

        $this->assertSame(ScrapeStatus::Failed, Scrape::query()->firstOrFail()->status);

        $this->assertSame(0, Book::query()->count());
    }

    public function test_it_walks_through_every_catalogue_page(): void
    {
        $this->fakeCatalogue();
        $this->addBookOnSecondPage();

        $id = $this->postJson('/api/scrape')->json('data.id');

        $this->getJson("/api/scrape/{$id}")
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.progress.total_pages', 2)
            ->assertJsonPath('data.progress.processed_pages', 2)
            ->assertJsonPath('data.books.created', 3);

        $this->assertSame(3, Book::query()->count());
    }

    public function test_a_failing_page_is_retried_without_losing_the_others(): void
    {
        config(['queue.default' => 'database']);
        $this->fakeCatalogue();
        $this->addBookOnSecondPage();
        $this->catalogue['second']['status'] = 500;

        $id = $this->postJson('/api/scrape')->json('data.id');
        $this->workQueue();

        $this->getJson("/api/scrape/{$id}")
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.progress.processed_pages', 1)
            ->assertJsonPath('data.progress.failed_pages', 1)
            ->assertJsonPath('data.books.created', 1);

        $this->assertSame(['upc-third'], Book::query()->pluck('upc')->all());
        $this->assertCount(3, Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/second/')));
    }

    public function test_it_returns_not_found_for_an_unknown_scrape(): void
    {
        $this->getJson('/api/scrape/unknown')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    private function addBookOnSecondPage(): void
    {
        $this->catalogue['third'] = [...$this->catalogue['first'], 'page' => 2];
    }

    private function workQueue(): void
    {
        for ($round = 0; $round < 5 && DB::table('jobs')->exists(); $round++) {
            $this->travel(1)->minutes();
            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true]);
        }
    }

    private function assertScrape(array $books): void
    {
        $id = $this->postJson('/api/scrape')->assertStatus(202)->json('data.id');

        $this->getJson("/api/scrape/{$id}")
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.progress.processed_pages', 1)
            ->assertJsonPath('data.books', $books);
    }
}
