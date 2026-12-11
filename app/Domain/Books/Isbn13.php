<?php

declare(strict_types=1);

namespace App\Domain\Books;

final class Isbn13
{
    public static function normalize(string $value): string
    {
        return str_replace('-', '', trim($value));
    }

    public static function isValid(string $value): bool
    {
        $digits = self::normalize($value);

        if (! preg_match('/\A97[89][0-9]{10}\z/', $digits)) {
            return false;
        }

        $sum = 0;
        for ($position = 0; $position < 13; $position++) {
            $sum += (int) $digits[$position] * ($position % 2 === 0 ? 1 : 3);
        }

        return $sum % 10 === 0;
    }
}
