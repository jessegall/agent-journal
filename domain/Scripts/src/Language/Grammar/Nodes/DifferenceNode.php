<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Override;

/**
 * One number taken from another, such as stops - 1.
 */
final class DifferenceNode extends ArithmeticNode
{
    /**
     * The word.
     */
    public const string WORD = 'difference';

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
        return $left - $right;
    }
}
