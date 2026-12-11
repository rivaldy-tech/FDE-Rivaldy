<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function rules(): array
    {
        $creating = $this->routeIs('books.store');

        return [
            'title' => [$creating ? 'required' : 'sometimes', 'required', 'string', 'max:255'],
            'publisher_id' => [$creating ? 'required' : 'sometimes', 'required', 'integer', 'min:1'],
            'status' => ['sometimes', 'required', Rule::in([Book::DRAFT, Book::PUBLISHED])],
            'isbn' => ['nullable', 'string', 'max:32'],
            'primary_author_id' => [$creating ? 'required' : 'sometimes', 'required', 'integer', 'min:1'],
            'co_author_ids' => ['sometimes', 'array', 'list', 'max:3'],
            'co_author_ids.*' => ['integer', 'min:1', 'distinct'],
            'price' => ['nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'pages' => ['nullable', 'integer', 'between:1,10000'],
            'publication_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now()->addYears(5)->toDateString()],
            'description' => ['nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=300,min_height=400', 'prohibited_if:remove_cover,true,1'],
            'remove_cover' => ['sometimes', 'boolean'],
            'version' => $creating ? ['prohibited'] : ['required', 'string', 'size:64', 'regex:/\A[a-f0-9]+\z/'],
            'overwrite' => $creating ? ['prohibited'] : ['sometimes', 'boolean'],
        ];
    }
}
