<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls\Support;

final class ShelfFilters
{
    public static function all(): self
    {
        return new self();
    }
}
