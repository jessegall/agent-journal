<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveUnusedParameters;

use Override;

/**
 * A family whose abstract method takes a parameter that no implementation reads, and one that some read.
 */
abstract class ShelfLabel
{
    abstract public function labelOf(string $shelf, int $width, bool $isWide): string;
}

final class NarrowShelfLabel extends ShelfLabel
{
    #[Override]
    public function labelOf(string $shelf, int $width, bool $isWide): string
    {
        return $isWide ? $shelf : '';
    }
}

final class PlainShelfLabel extends ShelfLabel
{
    #[Override]
    public function labelOf(string $shelf, int $width, bool $isWide): string
    {
        return $shelf;
    }
}

final class ShelfPrinter
{
    public function headerOf(ShelfLabel $label): string
    {
        return $label->labelOf('top', 3, true);
    }
}
