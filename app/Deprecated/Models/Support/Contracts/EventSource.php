<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A model that records the facts of its own writes, for the command bus to collect after each save.
 *
 * @deprecated
 */
interface EventSource
{
    /**
     * Empties the facts recorded so far and answers them, oldest first.
     *
     * @return list<Event>
     */
    public function takeRaisedEvents(): array;
}
