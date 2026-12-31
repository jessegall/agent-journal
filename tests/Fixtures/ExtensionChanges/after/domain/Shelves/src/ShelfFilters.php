<?php

declare(strict_types=1);

namespace Domain\Shelves;

final class ShelfFilters
{
    private function __construct() {}

    public static function all(): self
    {
        return new self();
    }

    public function empty(): self
    {
        return $this;
    }

    private function secretCondition(): void {}
}
