<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'publisher_id' => Publisher::factory(),
            'status' => Book::DRAFT,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Book $book): void {
            $book->assignments()->create([
                'author_id' => Author::factory()->create()->id,
                'role' => Author::PRIMARY,
                'position' => 0,
            ]);
        });
    }
}
