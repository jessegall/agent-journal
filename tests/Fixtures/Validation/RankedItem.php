<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

/**
 * An item that orders by its rank, for the ordered list rule.
 */
final readonly class RankedItem
{
    public function __construct(public int $rank) {}

    public function compare(self $other): int
    {
        return $this->rank <=> $other->rank;
    }
}
