<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuthorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => Author::PRIMARY,
        ];
    }

    public function coauthor(): static
    {
        return $this->state(['role' => Author::COAUTHOR]);
    }
}
