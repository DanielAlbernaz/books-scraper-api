<?php

namespace App\Models;

use App\Enums\ScrapeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Scrape extends Model
{
    use HasUlids;

    protected $fillable = [
        'status',
        'active_lock',
        'batch_id',
        'total_pages',
        'processed_pages',
        'failed_pages',
        'created_count',
        'updated_count',
        'unchanged_count',
        'error',
        'started_at',
        'finished_at',
    ];

    protected $attributes = [
        'batch_id' => null,
        'total_pages' => 0,
        'processed_pages' => 0,
        'failed_pages' => 0,
        'created_count' => 0,
        'updated_count' => 0,
        'unchanged_count' => 0,
        'error' => null,
        'started_at' => null,
        'finished_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'status' => ScrapeStatus::class,
            'total_pages' => 'integer',
            'processed_pages' => 'integer',
            'failed_pages' => 'integer',
            'created_count' => 'integer',
            'updated_count' => 'integer',
            'unchanged_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active_lock', 1);
    }

    public function finish(ScrapeStatus $status, ?string $error = null, int $failedPages = 0): void
    {
        if (! $this->status->isActive()) {
            return;
        }

        $this->update([
            'status' => $status,
            'active_lock' => null,
            'failed_pages' => $failedPages,
            'error' => $error === null ? null : Str::limit($error, 490),
            'finished_at' => now(),
        ]);

        Log::info('Scrape finished', [
            'scrape_id' => $this->id,
            'status' => $status->value,
            'created' => $this->created_count,
            'updated' => $this->updated_count,
            'unchanged' => $this->unchanged_count,
            'failed_pages' => $failedPages,
        ]);
    }
}
