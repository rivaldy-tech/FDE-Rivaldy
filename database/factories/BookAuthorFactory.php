<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Author;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookAuthorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'author_id' => Author::factory()->coauthor(),
            'role' => Author::COAUTHOR,
            'position' => 1,
        ];
    }
}
