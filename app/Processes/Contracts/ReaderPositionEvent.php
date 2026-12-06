<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\Processes\ProcessEntity;
use App\States\Contracts\Events\Event;

/**
 * A change to a reader position: every event of it implements this, so a listener typed on it receives them all.
 */
interface ReaderPositionEvent extends Event, ProcessEntity
{
    public string $positionId { get; }
}
