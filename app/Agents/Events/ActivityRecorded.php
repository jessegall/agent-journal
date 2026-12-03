<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Sessions\Events\SessionEvent;

/**
 * An agent's activity was recorded, so open Activity windows read their feed again.
 */
final readonly class ActivityRecorded implements AgentActivityUpdate, SessionEvent
{
    public function __construct(public string $entryId) {}
}
