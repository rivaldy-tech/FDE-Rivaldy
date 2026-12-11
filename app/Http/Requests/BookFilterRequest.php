<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in([Book::DRAFT, Book::PUBLISHED])],
            'publisher_ids' => ['array', 'list', 'max:20'],
            'publisher_ids.*' => ['integer', 'min:1', 'distinct'],
            'authors' => ['array', 'list', 'max:10'],
            'authors.*' => ['array:id,mode'],
            'authors.*.id' => ['required', 'integer', 'min:1'],
            'authors.*.mode' => ['required', Rule::in(['any', 'primary', 'coauthor'])],
            'min_price' => ['nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'max_price' => ['nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2', Rule::when($this->filled('min_price'), 'gte:min_price')],
            'per_page' => ['integer', 'between:1,100'],
            'cursor' => ['nullable', 'string', 'max:2048'],
        ];
    }
}
