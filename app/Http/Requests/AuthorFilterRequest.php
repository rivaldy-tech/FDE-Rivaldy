<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Author;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuthorFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'role' => ['nullable', Rule::in([Author::PRIMARY, Author::COAUTHOR])],
            'sort' => ['nullable', Rule::in(['name', 'email', 'books_count', 'created_at', 'role'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['integer', 'between:1,20'],
            'cursor' => ['nullable', 'string', 'max:2048'],
        ];
    }
}
