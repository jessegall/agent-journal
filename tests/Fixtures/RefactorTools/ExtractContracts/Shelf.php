<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ExtractContracts;

use App\Engine\Options\Option;

/**
 * Keeps the books of a library.
 */
final readonly class Shelf
{
    /**
     * The books whose title holds the words.
     *
     * @param  string  $words
     * @return Option<string>
     */
    public function find(string $words): Option
    {
        return Option::fromValue($words);
    }

    /**
     * How many books fit.
     */
    public function size(): int
    {
        return 12;
    }
}
