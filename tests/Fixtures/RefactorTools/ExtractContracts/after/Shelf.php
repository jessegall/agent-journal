<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ExtractContracts;

use App\Engine\Options\Option;
use Override;

/**
 * Keeps the books of a library.
 */
final readonly class Shelf implements Contracts\Shelf
{
    /**
     * {@inheritDoc}
     */
    #[Override]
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
