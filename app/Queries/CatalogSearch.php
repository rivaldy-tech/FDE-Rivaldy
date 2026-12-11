<?php

declare(strict_types=1);

namespace App\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

class CatalogSearch
{
    public static function contains(Builder $query, string $column, string $keyword, string $boolean = 'and'): void
    {
        $pattern = '%'.strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        $query->whereRaw("$column $operator ? ESCAPE '!'", [$pattern], $boolean);
    }

    public static function cursor(?string $encoded, array $fields): ?Cursor
    {
        if ($encoded === null) {
            return null;
        }

        try {
            $cursor = Cursor::fromEncoded($encoded);
            if ($cursor === null) {
                throw new UnexpectedValueException();
            }

            foreach ($fields as $field => $type) {
                $value = $cursor->parameter($field);
                $valid = match ($type) {
                    'int' => is_int($value) && $value >= 0,
                    'text' => is_string($value) && strlen($value) <= 1024 && ! str_contains($value, "\0"),
                    'date' => is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:[+-]\d{2}(?::\d{2})?)?\z/', $value)
                        && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)),
                };

                if (! $valid) {
                    throw new UnexpectedValueException();
                }
            }
        } catch (UnexpectedValueException|\TypeError|\ErrorException) {
            throw ValidationException::withMessages(['cursor' => 'The pagination cursor is invalid for this sort.']);
        }

        return $cursor;
    }
}
