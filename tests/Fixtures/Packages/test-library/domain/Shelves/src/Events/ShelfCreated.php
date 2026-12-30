<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Events;

/**
 * A shelf was created.
 */
final readonly class ShelfCreated implements ShelfEvent
{
    public function __construct(public string $shelfId) {}
}
