<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Category;
use App\Models\Scrape;
use App\Scraper\BookData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogueSynchronizer
{
    public function sync(Scrape $scrape, array $books): void
    {
        $categories = $this->categoryIds($books);

        DB::transaction(function () use ($scrape, $books, $categories): void {
            $locked = Scrape::query()->lockForUpdate()->findOrFail($scrape->id);

            $existing = Book::query()
                ->whereIn('url', array_map(fn (BookData $book): string => $book->url, $books))
                ->lockForUpdate()
                ->get()
                ->keyBy('url');

            $totals = ['created' => 0, 'updated' => 0, 'unchanged' => 0];

            foreach ($books as $data) {
                $book = $existing->get($data->url) ?? new Book(['url' => $data->url]);

                if ($book->exists && $book->last_scrape_id === $scrape->id) {
                    continue;
                }

                $totals[$this->persist($book, $data, $categories[$data->category], $scrape->id)]++;
            }

            if (array_sum($totals) === 0) {
                return;
            }

            $locked->update([
                'processed_pages' => $locked->processed_pages + 1,
                'created_count' => $locked->created_count + $totals['created'],
                'updated_count' => $locked->updated_count + $totals['updated'],
                'unchanged_count' => $locked->unchanged_count + $totals['unchanged'],
            ]);
        }, attempts: 3);
    }

    private function persist(Book $book, BookData $data, int $categoryId, string $scrapeId): string
    {
        $isNew = ! $book->exists;

        $book->fill([
            'category_id' => $categoryId,
            'upc' => $data->upc,
            'title' => $data->title,
            'price_cents' => $data->priceCents,
            'stock' => $data->stock,
            'rating' => $data->rating,
        ]);

        $changed = $book->isDirty();
        $priceChanged = $book->isDirty('price_cents');

        $book->last_scrape_id = $scrapeId;
        $book->timestamps = $changed;
        $book->save();

        if ($priceChanged) {
            $book->priceHistories()->create([
                'price_cents' => $data->priceCents,
                'recorded_at' => now(),
            ]);
        }

        return match (true) {
            $isNew => 'created',
            $changed => 'updated',
            default => 'unchanged',
        };
    }

    private function categoryIds(array $books): array
    {
        $ids = [];

        foreach ($books as $book) {
            $ids[$book->category] ??= Category::query()->createOrFirst(
                ['slug' => Str::slug($book->category)],
                ['name' => $book->category],
            )->id;
        }

        return $ids;
    }
}
