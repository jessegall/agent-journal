<?php

declare(strict_types=1);

namespace Domain\Shelves\Events;

final class ShelfMade
{
    public function __construct(public readonly string $shelfId) {}
}
