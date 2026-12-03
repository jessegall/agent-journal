<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A fact about an owner's assignment to a root agent: every event of that subject implements it, so a listener typed
 * on it receives them all.
 */
interface SubagentAssignmentEvent extends Event
{
    public string $assignmentId { get; }

    public string $rootAgentId { get; }
}
