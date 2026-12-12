<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'price' => $this->resource->price_cents / 100,
            'currency' => 'GBP',
            'recorded_at' => $this->resource->recorded_at->toIso8601String(),
        ];
    }
}
