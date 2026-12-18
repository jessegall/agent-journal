<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedParameters;

final class PlainShelfLabel extends ShelfLabel
{
    public function labelOf(string $shelf, int $width, bool $isWide): string
    {
        return $shelf;
    }
}
