<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['book_id', 'price_cents', 'recorded_at'];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }
}
