<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Author;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuthorRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->routeIs('authors.store') ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'required', 'string', 'between:2,120'],
            'email' => [$presence, 'required', 'email:rfc', 'max:255'],
            'role' => ['sometimes', 'required', Rule::in([Author::PRIMARY, Author::COAUTHOR])],
            'bio' => ['nullable', 'string', 'max:2000'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url:http,https', 'max:2048'],
            'address' => ['nullable', 'string', 'max:500'],
            'nationality' => ['nullable', 'string', 'between:2,100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'prohibited_if:remove_photo,true,1'],
            'remove_photo' => ['sometimes', 'boolean'],
            'acknowledge_impact' => ['sometimes', 'boolean'],
        ];
    }
}
