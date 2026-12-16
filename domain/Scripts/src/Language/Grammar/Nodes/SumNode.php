<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Override;

/**
 * Two numbers added, such as stops + 1.
 */
final class SumNode extends ArithmeticNode
{
    /**
     * The word.
     */
    public const string WORD = 'sum';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function word(): string
    {
        return self::WORD;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function combine(int|float $left, int|float $right): int|float
    {
        return $left + $right;
    }
}
