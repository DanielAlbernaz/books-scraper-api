<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScrapeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'status' => $this->resource->status->value,
            'progress' => [
                'total_pages' => $this->resource->total_pages,
                'processed_pages' => $this->resource->processed_pages,
                'failed_pages' => $this->resource->failed_pages,
                'percentage' => $this->resource->total_pages > 0
                    ? (int) floor($this->resource->processed_pages / $this->resource->total_pages * 100)
                    : 0,
            ],
            'books' => [
                'created' => $this->resource->created_count,
                'updated' => $this->resource->updated_count,
                'unchanged' => $this->resource->unchanged_count,
            ],
            'error' => $this->resource->error,
            'duration_seconds' => $this->resource->started_at
                ? (int) $this->resource->started_at->diffInSeconds($this->resource->finished_at ?? now())
                : null,
            'started_at' => $this->resource->started_at?->toIso8601String(),
            'finished_at' => $this->resource->finished_at?->toIso8601String(),
        ];
    }
}
