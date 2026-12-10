<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change to a reader position: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface ReaderPositionEvent extends Event
{
    public string $positionId { get; }
}
