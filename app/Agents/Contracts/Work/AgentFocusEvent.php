<?php

declare(strict_types=1);

namespace App\Agents\Contracts\Work;

use App\Agents\AgentEntity;
use App\States\Contracts\Events\Event;
use App\Support\Data\RecordIdentity;

/**
 * A change to what an agent focuses on: every event of it implements this, so a listener typed on it receives them all.
 */
interface AgentFocusEvent extends AgentEntity, Event
{
    public string $agentId { get; }

    public RecordIdentity $focused { get; }
}
