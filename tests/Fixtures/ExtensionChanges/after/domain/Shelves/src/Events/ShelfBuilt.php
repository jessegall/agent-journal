<?php

declare(strict_types=1);

namespace Domain\Shelves\Events;

final class ShelfBuilt
{
    public function __construct(public readonly string $shelfId) {}
}
