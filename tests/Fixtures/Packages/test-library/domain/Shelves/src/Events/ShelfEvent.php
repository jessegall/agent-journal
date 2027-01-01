<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a shelf.
 */
interface ShelfEvent extends BusMessage
{
    public string $shelfId { get; }
}
