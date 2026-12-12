<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListBooksRequest extends FormRequest
{
    public function rules(): array
    {
        $maxPrice = ['sometimes', 'numeric', 'min:0', 'max:1000000'];

        if ($this->filled('min_price')) {
            $maxPrice[] = 'gte:min_price';
        }

        return [
            'category' => ['sometimes', 'string', 'max:100'],
            'min_price' => ['sometimes', 'numeric', 'min:0', 'max:1000000'],
            'max_price' => $maxPrice,
            'min_rating' => ['sometimes', 'integer', 'between:1,5'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }
}
