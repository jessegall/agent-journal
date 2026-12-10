<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Events;

use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\States\Contracts\Events\Event;

/**
 * A committed change that carries where it came from, captured when it happened: an event opts in to be shown, such
 * in an inbox timeline, by implementing this group.
 *
 * @deprecated
 */
interface RecordedChange extends Event
{
    public ChangeOrigin $origin { get; }
}
