<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Books\Isbn13;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Isbn13Test extends TestCase
{
    #[DataProvider('isbnCases')]
    public function test_isbn_format_and_checksum(string $input, bool $valid): void
    {
        self::assertSame($valid, Isbn13::isValid($input));
    }

    public static function isbnCases(): array
    {
        return [
            'hyphenated 978' => ['978-3-16-148410-0', true],
            'trimmed' => [' 9783161484100 ', true],
            '979' => ['9791090636071', true],
            'wrong checksum' => ['9783161484101', false],
            'ISBN-10' => ['316148410X', false],
            'other prefix with valid checksum' => ['9773161484101', false],
            'internal space' => ['978 3161484100', false],
            'leading letter' => ['x9783161484100', false],
            'only hyphens' => ['---', false],
        ];
    }

    public function test_normalization_preserves_only_the_canonical_digits_of_a_valid_isbn(): void
    {
        self::assertSame('9783161484100', Isbn13::normalize(' 978-3-16-148410-0 '));
    }
}
