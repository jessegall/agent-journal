<?php

declare(strict_types=1);

namespace Domain\Shelves\Data;

use Domain\Shelves\Enums\ShelfSize;

final class ShelfData
{
    public function __construct(
        public int $title,
        public ShelfSize $size,
    ) {}
}
