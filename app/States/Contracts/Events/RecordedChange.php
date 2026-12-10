<?php

declare(strict_types=1);

namespace App\States\Contracts\Events;

use App\States\Data\ChangeOrigin;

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
