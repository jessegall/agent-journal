<?php

declare(strict_types=1);

namespace App\Processes\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A change to a evidence permit: every event of it implements this, so a listener typed on it receives them all.
 */
interface EvidencePermitEvent extends Event
{
    public string $permitId { get; }
}
