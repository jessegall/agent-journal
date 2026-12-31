<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Events;

/**
 * A shelf was deleted.
 */
final readonly class ShelfDeleted implements ShelfEvent
{
    public function __construct(public string $shelfId) {}
}
