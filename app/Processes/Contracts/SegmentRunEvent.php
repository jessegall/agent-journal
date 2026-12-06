<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\Processes\ProcessEntity;
use App\States\Contracts\Events\Event;

/**
 * A change to a segment run: every event of it implements this, so a listener typed on it receives them all.
 */
interface SegmentRunEvent extends Event, ProcessEntity
{
    public string $segmentId { get; }
}
