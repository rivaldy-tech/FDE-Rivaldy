<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\Author;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BookAuthorCriteria
{
    public static function apply(Builder $query, array $criteria): Builder
    {
        $criteria = array_values($criteria);
        Validator::make(['authors' => $criteria], [
            'authors' => ['array', 'list', 'max:10'],
            'authors.*.id' => ['required', 'integer', 'min:1'],
            'authors.*.mode' => ['required', Rule::in(['any', 'primary', 'coauthor'])],
        ])->validate();
        foreach ($criteria as $filter) {
            $query->whereHas('authors', function (Builder $authors) use ($filter): void {
                $authors->where('authors.id', (int) $filter['id']);
                if ($filter['mode'] !== 'any') {
                    $authors->where('book_authors.role', $filter['mode'] === 'primary' ? Author::PRIMARY : Author::COAUTHOR);
                }
            });
        }
        return $query;
    }
}
