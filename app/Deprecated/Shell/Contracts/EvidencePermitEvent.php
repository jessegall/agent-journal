<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change to a evidence permit: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface EvidencePermitEvent extends Event
{
    public string $permitId { get; }
}
