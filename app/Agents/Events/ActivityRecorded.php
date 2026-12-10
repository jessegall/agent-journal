<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * An agent's activity was recorded, so open Activity windows read their feed again.
 *
 * @deprecated
 */
final readonly class ActivityRecorded implements AgentActivityUpdate, AgentEvent
{
    public function __construct(public string $entryId) {}
}
