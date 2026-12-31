<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Concerns;

/**
 * Keeps on a turn whether a person waits for it, so it goes to the front of the line.
 */
trait StartsFirstForPerson
{
    /**
     * Whether a message of a person is among those of the turn. A turn an older version put in line has none.
     */
    public private(set) bool $isForPerson = false;

    /**
     * The turn before every turn of an agent, a process or the journal, or in its own order.
     */
    public function startingFirstWhen(bool $isForPerson): static
    {
        return clone ($this, ['isForPerson' => $isForPerson]);
    }
}
