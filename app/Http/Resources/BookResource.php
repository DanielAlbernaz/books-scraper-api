<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'price' => $this->resource->price_cents / 100,
            'currency' => 'GBP',
            'stock' => $this->resource->stock,
            'rating' => $this->resource->rating,
            'category' => $this->resource->category->name,
            'upc' => $this->resource->upc,
            'url' => $this->resource->url,
            'updated_at' => $this->resource->updated_at->toIso8601String(),
        ];
    }
}
