<?php

declare(strict_types=1);

namespace App\States\Engine\Contracts\Work;

use App\States\Contracts\Events\Event;
use App\States\StateEntity;

/**
 * A change to a agent stack: every event of it implements this, so a listener typed on it receives them all.
 */
interface AgentStackEvent extends Event, StateEntity
{
    public string $stackId { get; }
}
