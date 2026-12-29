<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Shelves\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * What another domain adds to a new shelf, in the step that creates it.
 */
interface ShelfOpening
{
    /**
     * Adds its own to the new shelf.
     */
    public function open(Actor $actor, string $shelfId): void;
}
