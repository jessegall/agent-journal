<?php

declare(strict_types=1);

namespace Tests\Fixtures\NegatedConditions;

/**
 * Negated comparisons and negated && or ||, beside the plain conditions the negated condition check lets through.
 */
final class BookcaseValidator
{
    public function isFullNegated(int $count, int $limit): bool
    {
        return ! ($count < $limit);
    }

    public function isMissingNegated(string|null $label): bool
    {
        return ! ($label !== null && $label !== '');
    }

    public function isFull(int $count, int $limit): bool
    {
        return $count >= $limit;
    }

    public function isMissing(string|null $label): bool
    {
        return $label === null || $label === '';
    }

    public function isNotCollection(object $item): bool
    {
        return ! $item instanceof self;
    }
}
